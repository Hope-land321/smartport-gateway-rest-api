<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\DossierFret;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IncidentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $agentSecurite;
    private User $superviseur;
    private string $adminToken;
    private string $securityToken;
    private string $superviseurToken;
    private DossierFret $dossier;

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

        $this->superviseur = User::factory()->create(['statut' => 'actif']);
        $this->superviseur->assignRole('superviseur');
        $this->superviseurToken = $this->superviseur->createToken('t')->plainTextToken;

        $this->dossier = DossierFret::create([
            'reference_metier' => 'REF-INC-001',
            'type_operation'   => 'import',
            'statut'           => 'valide',
            'created_by'       => $this->admin->id,
        ]);
    }

    /** @test */
    public function agent_securite_can_create_incident(): void
    {
        $this->withToken($this->securityToken)
             ->postJson('/api/v1/incidents', [
                 'dossier_fret_id' => $this->dossier->id,
                 'type_incident'   => 'fraude_suspectee',
                 'description'     => 'Document suspect détecté au portail 3.',
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.statut', 'ouvert');
    }

    /** @test */
    public function superviseur_can_assigner_incident(): void
    {
        $incident = Incident::create([
            'dossier_fret_id' => $this->dossier->id,
            'type_incident'   => 'qr_suspect',
            'statut'          => 'ouvert',
        ]);

        $this->withToken($this->superviseurToken)
             ->patchJson("/api/v1/incidents/{$incident->id}/assigner", [
                 'assigne_a_user_id' => $this->agentSecurite->id,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'assigne');
    }

    /** @test */
    public function agent_securite_can_resoudre_incident(): void
    {
        $incident = Incident::create([
            'dossier_fret_id'   => $this->dossier->id,
            'type_incident'     => 'qr_suspect',
            'statut'            => 'assigne',
            'assigne_a_user_id' => $this->agentSecurite->id,
        ]);

        $this->withToken($this->securityToken)
             ->postJson("/api/v1/incidents/{$incident->id}/resoudre", [
                 'resolution_commentaire' => 'Accès non autorisé traité, personne escortée.',
                 'contournement'          => false,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'resolu');
    }

    /** @test */
    public function agent_validation_cannot_access_incidents(): void
    {
        $agentValidation = User::factory()->create(['statut' => 'actif']);
        $agentValidation->assignRole('agent_validation');
        $token = $agentValidation->createToken('t')->plainTextToken;

        $this->withToken($token)
             ->getJson('/api/v1/incidents')
             ->assertStatus(403);
    }

    /** @test */
    public function can_list_incidents_with_pagination(): void
    {
        Incident::create([
            'dossier_fret_id' => $this->dossier->id,
            'type_incident'   => 'autre',
            'statut'          => 'ouvert',
        ]);

        $this->withToken($this->adminToken)
             ->getJson('/api/v1/incidents')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'links', 'meta']);
    }
}
