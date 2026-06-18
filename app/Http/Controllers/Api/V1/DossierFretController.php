<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AffectationDossierRequest;
use App\Http\Requests\Api\V1\CreateDossierRequest;
use App\Http\Requests\Api\V1\LitigeDossierRequest;
use App\Http\Requests\Api\V1\RejetDossierRequest;
use App\Http\Requests\Api\V1\UpdateDossierRequest;
use App\Http\Resources\Api\V1\DossierFretResource;
use App\Models\AffectationHistorique;
use App\Models\Chauffeur;
use App\Models\DossierFret;
use App\Models\Vehicule;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DossierFretController extends Controller
{
    public function index()
    {
        $dossiers = DossierFret::with(['chauffeur', 'vehicule', 'transporteur', 'documents'])->paginate(15);
        return DossierFretResource::collection($dossiers);
    }

    public function store(CreateDossierRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $dossier = DossierFret::create($data);

        return response()->json(['data' => new DossierFretResource($dossier)], 201);
    }

    public function show($id)
    {
        $dossier = DossierFret::with(['chauffeur', 'vehicule', 'transporteur', 'documents'])->findOrFail($id);
        return new DossierFretResource($dossier);
    }

    public function update(UpdateDossierRequest $request, $id)
    {
        $dossier = DossierFret::findOrFail($id);

        if (!in_array($dossier->statut, ['brouillon', 'a_completer'], true)) {
            return response()->json(['message' => 'Le dossier ne peut plus être modifié dans son état actuel.'], 409);
        }

        $dossier->update($request->validated());

        return new DossierFretResource($dossier);
    }

    public function soumettre($id)
    {
        $dossier = DossierFret::findOrFail($id);

        if (!in_array($dossier->statut, ['brouillon', 'a_completer'], true)) {
            return response()->json(['message' => 'Le dossier ne peut pas être soumis dans son état actuel.'], 409);
        }

        $dossier->update(['statut' => 'soumis']);

        return new DossierFretResource($dossier);
    }

    public function valider($id)
    {
        $dossier = DossierFret::with('documents')->findOrFail($id);

        if ($dossier->statut !== 'soumis') {
            return response()->json(['message' => 'Le dossier doit être soumis pour être validé.'], 409);
        }

        $piecesInvalides = $dossier->documents
            ->whereIn('statut_verification', ['non_conforme', 'manquant', 'en_attente', 'doublon']);

        if ($dossier->documents->isEmpty() || $piecesInvalides->isNotEmpty()) {
            return response()->json([
                'message' => 'Documents manquants ou non conformes dans le dossier.',
                'pieces_manquantes' => $piecesInvalides->pluck('type_document')->values(),
            ], 409);
        }

        DB::transaction(function () use ($dossier) {
            $avant = ['statut' => $dossier->statut];
            $dossier->update(['statut' => 'valide']);
            AuditService::log('dossier.valider', DossierFret::class, $dossier->id, $avant, ['statut' => 'valide'], request());
        });

        return new DossierFretResource($dossier->fresh());
    }

    public function rejeter(RejetDossierRequest $request, $id)
    {
        $dossier = DossierFret::findOrFail($id);

        if ($dossier->statut !== 'soumis') {
            return response()->json(['message' => 'Seul un dossier soumis peut être rejeté.'], 409);
        }

        DB::transaction(function () use ($dossier, $request) {
            $avant = ['statut' => $dossier->statut];
            $dossier->update([
                'statut' => 'rejete',
                'motif_rejet' => $request->motif_rejet,
            ]);
            AuditService::log('dossier.rejeter', DossierFret::class, $dossier->id, $avant, $dossier->only(['statut', 'motif_rejet']), $request);
        });

        return new DossierFretResource($dossier->fresh());
    }

    public function litige(LitigeDossierRequest $request, $id)
    {
        $dossier = DossierFret::findOrFail($id);

        DB::transaction(function () use ($dossier, $request) {
            $avant = ['statut' => $dossier->statut];
            $dossier->update(['statut' => 'en_litige']);

            $dossier->incidents()->create([
                'type_incident' => 'autre',
                'statut' => 'ouvert',
                'resolution_commentaire' => 'Litige: ' . $request->motif,
            ]);

            AuditService::log('dossier.litige', DossierFret::class, $dossier->id, $avant, ['statut' => 'en_litige'], $request);
        });

        return new DossierFretResource($dossier->fresh());
    }

    public function cloturer($id)
    {
        $dossier = DossierFret::findOrFail($id);

        DB::transaction(function () use ($dossier) {
            $avant = ['statut' => $dossier->statut];
            $dossier->update(['statut' => 'cloture']);
            AuditService::log('dossier.cloturer', DossierFret::class, $dossier->id, $avant, ['statut' => 'cloture'], request());
        });

        return new DossierFretResource($dossier->fresh());
    }

    public function affecter(AffectationDossierRequest $request, $id)
    {
        $dossier = DossierFret::findOrFail($id);

        $chauffeur = Chauffeur::findOrFail($request->chauffeur_id);
        $vehicule = Vehicule::findOrFail($request->vehicule_id);

        if ($chauffeur->statut !== 'actif') {
            return response()->json(['message' => 'Chauffeur non actif.'], 409);
        }

        if ($chauffeur->date_expiration_permis && $chauffeur->date_expiration_permis < Carbon::today()) {
            return response()->json(['message' => 'Permis de conduire expiré.'], 409);
        }

        if (in_array($vehicule->statut, ['suspendu', 'non_conforme'], true)) {
            return response()->json(['message' => 'Véhicule suspendu ou non conforme.'], 409);
        }

        DB::transaction(function () use ($dossier, $chauffeur, $vehicule, $request) {
            $avant = $dossier->only(['chauffeur_id', 'vehicule_id', 'transporteur_id']);

            $dossier->update([
                'chauffeur_id' => $chauffeur->id,
                'vehicule_id' => $vehicule->id,
                'transporteur_id' => $chauffeur->transporteur_id,
            ]);

            AffectationHistorique::create([
                'dossier_fret_id' => $dossier->id,
                'chauffeur_id' => $chauffeur->id,
                'vehicule_id' => $vehicule->id,
                'affecte_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            AuditService::log('dossier.affecter', DossierFret::class, $dossier->id, $avant, $dossier->only(['chauffeur_id', 'vehicule_id', 'transporteur_id']), $request);
        });

        return new DossierFretResource($dossier->load(['chauffeur', 'vehicule']));
    }

    public function getDocuments($id)
    {
        $dossier = DossierFret::with('documents')->findOrFail($id);
        return response()->json(['data' => $dossier->documents]);
    }

    public function historique($id)
    {
        $dossier = DossierFret::findOrFail($id);

        $historique = AffectationHistorique::with(['chauffeur', 'vehicule', 'createur'])
            ->where('dossier_fret_id', $dossier->id)
            ->orderBy('affecte_at', 'desc')
            ->get();

        return response()->json(['data' => $historique]);
    }
}
