<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateVehiculeRequest;
use App\Http\Requests\Api\V1\UpdateVehiculeRequest;
use App\Http\Requests\Api\V1\UpdateStatutVehiculeRequest;
use App\Http\Resources\Api\V1\VehiculeResource;
use App\Models\Vehicule;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class VehiculeController extends Controller
{
    public function index()
    {
        $vehicules = Vehicule::with('transporteur')->paginate(15);
        return VehiculeResource::collection($vehicules);
    }

    public function store(CreateVehiculeRequest $request)
    {
        $vehicule = Vehicule::create($request->validated());
        return response()->json(new VehiculeResource($vehicule->load('transporteur')), 201);
    }

    public function show($id)
    {
        $vehicule = Vehicule::with('transporteur')->findOrFail($id);
        return new VehiculeResource($vehicule);
    }

    public function update(UpdateVehiculeRequest $request, $id)
    {
        $vehicule = Vehicule::findOrFail($id);

        DB::transaction(function () use ($vehicule, $request) {
            $avant = $vehicule->only(['immatriculation', 'type_vehicule', 'transporteur_id', 'annee_fabrication', 'poids_max_tonnes']);
            $vehicule->update($request->validated());
            AuditService::log('vehicule.modifier', Vehicule::class, $vehicule->id, $avant, $vehicule->fresh()->only(['immatriculation', 'type_vehicule', 'transporteur_id', 'annee_fabrication', 'poids_max_tonnes']), $request);
        });

        return new VehiculeResource($vehicule->fresh()->load('transporteur'));
    }

    public function updateStatut(UpdateStatutVehiculeRequest $request, $id)
    {
        $vehicule = Vehicule::findOrFail($id);

        DB::transaction(function () use ($vehicule, $request) {
            $avant = ['statut' => $vehicule->statut];
            $vehicule->update(['statut' => $request->statut]);
            AuditService::log('vehicule.statut', Vehicule::class, $vehicule->id, $avant, ['statut' => $request->statut], $request);
        });

        return new VehiculeResource($vehicule->fresh());
    }
}

