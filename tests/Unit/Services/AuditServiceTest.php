<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_record_persists_sanitized_audit_entry_with_actor_and_request_metadata(): void
    {
        $actor = User::create([
            'name' => 'Líder PMO',
            'email' => 'pmo@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $request = Request::create('/admin/usuarios', 'POST', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.15',
            'HTTP_USER_AGENT' => 'PMBOK-Test-Agent',
        ]);

        $service = new AuditService;
        $entry = $service->record(
            action: 'user.created',
            entityType: 'user',
            entityId: 'usr-99',
            actor: $actor,
            oldValues: null,
            newValues: [
                'name' => 'Gerente Nuevo',
                'email' => 'gerente@utpl.edu.ec',
                'password' => 'Secreto123!',
                'nested' => ['token' => 'tok-abc'],
            ],
            request: $request,
        );

        $this->assertInstanceOf(AuditLog::class, $entry);
        $this->assertSame((string) $actor->getKey(), $entry->actor_id);
        $this->assertSame('pmo@utpl.edu.ec', $entry->actor_email);
        $this->assertSame('10.0.0.15', $entry->ip_address);
        $this->assertSame('PMBOK-Test-Agent', $entry->user_agent);
        $this->assertSame('[OCULTO]', $entry->new_values['password'] ?? null);
        $this->assertSame('[OCULTO]', $entry->new_values['nested']['token'] ?? null);
        $this->assertSame('gerente@utpl.edu.ec', $entry->new_values['email'] ?? null);
    }

    public function test_search_filters_by_action_entity_type_actor_email_and_dates(): void
    {
        $service = new AuditService;

        AuditLog::create([
            'actor_id' => '1',
            'actor_name' => 'PMO',
            'actor_email' => 'pmo@utpl.edu.ec',
            'action' => 'auth.login.success',
            'entity_type' => 'auth',
            'entity_id' => '1',
            'created_at' => now('UTC')->subDays(5),
        ]);

        AuditLog::create([
            'actor_id' => '1',
            'actor_name' => 'PMO',
            'actor_email' => 'pmo@utpl.edu.ec',
            'action' => 'user.role_changed',
            'entity_type' => 'user',
            'entity_id' => '2',
            'old_values' => ['role' => 'administrador'],
            'new_values' => ['role' => 'superadmin'],
            'created_at' => now('UTC')->subHours(2),
        ]);

        AuditLog::create([
            'actor_id' => null,
            'actor_name' => null,
            'actor_email' => 'intruder@utpl.edu.ec',
            'action' => 'auth.login.failed',
            'entity_type' => 'auth',
            'entity_id' => null,
            'created_at' => now('UTC')->subHour(),
        ]);

        $byAction = $service->search(['action' => 'user.role_changed']);
        $this->assertSame(1, $byAction->total());

        $byEntity = $service->search(['entity_type' => 'auth']);
        $this->assertSame(2, $byEntity->total());

        $byEmail = $service->search(['actor_email' => 'INTRUDER']);
        $this->assertSame(1, $byEmail->total());

        $byDate = $service->search([
            'from' => now('UTC')->subDay()->toDateString(),
            'to' => now('UTC')->toDateString(),
        ]);
        $this->assertSame(2, $byDate->total());

        $this->assertContains('user.role_changed', $service->availableActions());
        $this->assertContains('auth', $service->availableEntityTypes());
    }
}
