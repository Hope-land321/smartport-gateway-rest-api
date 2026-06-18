<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignerIncidentRequest;
use App\Http\Requests\Api\V1\CreateIncidentRequest;
use App\Http\Requests\Api\V1\ResoudreIncidentRequest;
use App\Http\Resources\Api\V1\IncidentResource;
use App\Models\Incident;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class IncidentController extends Controller
{
    public function index()
    {
        $incidents = Incident::with(['assigneA', 'dossier'])->paginate(15);
        return IncidentResource::collection($incidents);
    }

    public function store(CreateIncidentRequest $request)
    {
        $incident = Incident::create($request->validated());
        return response()->json(['data' => new IncidentResource($incident->fresh())], 201);
    }

    public function show($id)
    {
        $incident = Incident::with(['assigneA', 'dossier'])->findOrFail($id);
        return new IncidentResource($incident);
    }

    public function assigner(AssignerIncidentRequest $request, $id)
    {
        $incident = Incident::findOrFail($id);
        $incident->update([
            'assigne_a_user_id' => $request->assigne_a_user_id,
            'statut' => 'assigne',
        ]);

        return new IncidentResource($incident->load('assigneA'));
    }

    public function resoudre(ResoudreIncidentRequest $request, $id)
    {
        $incident = Incident::findOrFail($id);

        DB::transaction(function () use ($incident, $request) {
            $avant = $incident->only(['statut', 'resolution_commentaire']);

            $incident->update([
                'resolution_commentaire' => $request->resolution_commentaire,
                'resolved_at' => now(),
                'statut' => 'resolu',
            ]);

            // Traçabilité renforcée pour résolution d'incident (R5)
            AuditService::log(
                'incident.resoudre',
                Incident::class,
                $incident->id,
                $avant,
                [
                    'statut' => 'resolu',
                    'resolution_commentaire' => $request->resolution_commentaire,
                    'contournement' => $request->boolean('contournement', false),
                    'contexte' => [
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'user_id' => $request->user()->id,
                    ],
                ],
                $request
            );
        });

        return response()->json(['data' => new IncidentResource($incident->fresh())], 200);
    }
}
