<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Acces;
use App\Models\Scan;
use App\Models\Terminal;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    /**
     * Traite un scan de QR code par un terminal de sécurité.
     */
    public function scan(Request $request)
    {
        $request->validate([
            'jeton' => 'required|string',
            'terminal_id' => 'required|uuid|exists:terminaux,id',
        ]);

        $jeton = $request->jeton;
        $terminalId = $request->terminal_id;

        $terminal = Terminal::findOrFail($terminalId);
        if ($terminal->statut !== 'actif') {
            return response()->json([
                'resultat' => 'refuse',
                'motif' => 'Terminal révoqué ou inactif.',
            ], 403);
        }

        if ($terminal->ip_autorisee && $request->ip() !== $terminal->ip_autorisee) {
            return response()->json([
                'resultat' => 'refuse',
                'motif' => 'IP non autorisée pour ce terminal.',
            ], 403);
        }

        $acces = Acces::where('jeton_signe', $jeton)
            ->with(['dossier.chauffeur', 'dossier.vehicule'])
            ->first();

        if (!$acces) {
            $this->enregistrerScan(null, $terminalId, 'refuse', 'Jeton inconnu.');
            return response()->json([
                'resultat' => 'refuse',
                'motif' => 'Jeton inconnu ou invalide.',
            ], 403);
        }

        $now = Carbon::now();
        $motifRefus = null;

        if ($acces->statut === 'revoque') {
            $motifRefus = 'Accès révoqué.';
        } elseif ($acces->statut === 'consomme' || $acces->usages_consommes >= $acces->usages_autorises) {
            $motifRefus = 'Quota d\'usages épuisé.';
        } elseif ($now->gt($acces->fenetre_horaire_fin)) {
            $acces->update(['statut' => 'expire']);
            $motifRefus = 'Accès expiré (hors fenêtre horaire).';
        } elseif ($now->lt($acces->fenetre_horaire_debut)) {
            $motifRefus = 'Hors fenêtre horaire autorisée.';
        } elseif ($acces->statut !== 'actif') {
            $motifRefus = 'Accès non actif (statut: ' . $acces->statut . ').';
        }

        if ($motifRefus) {
            $this->enregistrerScan($acces->id, $terminalId, 'refuse', $motifRefus);
            return response()->json([
                'resultat' => 'refuse',
                'motif' => $motifRefus,
                'dossier_ref' => $acces->dossier?->reference_metier,
            ], 403);
        }

        $acces->increment('usages_consommes');
        $acces->refresh();

        if ($acces->usages_consommes >= $acces->usages_autorises) {
            $acces->update(['statut' => 'consomme']);
        }

        $scan = $this->enregistrerScan($acces->id, $terminalId, 'autorise', null);

        return response()->json([
            'resultat' => 'autorise',
            'scan_id' => $scan->id,
            'dossier_ref' => $acces->dossier?->reference_metier,
            'chauffeur' => $acces->dossier?->chauffeur
                ? $acces->dossier->chauffeur->prenom . ' ' . $acces->dossier->chauffeur->nom
                : null,
            'vehicule_immat' => $acces->dossier?->vehicule?->immatriculation,
            'type_acces' => $acces->type_acces,
            'usages_restants' => max(0, $acces->usages_autorises - $acces->usages_consommes),
        ], 200);
    }

    private function enregistrerScan(?string $accesId, string $terminalId, string $resultat, ?string $motif): Scan
    {
        return Scan::create([
            'acces_id' => $accesId,
            'terminal_id' => $terminalId,
            'resultat' => $resultat,
            'motif_refus' => $motif,
        ]);
    }
}
