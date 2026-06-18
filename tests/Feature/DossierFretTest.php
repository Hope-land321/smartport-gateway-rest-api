<?php

namespace Tests\Feature;

use App\Models\Chauffeur;
use App\Models\DossierFret;
use App\Models\Document;
use App\Models\Transporteur;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DossierFretTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $agentValidation;
    private User $superviseur;
    private string $adminToken;
    private string $agentToken;
    private string $superviseurToken;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'superviseur', 'agent_validation', 'agent_securite'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create(['statut' => 'actif', 'password' => bcrypt('pw')]);
        $this->admin->assignRole('admin');
        $this->adminToken = $this->admin->createToken('t')->plainTextToken;

        $this->agentValidation = User::factory()->create(['statut' => 'actif', 'password' => bcrypt('pw')]);
        $this->agentValidation->assignRole('agent_validation');
        $this->agentToken = $this->agentValidation->createToken('t')->plainTextToken;

        $this->superviseur = User::factory()->create(['statut' => 'actif', 'password' => bcrypt('pw')]);
        $this->superviseur->assignRole('superviseur');
        $this->superviseurToken = $this->superviseur->createToken('t')->plainTextToken;
    }

    private function makeDossier(array $attrs = []): DossierFret
    {
        return DossierFret::create(array_merge([
            'reference_metier' => 'REF-' . Str::random(6),
            'type_operation'   => 'import',
            'statut'           => 'brouillon',
            'created_by'       => $this->admin->id,
        ], $attrs));
    }

    // ─── CREATE ────────────────────────────────────────────────────────────────

    /** @test */
    public function agent_validation_can_create_dossier(): void
    {
        $response = $this->withToken($this->agentToken)
            ->postJson('/api/v1/dossiers', [
                'reference_metier' => 'REF-TEST-001',
                'type_operation'   => 'import',
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.type_operation', 'import');
    }

    /** @test */
    public function agent_securite_cannot_create_dossier(): void
    {
        Role::firstOrCreate(['name' => 'agent_securite', 'guard_name' => 'web']);
        $user = User::factory()->create(['statut' => 'actif']);
        $user->assignRole('agent_securite');
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)
             ->postJson('/api/v1/dossiers', ['reference_metier' => 'X', 'type_operation' => 'import'])
             ->assertStatus(403);
    }

    // ─── UPDATE ────────────────────────────────────────────────────────────────

    /** @test */
    public function can_update_dossier_in_brouillon_state(): void
    {
        $dossier = $this->makeDossier();

        $response = $this->withToken($this->adminToken)
            ->putJson("/api/v1/dossiers/{$dossier->id}", [
                'type_operation' => 'export',
            ]);

        $response->assertStatus(200)
                 ->assertJsonPath('data.type_operation', 'export');
    }

    /** @test */
    public function cannot_update_dossier_in_valide_state(): void
    {
        $dossier = $this->makeDossier(['statut' => 'valide']);

        $this->withToken($this->adminToken)
             ->putJson("/api/v1/dossiers/{$dossier->id}", ['type_operation' => 'export'])
             ->assertStatus(409);
    }

    // ─── SOUMETTRE ─────────────────────────────────────────────────────────────

    /** @test */
    public function can_soumettre_dossier_in_brouillon(): void
    {
        $dossier = $this->makeDossier();

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/soumettre")
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'soumis');
    }

    /** @test */
    public function cannot_soumettre_already_soumis_dossier(): void
    {
        $dossier = $this->makeDossier(['statut' => 'soumis']);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/soumettre")
             ->assertStatus(409);
    }

    // ─── VALIDER ───────────────────────────────────────────────────────────────

    /** @test */
    public function cannot_valider_dossier_without_documents(): void
    {
        $dossier = $this->makeDossier(['statut' => 'soumis']);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/valider")
             ->assertStatus(409)
             ->assertJsonFragment(['message' => 'Documents manquants ou non conformes dans le dossier.']);
    }

    /** @test */
    public function can_valider_dossier_with_all_valid_documents(): void
    {
        $dossier = $this->makeDossier(['statut' => 'soumis']);

        Document::create([
            'dossier_fret_id'     => $dossier->id,
            'type_document'       => 'manifeste',
            'chemin_fichier'      => 'docs/test.pdf',
            'statut_verification' => 'conforme',
        ]);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/valider")
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'valide');
    }

    /** @test */
    public function cannot_valider_dossier_with_non_conforme_document(): void
    {
        $dossier = $this->makeDossier(['statut' => 'soumis']);

        Document::create([
            'dossier_fret_id'     => $dossier->id,
            'type_document'       => 'manifeste',
            'chemin_fichier'      => 'docs/test.pdf',
            'statut_verification' => 'non_conforme',
        ]);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/valider")
             ->assertStatus(409);
    }

    // ─── REJETER ───────────────────────────────────────────────────────────────

    /** @test */
    public function can_rejeter_soumis_dossier(): void
    {
        $dossier = $this->makeDossier(['statut' => 'soumis']);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/rejeter", [
                 'motif_rejet' => 'Documents insuffisants.',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'rejete');
    }

    /** @test */
    public function cannot_rejeter_brouillon_dossier(): void
    {
        $dossier = $this->makeDossier();

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/rejeter", [
                 'motif_rejet' => 'Raison.',
             ])
             ->assertStatus(409);
    }

    // ─── AFFECTER ──────────────────────────────────────────────────────────────

    /** @test */
    public function can_affecter_chauffeur_actif_to_dossier(): void
    {
        $transporteur = Transporteur::create([
            'raison_sociale'    => 'Trans SA',
            'numero_agrement'   => 'AGR-' . uniqid(),
            'contact_email'     => 'contact@trans.bj',
            'contact_telephone' => '+22900000000',
            'statut'            => 'actif',
        ]);

        $chauffeur = Chauffeur::create([
            'nom'                   => 'Dupont',
            'prenom'                => 'Jean',
            'numero_permis'         => 'A12345',
            'numero_piece_identite' => 'CNI-001',
            'date_expiration_permis'=> now()->addYear()->toDateString(),
            'transporteur_id'       => $transporteur->id,
            'statut'                => 'actif',
        ]);

        $vehicule = Vehicule::create([
            'immatriculation'   => 'AB-123-CD',
            'type_vehicule'     => 'camion',
            'numero_carte_grise'=> 'CG-001',
            'transporteur_id'   => $transporteur->id,
            'statut'            => 'actif',
        ]);

        $dossier = $this->makeDossier(['statut' => 'soumis']);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/affecter", [
                 'chauffeur_id' => $chauffeur->id,
                 'vehicule_id'  => $vehicule->id,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.chauffeur.id', $chauffeur->id);
    }

    /** @test */
    public function cannot_affecter_inactive_chauffeur(): void
    {
        $transporteur = Transporteur::create([
            'raison_sociale'    => 'Trans SA',
            'numero_agrement'   => 'AGR-B-' . uniqid(),
            'contact_email'     => 'contact2@trans.bj',
            'contact_telephone' => '+22911111111',
            'statut'            => 'actif',
        ]);

        $chauffeur = Chauffeur::create([
            'nom'                   => 'Dupont',
            'prenom'                => 'Jean',
            'numero_permis'         => 'B99999',
            'numero_piece_identite' => 'CNI-002',
            'date_expiration_permis'=> now()->addYear()->toDateString(),
            'transporteur_id'       => $transporteur->id,
            'statut'                => 'suspendu',
        ]);

        $vehicule = Vehicule::create([
            'immatriculation'   => 'XY-456-ZZ',
            'type_vehicule'     => 'camion',
            'numero_carte_grise'=> 'CG-002',
            'transporteur_id'   => $transporteur->id,
            'statut'            => 'actif',
        ]);

        $dossier = $this->makeDossier(['statut' => 'soumis']);

        $this->withToken($this->adminToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/affecter", [
                 'chauffeur_id' => $chauffeur->id,
                 'vehicule_id'  => $vehicule->id,
             ])
             ->assertStatus(409)
             ->assertJsonFragment(['message' => 'Chauffeur non actif.']);
    }

    // ─── LITIGE & CLÔTURE ──────────────────────────────────────────────────────

    /** @test */
    public function superviseur_can_put_dossier_in_litige(): void
    {
        $dossier = $this->makeDossier(['statut' => 'valide']);

        $this->withToken($this->superviseurToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/litige", [
                 'motif' => 'Désaccord douane.',
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'en_litige');
    }

    /** @test */
    public function superviseur_can_cloturer_dossier(): void
    {
        $dossier = $this->makeDossier(['statut' => 'valide']);

        $this->withToken($this->superviseurToken)
             ->postJson("/api/v1/dossiers/{$dossier->id}/cloturer")
             ->assertStatus(200)
             ->assertJsonPath('data.statut', 'cloture');
    }

    // ─── HISTORIQUE ────────────────────────────────────────────────────────────

    /** @test */
    public function can_get_affectation_historique(): void
    {
        $dossier = $this->makeDossier();

        $this->withToken($this->adminToken)
             ->getJson("/api/v1/dossiers/{$dossier->id}/historique")
             ->assertStatus(200)
             ->assertJsonStructure(['data']);
    }

    // ─── INDEX & PAGINATION ────────────────────────────────────────────────────

    /** @test */
    public function can_list_dossiers_with_pagination(): void
    {
        $this->makeDossier();
        $this->makeDossier(['reference_metier' => 'REF-002', 'type_operation' => 'export']);

        $response = $this->withToken($this->adminToken)
                         ->getJson('/api/v1/dossiers');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data', 'links', 'meta']);
    }
}
