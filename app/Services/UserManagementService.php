<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class UserManagementService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array{search?: string|null, role?: string|null, status?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()->orderBy('name');

        if (! empty($filters['search'])) {
            $term = preg_quote(trim((string) $filters['search']), '/');
            $query->where(static function ($sub) use ($term): void {
                $sub->where('name', 'regexp', "/{$term}/i")
                    ->orWhere('email', 'regexp', "/{$term}/i");
            });
        }

        if (! empty($filters['role'])) {
            $query->where('role', (string) $filters['role']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('is_active', $filters['status'] === 'active');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data, User $actor, Request $request): User
    {
        $user = User::create([
            'name' => trim($data['name']),
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::from($data['role']),
            'is_active' => true,
        ]);

        $this->audit->record(
            action: 'user.created',
            entityType: 'user',
            entityId: (string) $user->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ],
            request: $request,
        );

        return $user;
    }

    /**
     * @param  array{name: string, email: string, role: string, password?: string|null}  $data
     */
    public function update(User $target, array $data, User $actor, Request $request): User
    {
        $newRole = UserRole::from($data['role']);

        if ($target->isSuperadmin() && $target->is_active && $newRole !== UserRole::Superadmin && $this->activeSuperadminCount() <= 1) {
            throw new DomainException('Debe permanecer al menos un Superadmin activo en el sistema.');
        }

        $oldValues = [
            'name' => $target->name,
            'email' => $target->email,
            'role' => $target->role->value,
        ];

        $target->name = trim($data['name']);
        $target->email = $data['email'];
        $target->role = $newRole;

        if (! empty($data['password'])) {
            $target->password = $data['password'];
        }

        $target->save();

        $newValues = [
            'name' => $target->name,
            'email' => $target->email,
            'role' => $target->role->value,
        ];

        $this->audit->record(
            action: 'user.updated',
            entityType: 'user',
            entityId: (string) $target->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: $newValues,
            request: $request,
        );

        if ($oldValues['role'] !== $newValues['role']) {
            $this->audit->record(
                action: 'user.role_changed',
                entityType: 'user',
                entityId: (string) $target->getKey(),
                actor: $actor,
                oldValues: ['role' => $oldValues['role']],
                newValues: ['role' => $newValues['role']],
                request: $request,
            );
        }

        return $target;
    }

    public function toggleActive(User $target, User $actor, Request $request): User
    {
        if ((string) $target->getKey() === (string) $actor->getKey()) {
            throw new DomainException('No puedes desactivar tu propia cuenta.');
        }

        $nextState = ! $target->is_active;

        if (! $nextState && $target->isSuperadmin() && $this->activeSuperadminCount() <= 1) {
            throw new DomainException('Debe permanecer al menos un Superadmin activo en el sistema.');
        }

        $oldState = $target->is_active;
        $target->is_active = $nextState;
        $target->save();

        $this->audit->record(
            action: 'user.status_changed',
            entityType: 'user',
            entityId: (string) $target->getKey(),
            actor: $actor,
            oldValues: ['is_active' => $oldState],
            newValues: ['is_active' => $nextState],
            request: $request,
        );

        return $target;
    }

    private function activeSuperadminCount(): int
    {
        return User::query()
            ->where('role', UserRole::Superadmin->value)
            ->where('is_active', true)
            ->count();
    }
}
