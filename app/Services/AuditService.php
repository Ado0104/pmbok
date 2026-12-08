<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditService
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'remember_token',
        'secret',
    ];

    /**
     * Registra un evento inmutable en la bitácora de auditoría.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?User $actor = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
        ?string $actorEmailFallback = null,
    ): AuditLog {
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);

        return AuditLog::create([
            'actor_id' => $actor !== null ? (string) $actor->getKey() : null,
            'actor_name' => $actor?->name,
            'actor_email' => $actor !== null ? $actor->email : ($actorEmailFallback !== null ? mb_strtolower(trim($actorEmailFallback)) : null),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues !== null ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues !== null ? $this->sanitize($newValues) : null,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent(),
            'created_at' => now('UTC'),
        ]);
    }

    /**
     * Consulta la bitácora aplicando filtros opcionales.
     *
     * @param  array{action?: string|null, entity_type?: string|null, actor_email?: string|null, from?: string|null, to?: string|null}  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = AuditLog::query()->orderByDesc('created_at');

        if (! empty($filters['action'])) {
            $query->where('action', (string) $filters['action']);
        }

        if (! empty($filters['entity_type'])) {
            $query->where('entity_type', (string) $filters['entity_type']);
        }

        if (! empty($filters['actor_email'])) {
            $email = trim((string) $filters['actor_email']);
            $query->where('actor_email', 'regexp', '/'.preg_quote($email, '/').'/i');
        }

        if (! empty($filters['from'])) {
            $from = CarbonImmutable::parse((string) $filters['from'], 'UTC')->startOfDay();
            $query->where('created_at', '>=', $from);
        }

        if (! empty($filters['to'])) {
            $to = CarbonImmutable::parse((string) $filters['to'], 'UTC')->endOfDay();
            $query->where('created_at', '<=', $to);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return list<string>
     */
    public function availableActions(): array
    {
        return $this->distinctValues('action');
    }

    /**
     * @return list<string>
     */
    public function availableEntityTypes(): array
    {
        return $this->distinctValues('entity_type');
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            if (in_array(mb_strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[OCULTO]';

                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $nested */
                $nested = $value;
                $sanitized[$key] = $this->sanitize($nested);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    /**
     * @return list<string>
     */
    private function distinctValues(string $field): array
    {
        $connection = DB::connection('mongodb');
        if (! method_exists($connection, 'getDatabase')) {
            return [];
        }

        $raw = $connection->getDatabase()->selectCollection('audit_logs')->distinct($field);
        $values = [];

        foreach ($raw as $item) {
            if (is_string($item) && $item !== '') {
                $values[] = $item;
            }
        }

        sort($values);

        return array_values(array_unique($values));
    }
}
