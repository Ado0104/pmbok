<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\PhaseTemplate;
use App\Models\User;
use Database\Seeders\PhaseTemplateSeeder;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class PhaseTemplateService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * @return Collection<int, PhaseTemplate>
     */
    public function allOrdered(): Collection
    {
        $templates = PhaseTemplate::query()->orderBy('order')->get();

        if ($templates->isEmpty()) {
            (new PhaseTemplateSeeder)->run();
            $templates = PhaseTemplate::query()->orderBy('order')->get();
        }

        return $templates;
    }

    public function findByPhase(string $phase): PhaseTemplate
    {
        $resolved = ProjectPhase::from($phase);
        $this->allOrdered();

        /** @var PhaseTemplate $template */
        $template = PhaseTemplate::query()->where('phase', $resolved->value)->firstOrFail();

        return $template;
    }

    /**
     * @param  array<int, array{
     *     code: string,
     *     title: string,
     *     description?: string|null,
     *     pmbok_domains: list<string>,
     *     required?: bool|int|string|null
     * }>  $deliverables
     */
    public function updateDeliverables(PhaseTemplate $template, array $deliverables, User $actor, Request $request): PhaseTemplate
    {
        if ($deliverables === []) {
            throw new DomainException('Cada fase debe tener al menos un entregable configurado.');
        }

        $normalized = [];
        $seenCodes = [];

        foreach ($deliverables as $item) {
            $code = mb_strtoupper(trim($item['code']));
            if (isset($seenCodes[$code])) {
                throw new DomainException("El código de entregable '{$code}' está duplicado en la fase.");
            }
            $seenCodes[$code] = true;

            $domains = array_values(array_unique(array_filter(
                $item['pmbok_domains'],
                static fn (string $domain): bool => $domain !== '',
            )));

            if ($domains === []) {
                throw new DomainException("El entregable '{$code}' debe asociarse al menos a un dominio del PMBOK 7.");
            }

            $normalized[] = [
                'code' => $code,
                'title' => trim($item['title']),
                'description' => trim((string) ($item['description'] ?? '')),
                'pmbok_domains' => $domains,
                'required' => filter_var($item['required'] ?? false, FILTER_VALIDATE_BOOL),
            ];
        }

        $oldDeliverables = $template->deliverables;
        $template->deliverables = $normalized;
        $template->save();

        $this->audit->record(
            action: 'phase_template.updated',
            entityType: 'phase_template',
            entityId: $template->phase,
            actor: $actor,
            oldValues: ['deliverables' => $oldDeliverables],
            newValues: ['deliverables' => $normalized],
            request: $request,
        );

        return $template;
    }
}
