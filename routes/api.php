<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\TransporteurController;
use App\Http\Controllers\Api\V1\ChauffeurController;
use App\Http\Controllers\Api\V1\VehiculeController;
use App\Http\Controllers\Api\V1\ListeSurveillanceController;
use App\Http\Controllers\Api\V1\DossierFretController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\AccesController;
use App\Http\Controllers\Api\V1\IncidentController;
use App\Http\Controllers\Api\V1\TerminalController;
use App\Http\Controllers\Api\V1\ScanController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\DashboardController;

/*
|--------------------------------------------------------------------------
| API Routes — SmartPort Gateway v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ── AUTH (public) ──
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('mfa/verify', [AuthController::class, 'verifyMfa']);
    });

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('auth/logout', [AuthController::class, 'logout']);

        // ── USERS & RÔLES (admin) ──
        Route::prefix('users')->middleware('role:admin')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::post('/', [UserController::class, 'store']);
            Route::get('/{id}', [UserController::class, 'show']);
            Route::put('/{id}', [UserController::class, 'update']);
            Route::patch('/{id}/statut', [UserController::class, 'updateStatut']);
        });

        Route::prefix('roles')->middleware('role:admin')->group(function () {
            Route::get('/', [RoleController::class, 'index']);
            Route::post('/', [RoleController::class, 'store']);
            Route::put('/{id}', [RoleController::class, 'update']);
        });

        // ── TRANSPORTEURS ──
        Route::prefix('transporteurs')->group(function () {
            Route::get('/', [TransporteurController::class, 'index'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/', [TransporteurController::class, 'store'])
                ->middleware('role:admin|superviseur');
            Route::get('/{id}', [TransporteurController::class, 'show'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::put('/{id}', [TransporteurController::class, 'update'])
                ->middleware('role:admin|superviseur');
            Route::patch('/{id}/statut', [TransporteurController::class, 'updateStatut'])
                ->middleware('role:admin|superviseur');
        });

        // ── CHAUFFEURS ──
        Route::prefix('chauffeurs')->group(function () {
            Route::get('/', [ChauffeurController::class, 'index'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/', [ChauffeurController::class, 'store'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::get('/{id}', [ChauffeurController::class, 'show'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::put('/{id}', [ChauffeurController::class, 'update'])
                ->middleware('role:admin|superviseur');
            Route::patch('/{id}/statut', [ChauffeurController::class, 'updateStatut'])
                ->middleware('role:admin|superviseur');
            Route::post('/{id}/verification', [ChauffeurController::class, 'verification'])
                ->middleware('role:admin|superviseur|agent_validation');
        });

        // ── VÉHICULES ──
        Route::prefix('vehicules')->group(function () {
            Route::get('/', [VehiculeController::class, 'index'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/', [VehiculeController::class, 'store'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::get('/{id}', [VehiculeController::class, 'show'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::put('/{id}', [VehiculeController::class, 'update'])
                ->middleware('role:admin|superviseur');
            Route::patch('/{id}/statut', [VehiculeController::class, 'updateStatut'])
                ->middleware('role:admin|superviseur');
        });

        // ── LISTES DE SURVEILLANCE ──
        Route::prefix('listes-surveillance')->middleware('role:admin|superviseur')->group(function () {
            Route::post('/', [ListeSurveillanceController::class, 'store']);
            Route::get('/', [ListeSurveillanceController::class, 'index']);
        });

        // ── DOSSIERS DE FRET ──
        Route::prefix('dossiers')->group(function () {
            Route::get('/', [DossierFretController::class, 'index'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/', [DossierFretController::class, 'store'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::get('/{id}', [DossierFretController::class, 'show'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::put('/{id}', [DossierFretController::class, 'update'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/{id}/soumettre', [DossierFretController::class, 'soumettre'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/{id}/valider', [DossierFretController::class, 'valider'])
                ->middleware('role:agent_validation|admin');
            Route::post('/{id}/rejeter', [DossierFretController::class, 'rejeter'])
                ->middleware('role:agent_validation|admin');
            Route::post('/{id}/litige', [DossierFretController::class, 'litige'])
                ->middleware('role:admin|superviseur');
            Route::post('/{id}/cloturer', [DossierFretController::class, 'cloturer'])
                ->middleware('role:admin|superviseur');
            Route::post('/{id}/affecter', [DossierFretController::class, 'affecter'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::get('/{id}/documents', [DossierFretController::class, 'getDocuments'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::get('/{id}/historique', [DossierFretController::class, 'historique'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/{id}/documents', [DocumentController::class, 'store'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::post('/{id}/acces', [AccesController::class, 'store'])
                ->middleware('role:admin|superviseur|agent_validation');
        });

        // ── DOCUMENTS ──
        Route::prefix('documents')->group(function () {
            Route::post('/{id}/verifier', [DocumentController::class, 'verifier'])
                ->middleware('role:admin|superviseur|agent_validation');
            Route::delete('/{id}', [DocumentController::class, 'destroy'])
                ->middleware('role:admin|superviseur');
        });

        // ── ACCÈS / QR CODE ──
        Route::prefix('acces')->group(function () {
            Route::get('/', [AccesController::class, 'index'])
                ->middleware('role:admin|superviseur|agent_securite');
            Route::get('/{id}', [AccesController::class, 'show'])
                ->middleware('role:admin|superviseur|agent_securite');
            Route::post('/{id}/revoquer', [AccesController::class, 'revoquer'])
                ->middleware('role:admin|superviseur');
        });

        // Scan terminal (hors spec routes mais nécessaire métier)
        Route::post('scan', [ScanController::class, 'scan'])
            ->middleware('role:agent_securite|admin|superviseur');

        // ── INCIDENTS ──
        Route::prefix('incidents')->group(function () {
            Route::get('/', [IncidentController::class, 'index'])
                ->middleware('role:admin|superviseur|agent_securite');
            Route::post('/', [IncidentController::class, 'store'])
                ->middleware('role:admin|superviseur|agent_securite');
            Route::get('/{id}', [IncidentController::class, 'show'])
                ->middleware('role:admin|superviseur|agent_securite');
            Route::patch('/{id}/assigner', [IncidentController::class, 'assigner'])
                ->middleware('role:admin|superviseur');
            Route::post('/{id}/resoudre', [IncidentController::class, 'resoudre'])
                ->middleware('role:admin|superviseur|agent_securite');
        });

        // ── TERMINAUX ──
        Route::prefix('terminaux')->group(function () {
            Route::get('/', [TerminalController::class, 'index'])
                ->middleware('role:admin|superviseur');
            Route::post('/', [TerminalController::class, 'store'])
                ->middleware('role:admin');
            Route::post('/{id}/revoquer', [TerminalController::class, 'revoquer'])
                ->middleware('role:admin');
        });

        // ── REPORTING ──
        Route::prefix('reports')->middleware('role:superviseur|admin')->group(function () {
            Route::get('/dossiers', [ReportController::class, 'dossiers']);
            Route::get('/acces', [ReportController::class, 'acces']);
            Route::get('/anomalies', [ReportController::class, 'anomalies']);
            Route::get('/audit', [ReportController::class, 'audit']);
        });

        // ── DASHBOARD ──
        Route::get('dashboard/temps-reel', [DashboardController::class, 'tempsReel'])
            ->middleware('role:superviseur|admin');

    });
});
