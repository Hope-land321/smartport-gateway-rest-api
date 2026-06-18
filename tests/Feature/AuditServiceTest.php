<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_log_actions_and_compute_hashes(): void
    {
        // Log first action
        AuditService::log('create', 'User', 'user-1', null, ['name' => 'Alice']);

        $firstLog = AuditLog::first();
        $this->assertNotNull($firstLog);
        $this->assertEquals('0000000000000000', $firstLog->hash_precedent);
        $this->assertEquals(
            AuditService::computeHash('create', 'User', 'user-1', ['name' => 'Alice'], '0000000000000000'),
            $firstLog->hash_courant
        );

        // Log second action
        AuditService::log('update', 'User', 'user-1', ['name' => 'Alice'], ['name' => 'Bob']);

        $secondLog = AuditLog::orderBy('created_at', 'desc')->orderBy('id', 'desc')->first();
        $this->assertEquals($firstLog->hash_courant, $secondLog->hash_precedent);
        $this->assertEquals(
            AuditService::computeHash('update', 'User', 'user-1', ['name' => 'Bob'], $firstLog->hash_courant),
            $secondLog->hash_courant
        );
    }

    /** @test */
    public function it_can_verify_a_valid_chain(): void
    {
        AuditService::log('create', 'User', 'user-1', null, ['name' => 'Alice']);
        AuditService::log('update', 'User', 'user-1', ['name' => 'Alice'], ['name' => 'Bob']);
        AuditService::log('delete', 'User', 'user-1', ['name' => 'Bob'], null);

        $logs = AuditLog::all();
        $result = AuditService::verifyChain($logs);

        $this->assertTrue($result['valide']);
        $this->assertEquals(3, $result['logs_verifies']);
        $this->assertEmpty($result['logs_invalides']);
    }

    /** @test */
    public function it_detects_tampering_in_the_chain(): void
    {
        AuditService::log('create', 'User', 'user-1', null, ['name' => 'Alice']);
        AuditService::log('update', 'User', 'user-1', ['name' => 'Alice'], ['name' => 'Bob']);
        AuditService::log('delete', 'User', 'user-1', ['name' => 'Bob'], null);

        // Tamper with the second log
        $secondLog = AuditLog::where('action', 'update')->first();
        $secondLog->apres = ['name' => 'Hacker'];
        $secondLog->save();

        $logs = AuditLog::all();
        $result = AuditService::verifyChain($logs);

        $this->assertFalse($result['valide']);
        $this->assertEquals(3, $result['logs_verifies']);
        $this->assertContains($secondLog->id, $result['logs_invalides']);
    }
}
