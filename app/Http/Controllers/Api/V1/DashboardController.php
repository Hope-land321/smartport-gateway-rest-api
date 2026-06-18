<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Acces;
use App\Models\DossierFret;
use App\Models\Incident;
use App\Models\Scan;

class DashboardController extends Controller
{
    public function tempsReel()
    {
        $dossiersEnAttente = DossierFret::whereIn('statut', ['soumis', 'en_attente'])->count();

        $alertesActives = Incident::whereIn('statut', ['ouvert', 'assigne', 'en_cours'])->count();

        $scans24h = Scan::where('created_at', '>=', now()->subDay());
        $totalScans = (clone $scans24h)->count();
        $scansAutorises = (clone $scans24h)->where('resultat', 'autorise')->count();
        $tauxSuccesScans = $totalScans > 0
            ? round(($scansAutorises / $totalScans) * 100, 2)
            : 0;

        $accesActifs = Acces::where('statut', 'actif')
            ->where('fenetre_horaire_fin', '>=', now())
            ->count();

        return response()->json([
            'data' => [
                'dossiers_en_attente' => $dossiersEnAttente,
                'alertes_actives' => $alertesActives,
                'taux_succes_scans_24h_pourcentage' => $tauxSuccesScans,
                'acces_actifs_en_cours' => $accesActifs,
            ],
        ]);
    }
}
