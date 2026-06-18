<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, bool $mfaActive = false): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create([
            'statut'     => 'actif',
            'mfa_active' => $mfaActive,
            'password'   => bcrypt('password123'),
        ]);

        $user->assignRole($role);
        return $user;
    }

    /** @test */
    public function it_returns_401_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email'       => 'notexist@test.com',
            'mot_de_passe' => 'wrong',
        ]);

        $response->assertStatus(401)
                 ->assertJsonFragment(['message' => 'Identifiants invalides']);
    }

    /** @test */
    public function it_returns_token_for_valid_agent_securite_credentials(): void
    {
        $user = $this->createUserWithRole('agent_securite');

        $response = $this->postJson('/api/v1/auth/login', [
            'email'       => $user->email,
            'mot_de_passe' => 'password123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['access_token', 'token_type']);
    }

    /** @test */
    public function it_returns_202_for_sensitive_role_with_mfa(): void
    {
        $user = $this->createUserWithRole('admin', true);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'       => $user->email,
            'mot_de_passe' => 'password123',
        ]);

        $response->assertStatus(202)
                 ->assertJsonFragment(['message' => 'Validation MFA requise']);
    }

    /** @test */
    public function it_returns_403_for_inactive_user(): void
    {
        $user = $this->createUserWithRole('agent_securite');
        $user->update(['statut' => 'suspendu']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'       => $user->email,
            'mot_de_passe' => 'password123',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function authenticated_user_can_logout(): void
    {
        $user = $this->createUserWithRole('agent_securite');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
                         ->postJson('/api/v1/auth/logout');

        $response->assertStatus(204);
    }

    /** @test */
    public function it_returns_401_for_protected_route_without_token(): void
    {
        $this->getJson('/api/v1/users')
             ->assertStatus(401);
    }
}
