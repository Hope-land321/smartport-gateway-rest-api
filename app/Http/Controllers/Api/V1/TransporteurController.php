<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateTransporteurRequest;
use App\Http\Requests\Api\V1\UpdateTransporteurRequest;
use App\Http\Requests\Api\V1\UpdateStatutTransporteurRequest;
use App\Http\Resources\Api\V1\TransporteurResource;
use App\Models\Transporteur;
use Illuminate\Http\Request;

class TransporteurController extends Controller
{
    public function index()
    {
        $transporteurs = Transporteur::paginate(15);
        return TransporteurResource::collection($transporteurs);
    }

    public function store(CreateTransporteurRequest $request)
    {
        $transporteur = Transporteur::create($request->validated());
        return response()->json(new TransporteurResource($transporteur), 201);
    }

    public function show($id)
    {
        $transporteur = Transporteur::findOrFail($id);
        return new TransporteurResource($transporteur);
    }

    public function update(UpdateTransporteurRequest $request, $id)
    {
        $transporteur = Transporteur::findOrFail($id);
        $transporteur->update($request->validated());
        return new TransporteurResource($transporteur);
    }

    public function updateStatut(UpdateStatutTransporteurRequest $request, $id)
    {
        $transporteur = Transporteur::findOrFail($id);
        $transporteur->update(['statut' => $request->statut]);
        // Note: motif might be logged via AuditService or another specific action
        return new TransporteurResource($transporteur);
    }
}
