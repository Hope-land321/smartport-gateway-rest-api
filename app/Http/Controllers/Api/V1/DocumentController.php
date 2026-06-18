<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDocumentRequest;
use App\Http\Requests\Api\V1\VerifierDocumentRequest;
use App\Http\Resources\Api\V1\DocumentResource;
use App\Models\Document;
use App\Models\DossierFret;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function store(StoreDocumentRequest $request, $id)
    {
        $dossier = DossierFret::findOrFail($id);

        $exists = Document::where('dossier_fret_id', $dossier->id)
            ->where('type_document', $request->type_document)
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Ce type de document existe déjà pour ce dossier.'], 409);
        }

        $fileName = 'documents/' . Str::uuid() . '.' . $request->file('fichier')->getClientOriginalExtension();
        $encryptedContent = encrypt(file_get_contents($request->file('fichier')->getRealPath()));
        Storage::disk('private')->put($fileName, $encryptedContent);

        $document = Document::create([
            'dossier_fret_id' => $dossier->id,
            'type_document' => $request->type_document,
            'chemin_fichier' => $fileName,
            'date_validite' => $request->date_validite,
            'statut_verification' => 'en_attente',
        ]);

        return response()->json(['data' => new DocumentResource($document)], 201);
    }

    public function verifier(VerifierDocumentRequest $request, $id)
    {
        $document = Document::findOrFail($id);
        $avant = ['statut_verification' => $document->statut_verification];
        $document->update(['statut_verification' => $request->statut_verification]);

        AuditService::log(
            'document.verifier',
            Document::class,
            $document->id,
            $avant,
            ['statut_verification' => $document->statut_verification],
            $request
        );

        return new DocumentResource($document);
    }

    public function destroy($id)
    {
        $document = Document::findOrFail($id);
        $avant = $document->toArray();
        $document->delete();

        AuditService::log('document.supprimer', Document::class, $document->id, $avant, null, request());

        return response()->json(null, 204);
    }
}
