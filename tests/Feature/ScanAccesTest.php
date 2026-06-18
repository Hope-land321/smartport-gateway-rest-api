<?php

namespace Tests\Feature;

use App\Models\Acces;
use App\Models\Chauffeur;
use App\Models\DossierFret;
use App\Models\Terminal;
use App\Models\Transporteur;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScanAccesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $agentSecurite;
    private string $adminToken;
    private string $securityToken;
    private Terminal $terminal;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'superviseur', 'agent_validation', 'agent_securite'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create(['statut' => 'actif']);
        $this->admin->assignRole('admin');
        $this->adminToken = $this->admin->createToken('t')->plainTextToken;

        $this->agentSecurite = User::factory()->create(['statut' => 'actif']);
        $this->agentSecurite->assignRole('agent_securite');
        $this->securityToken = $this->agentSecurite->createToken('t')->plainTextToken;

        $this->terminal = Terminal::create([
            'nom'                   => 'Terminal A',
            'identifiant_materiel'  => 'TERM-A-' . uniqid(),
            'statut'                => 'actif',
            'created_by'            => $this->admin->id,
        ]);
    }

    private function createValidAcces(?string $statut = 'actif', int $usagesAutorises = 2): array
    {
        $transporteur = Transporteur::create([
            'raison_sociale'    => 'Trans SA',
            'numero_agrement'   => 'AGR-' . uniqid(),
            'contact_email'     => 'contact@trans.bj',
            'contact_telephone' => '+22900000000',
            'statut'            => 'actif',
        ]);

        $chauffeur = Chauffeur::create([
            'nom'                   => 'Kone',
            'prenom'                => 'Moussa',
            'numero_permis'         => 'P' . Str::random(5),
            'numero_piece_identite' => 'CNI-' . Str::random(6),
            'date_expiration_permis'=> now()->addYear()->toDateString(),
            'transporteur_id'       => $transporteur->id,
            'statut'                => 'actif',
        ]);

        $vehicule = Vehicule::create([
            'immatriculation'   => 'IM-' . Str::random(4),
            'type_vehicule'     => 'camion',
            'numero_carte_grise'=> 'CG-' . Str::random(5),
            'transporteur_id'   => $transporteur->id,
            'statut'            => 'actif',
        ]);

        $dossier = DossierFret::create([
            'reference_metier' => 'REF-' . Str::random(6),
            'type_operation'   => 'import',
            'statut'           => 'valide',
            'chauffeur_id'     => $chauffeur->id,
            'vehicule_id'      => $vehicule->id,
            'transporteur_id'  => $transporteur->id,
            'created_by'       => $this->admin->id,
        ]);

        $jeton = hash_hmac('sha256', Str::uuid(), config('app.key'));

        $acces = Acces::create([
            'dossier_fret_id'       => $dossier->id,
            'type_acces'            => 'import',
            'jeton_signe'           => $jeton,
            'qr_code_path'          => 'qrcodes/test.png',
            'usages_autorises'      => $usagesAutorises,
            'usages_consommes'      => 0,
            'fenetre_horaire_debut' => now()->subHour(),
            'fenetre_horaire_fin'   => now()->addHour(),
            'statut'                => $statut,
        ]);

        return ['acces' => $acces, 'jeton' => $jeton, 'dossier' => $dossier];
    }

    // ─── SCAN TESTS ────────────────────────────────────────────────────────────

    /** @test */
    public function scan_with_valid_token_returns_autorise(): void
    {
        ['acces' => $acces, 'jeton' => $jeton] = $this->createValidAcces();

        $response = $this->withToken($this->securityToken)
            ->postJson('/api/v1/scan', [
                'jeton'       => $jeton,
                'terminal_id' => $this->terminal->id,
            ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['resultat' => 'autorise']);
    }

    /** @test */
    public function scan_with_unknown_token_returns_403(): void
    {
        $response = $this->withToken($this->securityToken)
            ->postJson('/api/v1/scan', [
                'jeton'       => 'token-inconnu-xyz',
                'terminal_id' => $this->terminal->id,
            ]);

        $response->assertStatus(403)
                 ->assertJsonFragment(['resultat' => 'refuse']);
    }

    /** @test */
    public function scan_with_revoked_token_returns_403(): void
    {
        ['jeton' => $jeton] = $this->createValidAcces('revoque');

        $this->withToken($this->securityToken)
             ->postJson('/api/v1/scan', [
                 'jeton'       => $jeton,
                 'terminal_id' => $this->terminal->id,
             ])
             ->assertStatus(403)
             ->assertJsonFragment(['resultat' => 'refuse']);
    }

    /** @test */
    public function scan_exhausts_usages_and_marks_consomme(): void
    {
        ['acces' => $acces, 'jeton' => $jeton] = $this->createValidAcces('actif', 1);

        // First scan — should be authorized and exhaust quota
        $this->withToken($this->securityToken)
             ->postJson('/api/v1/scan', [
                 'jeton'       => $jeton,
                 'terminal_id' => $this->terminal->id,
             ])
             ->assertStatus(200)
             ->assertJsonFragment(['resultat' => 'autorise']);

        $this->assertDatabaseHas('acces', [
            'id'               => $acces->id,
            'statut'           => 'consomme',
            'usages_consommes' => 1,
        ]);

        // Second scan — quota exhausted
        $this->withToken($this->securityToken)
             ->postJson('/api/v1/scan', [
                 'jeton'       => $jeton,
                 'terminal_id' => $this->terminal->id,
             ])
             ->assertStatus(403)
             ->assertJsonFragment(['resultat' => 'refuse']);
    }

    /** @test */
    public function scan_with_revoked_terminal_returns_403(): void
    {
        ['jeton' => $jeton] = $this->createValidAcces();

        $this->terminal->update(['statut' => 'revoque']);

        $this->withToken($this->securityToken)
             ->postJson('/api/v1/scan', [
                 'jeton'       => $jeton,
                 'terminal_id' => $this->terminal->id,
             ])
             ->assertStatus(403)
             ->assertJsonFragment(['motif' => 'Terminal révoqué ou inactif.']);
    }

    // ─── ACCÈS GENERATION ──────────────────────────────────────────────────────

    /** @test */
    public function cannot_generate_acces_for_non_valide_dossier(): void
    {
        $dossier = DossierFret::create([
            'reference_metier' => 'REF-DRF',
            'type_operation'   => 'import',
            'statut'           => 'soumis',
            'created_by'       => $this->admin->id,
        ]);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/acces", [
                 'type_acces'           => 'import',
                 'usages_autorises'     => 2,
                 'fenetre_horaire_debut' => now()->toDateTimeString(),
                 'fenetre_horaire_fin'  => now()->addHours(4)->toDateTimeString(),
             ])
             ->assertStatus(409)
             ->assertJsonFragment(['message' => "Dossier non validé — génération d'accès impossible."]);
    }

    // ─── RÉVOQUER ACCÈS ────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_revoquer_active_acces(): void
    {
        ['acces' => $acces] = $this->createValidAcces();

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/acces/{$acces->id}/revoquer", [
                 'revoque_motif' => 'Fraude détectée.',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'revoque');
    }

    /** @test */
    public function cannot_revoquer_already_revoked_acces(): void
    {
        ['acces' => $acces] = $this->createValidAcces('revoque');

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/acces/{$acces->id}/revoquer", [
                 'revoque_motif' => 'Double tentative.',
             ])
             ->assertStatus(409);
    }
}
