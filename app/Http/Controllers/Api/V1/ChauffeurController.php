<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateChauffeurRequest;
use App\Http\Requests\Api\V1\UpdateChauffeurRequest;
use App\Http\Requests\Api\V1\UpdateStatutChauffeurRequest;
use App\Http\Requests\Api\V1\VerificationChauffeurRequest;
use App\Http\Resources\Api\V1\ChauffeurResource;
use App\Models\Chauffeur;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class ChauffeurController extends Controller
{
    public function index()
    {
        $chauffeurs = Chauffeur::with('transporteur')->paginate(15);
        return ChauffeurResource::collection($chauffeurs);
    }

    public function store(CreateChauffeurRequest $request)
    {
        $chauffeur = Chauffeur::create($request->validated());
        return response()->json(new ChauffeurResource($chauffeur->load('transporteur')), 201);
    }

    public function show($id)
    {
        $chauffeur = Chauffeur::with('transporteur')->findOrFail($id);
        return new ChauffeurResource($chauffeur);
    }

    public function update(UpdateChauffeurRequest $request, $id)
    {
        $chauffeur = Chauffeur::findOrFail($id);

        DB::transaction(function () use ($chauffeur, $request) {
            $avant = $chauffeur->only(['nom', 'prenom', 'numero_permis', 'date_expiration_permis', 'transporteur_id', 'telephone']);
            $chauffeur->update($request->validated());
            AuditService::log('chauffeur.modifier', Chauffeur::class, $chauffeur->id, $avant, $chauffeur->fresh()->only(['nom', 'prenom', 'numero_permis', 'date_expiration_permis', 'transporteur_id', 'telephone']), $request);
        });

        return new ChauffeurResource($chauffeur->fresh()->load('transporteur'));
    }

    public function updateStatut(UpdateStatutChauffeurRequest $request, $id)
    {
        $chauffeur = Chauffeur::findOrFail($id);

        DB::transaction(function () use ($chauffeur, $request) {
            $avant = ['statut' => $chauffeur->statut];
            $chauffeur->update(['statut' => $request->statut]);
            AuditService::log('chauffeur.statut', Chauffeur::class, $chauffeur->id, $avant, ['statut' => $request->statut], $request);
        });

        return new ChauffeurResource($chauffeur->fresh());
    }

    public function verification(VerificationChauffeurRequest $request, $id)
    {
        $chauffeur = Chauffeur::findOrFail($id);

        DB::transaction(function () use ($chauffeur, $request) {
            $avant = ['niveau_verification' => $chauffeur->niveau_verification];
            $chauffeur->update(['niveau_verification' => $request->niveau_verification]);
            AuditService::log('chauffeur.verification', Chauffeur::class, $chauffeur->id, $avant, ['niveau_verification' => $request->niveau_verification], $request);
        });

        return new ChauffeurResource($chauffeur->fresh());
    }
}
