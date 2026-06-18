<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateAccesRequest;
use App\Http\Requests\Api\V1\RevoquerAccesRequest;
use App\Http\Resources\Api\V1\AccesResource;
use App\Models\Acces;
use App\Models\DossierFret;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AccesController extends Controller
{
    public function index()
    {
        $acces = Acces::with('dossier')->paginate(15);
        return AccesResource::collection($acces);
    }

    public function show($id)
    {
        $acces = Acces::with('dossier')->findOrFail($id);
        return new AccesResource($acces);
    }

    public function store(CreateAccesRequest $request, $id)
    {
        $dossier = DossierFret::with(['chauffeur', 'vehicule'])->findOrFail($id);

        if ($dossier->statut !== 'valide') {
            return response()->json(['message' => 'Dossier non validé — génération d\'accès impossible.'], 409);
        }

        if (!$dossier->chauffeur || $dossier->chauffeur->statut !== 'actif') {
            return response()->json(['message' => 'Acteur non conforme — chauffeur absent ou inactif.'], 409);
        }

        if ($dossier->chauffeur->date_expiration_permis && $dossier->chauffeur->date_expiration_permis < Carbon::today()) {
            return response()->json(['message' => 'Acteur non conforme — permis expiré.'], 409);
        }

        if (!$dossier->vehicule || in_array($dossier->vehicule->statut, ['suspendu', 'non_conforme'], true)) {
            return response()->json(['message' => 'Véhicule non conforme ou absent.'], 409);
        }

        $acces = DB::transaction(function () use ($request, $dossier) {
            $uuid = Str::uuid()->toString();
            $jetonSigne = hash_hmac('sha256', $uuid, config('app.key'));

            // QR encode uniquement le jeton opaque (R8)
            $qrCodeImage = QrCode::format('png')->size(300)->generate($jetonSigne);

            $qrFileName = 'qrcodes/' . $uuid . '.png';
            Storage::disk('private')->put($qrFileName, $qrCodeImage);

            $acces = Acces::create([
                'dossier_fret_id' => $dossier->id,
                'type_acces' => $request->type_acces,
                'jeton_signe' => $jetonSigne,
                'qr_code_path' => $qrFileName,
                'usages_autorises' => $request->usages_autorises,
                'fenetre_horaire_debut' => $request->fenetre_horaire_debut,
                'fenetre_horaire_fin' => $request->fenetre_horaire_fin,
                'statut' => 'actif',
            ]);

            AuditService::log(
                'acces.generer',
                Acces::class,
                $acces->id,
                null,
                ['dossier_fret_id' => $dossier->id, 'type_acces' => $acces->type_acces, 'statut' => 'actif'],
                $request
            );

            return $acces;
        });

        return response()->json(['data' => new AccesResource($acces)], 201);
    }

    public function revoquer(RevoquerAccesRequest $request, $id)
    {
        $acces = Acces::findOrFail($id);

        if ($acces->statut !== 'actif') {
            return response()->json(['message' => 'L\'accès n\'est pas actif.'], 409);
        }

        DB::transaction(function () use ($acces, $request) {
            $avant = ['statut' => $acces->statut];
            $acces->update([
                'statut' => 'revoque',
                'revoque_motif' => $request->revoque_motif,
                'revoque_at' => now(),
            ]);

            // Double trace : audit explicite + LogsAudit trait (R6)
            AuditService::log(
                'acces.revoquer',
                Acces::class,
                $acces->id,
                $avant,
                [
                    'statut' => 'revoque',
                    'revoque_motif' => $request->revoque_motif,
                    'contexte' => [
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'user_id' => $request->user()->id,
                    ],
                ],
                $request
            );
        });

        return response()->json(['data' => new AccesResource($acces->fresh())], 200);
    }
}
