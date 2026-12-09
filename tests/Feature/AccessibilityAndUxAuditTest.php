<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PortfolioService;
use DOMDocument;
use DOMElement;
use Illuminate\Http\Request;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class AccessibilityAndUxAuditTest extends TestCase
{
    use RefreshesMongoDatabase;

    public function test_all_primary_routes_comply_with_wcag_22_aa_basics(): void
    {
        $this->refreshMongoDatabase();

        $pmo = User::create([
            'name' => 'PMO WCAG',
            'email' => 'pmo.wcag@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Gerente WCAG',
            'email' => 'ger.wcag@utpl.edu.ec',
            'password' => 'ClaveSegura123!',
            'role' => UserRole::Administrador,
            'is_active' => true,
        ]);

        $portfolio = new PortfolioService(new AuditService);
        $project = $portfolio->create([
            'code' => 'PRJ-WCAG',
            'name' => 'Proyecto Accesible',
            'sponsor_name' => 'Sponsor',
            'manager_id' => (string) $manager->getKey(),
            'budget_preliminary' => 25000,
        ], $pmo, Request::create('/admin/proyectos', 'POST'));
        $project->current_phase = ProjectPhase::Planificacion;
        $project->save();

        // Rutas públicas
        foreach (['/', '/login', '/recuperar-contrasena'] as $url) {
            $html = (string) $this->get($url)->assertStatus(200)->getContent();
            $this->assertWcagHtml($html, $url);
        }

        // Rutas del gerente (Planificación, Ejecución, Control, Cierre, CMI)
        $managerUrls = [
            '/proyectos',
            "/proyectos/{$project->getKey()}",
            "/proyectos/{$project->getKey()}/cmi",
            "/proyectos/{$project->getKey()}/planificacion",
            "/proyectos/{$project->getKey()}/planificacion/riesgos",
            "/proyectos/{$project->getKey()}/ejecucion/kanban",
            "/proyectos/{$project->getKey()}/ejecucion/incidentes",
            "/proyectos/{$project->getKey()}/ejecucion/entregables",
            "/proyectos/{$project->getKey()}/control/evm",
            "/proyectos/{$project->getKey()}/control/cambios",
            "/proyectos/{$project->getKey()}/control/lecciones",
            "/proyectos/{$project->getKey()}/cierre",
            '/lecciones-aprendidas',
        ];

        foreach ($managerUrls as $url) {
            $html = (string) $this->actingAs($manager)->get($url)->assertStatus(200)->getContent();
            $this->assertWcagHtml($html, $url);
        }

        // Rutas exclusivas Superadmin
        $pmoUrls = [
            '/cmi/portafolio',
            '/admin/cmi/umbrales',
            '/admin/fases',
            '/admin/usuarios',
            '/auditoria',
        ];

        foreach ($pmoUrls as $url) {
            $html = (string) $this->actingAs($pmo)->get($url)->assertStatus(200)->getContent();
            $this->assertWcagHtml($html, $url);
        }
    }

    private function assertWcagHtml(string $html, string $url): void
    {
        $this->assertStringContainsString('<html lang="es"', $html, "Falta lang=\"es\" en {$url}");
        $this->assertStringContainsString('href="#contenido-principal"', $html, "Falta skip-link en {$url}");
        $this->assertStringContainsString('<main id="contenido-principal"', $html, "Falta landmark <main> en {$url}");
        $this->assertStringContainsString('name="viewport"', $html, "Falta viewport responsive en {$url}");

        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $h1s = $dom->getElementsByTagName('h1');
        $this->assertGreaterThanOrEqual(1, $h1s->length, "Debe existir al menos un <h1> en {$url}");

        $labelTargets = [];
        foreach ($dom->getElementsByTagName('label') as $label) {
            if ($label->hasAttribute('for')) {
                $labelTargets[$label->getAttribute('for')] = true;
            }
        }

        foreach (['input', 'select', 'textarea'] as $tag) {
            /** @var DOMElement $el */
            foreach ($dom->getElementsByTagName($tag) as $el) {
                $type = strtolower($el->getAttribute('type'));
                if (in_array($type, ['hidden', 'submit', 'button'], true)) {
                    continue;
                }

                $hasAria = $el->hasAttribute('aria-label') || $el->hasAttribute('aria-labelledby');
                $id = $el->getAttribute('id');
                $hasExplicitLabel = $id !== '' && isset($labelTargets[$id]);

                $this->assertTrue(
                    $hasAria || $hasExplicitLabel,
                    "Control <{$tag} name=\"{$el->getAttribute('name')}\"> sin etiqueta accesible en {$url}",
                );
            }
        }
    }
}
