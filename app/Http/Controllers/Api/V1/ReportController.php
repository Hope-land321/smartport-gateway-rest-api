<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AuditLogResource;
use App\Models\Acces;
use App\Models\AuditLog;
use App\Models\DossierFret;
use App\Models\Incident;
use App\Models\Scan;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dossiers(Request $request)
    {
        $periodeDebut = $request->input('periode_debut', now()->subDays(30));
        $periodeFin = $request->input('periode_fin', now());

        $dossiers = DossierFret::whereBetween('created_at', [$periodeDebut, $periodeFin])->get();

        $parStatut = $dossiers->groupBy('statut')->map->count();

        $totalDossiers = $dossiers->count();
        $incomplets = $dossiers->whereIn('statut', ['a_completer', 'brouillon'])->count();
        $tauxIncompletude = $totalDossiers > 0 ? ($incomplets / $totalDossiers) * 100 : 0;

        $dossiersClotures = DossierFret::where('statut', 'cloture')
            ->whereBetween('created_at', [$periodeDebut, $periodeFin])
            ->get();

        $tempsMoyenHeures = $dossiersClotures->avg(function ($d) {
            return $d->created_at->diffInHours($d->updated_at);
        });

        return response()->json([
            'data' => [
                'par_statut' => $parStatut,
                'taux_incompletude_pourcentage' => round($tauxIncompletude, 2),
                'temps_moyen_traitement_heures' => round((float) $tempsMoyenHeures, 2),
            ],
        ]);
    }

    public function acces(Request $request)
    {
        $periodeDebut = $request->input('periode_debut', now()->subDays(30));
        $periodeFin   = $request->input('periode_fin', now());

        $acces    = Acces::whereBetween('created_at', [$periodeDebut, $periodeFin])->get();
        $parStatut = $acces->groupBy('statut')->map->count();

        // PostgreSQL-compatible: EXTRACT(EPOCH FROM (scans.created_at - acces.created_at)) / 60
        $tempsMoyenPassageMinutes = Scan::where('resultat', 'autorise')
            ->whereBetween('scans.created_at', [$periodeDebut, $periodeFin])
            ->whereNotNull('acces_id')
            ->join('acces', 'scans.acces_id', '=', 'acces.id')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (scans.created_at - acces.created_at)) / 60) as avg_minutes')
            ->value('avg_minutes');

        return response()->json([
            'data' => [
                'par_statut'                    => $parStatut,
                'temps_moyen_passage_minutes'   => round((float) $tempsMoyenPassageMinutes, 2),
            ],
        ]);
    }


    public function anomalies(Request $request)
    {
        $periodeDebut = $request->input('periode_debut', now()->subDays(30));
        $periodeFin = $request->input('periode_fin', now());
        $transporteurId = $request->input('transporteur_id');

        $dossiersQuery = DossierFret::has('incidents')
            ->whereBetween('created_at', [$periodeDebut, $periodeFin]);

        if ($transporteurId) {
            $dossiersQuery->where('transporteur_id', $transporteurId);
        }

        $parTransporteur = $dossiersQuery
            ->withCount('incidents')
            ->get()
            ->groupBy('transporteur_id')
            ->map(fn ($group) => $group->sum('incidents_count'));

        $litigesParOperation = DossierFret::where('statut', 'en_litige')
            ->whereBetween('created_at', [$periodeDebut, $periodeFin])
            ->when($transporteurId, fn ($q) => $q->where('transporteur_id', $transporteurId))
            ->select('type_operation', DB::raw('count(*) as total'))
            ->groupBy('type_operation')
            ->get();

        $totalIncidents = Incident::whereBetween('created_at', [$periodeDebut, $periodeFin])->count();
        $totalDossiers = DossierFret::whereBetween('created_at', [$periodeDebut, $periodeFin])->count();
        $tauxAnomalies = $totalDossiers > 0 ? round(($totalIncidents / $totalDossiers) * 100, 2) : 0;

        return response()->json([
            'data' => [
                'taux_anomalies_pourcentage' => $tauxAnomalies,
                'incidents_par_transporteur' => $parTransporteur,
                'litiges_par_operation' => $litigesParOperation,
            ],
        ]);
    }

    public function audit(Request $request)
    {
        $periodeDebut = $request->input('periode_debut', now()->subDays(7));
        $periodeFin = $request->input('periode_fin', now());
        $entiteType = $request->input('entite_type');

        $query = AuditLog::with('user')->whereBetween('created_at', [$periodeDebut, $periodeFin]);

        if ($entiteType) {
            $query->where('entite_type', $entiteType);
        }

        $logsForIntegrity = (clone $query)->orderBy('created_at')->orderBy('id')->get();
        $integrity = AuditService::verifyChain($logsForIntegrity);

        $paginated = $query->orderBy('id', 'desc')->paginate(50);

        return AuditLogResource::collection($paginated)->additional([
            'meta' => array_merge($paginated->toArray()['meta'] ?? [], [
                'integrite' => $integrity,
            ]),
        ]);
    }
}
