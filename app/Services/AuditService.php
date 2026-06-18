<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AuditService
{
    /**
     * Enregistre un log d'audit immuable avec hachage chaîné.
     */
    public static function log(
        string $action,
        string $entiteType,
        ?string $entiteId,
        ?array $avant,
        ?array $apres,
        ?Request $request = null
    ): void {
        DB::transaction(function () use ($action, $entiteType, $entiteId, $avant, $apres, $request) {
            $dernierLog = AuditLog::orderBy('created_at', 'desc')->orderBy('id', 'desc')->first();
            $hashPrecedent = $dernierLog ? $dernierLog->hash_courant : '0000000000000000';

            $hashCourant = self::computeHash($action, $entiteType, $entiteId, $apres, $hashPrecedent);

            $userId = null;
            $ipAddress = null;
            $userAgent = null;

            if ($request) {
                $userId = $request->user()?->id;
                $ipAddress = $request->ip();
                $userAgent = $request->userAgent();
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => $action,
                'entite_type' => $entiteType,
                'entite_id' => $entiteId,
                'avant' => $avant,
                'apres' => $apres,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'hash_precedent' => $hashPrecedent,
                'hash_courant' => $hashCourant,
            ]);
        });
    }

    public static function computeHash(
        string $action,
        ?string $entiteType,
        ?string $entiteId,
        ?array $apres,
        string $hashPrecedent
    ): string {
        return hash('sha256', $action . ($entiteType ?? '') . ($entiteId ?? '') . json_encode($apres) . $hashPrecedent);
    }

    /**
     * Vérifie l'intégrité du chaînage des logs d'audit.
     */
    public static function verifyChain(Collection $logs): array
    {
        $hashPrecedent = '0000000000000000';
        $invalidIds = [];

        foreach ($logs->sortBy(['created_at', 'id']) as $log) {
            $expected = self::computeHash(
                $log->action,
                $log->entite_type,
                $log->entite_id,
                $log->apres,
                $hashPrecedent
            );

            if ($log->hash_precedent !== $hashPrecedent || $log->hash_courant !== $expected) {
                $invalidIds[] = $log->id;
            }

            $hashPrecedent = $log->hash_courant;
        }

        return [
            'valide' => empty($invalidIds),
            'logs_verifies' => $logs->count(),
            'logs_invalides' => $invalidIds,
        ];
    }
}
