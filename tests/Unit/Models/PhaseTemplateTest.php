<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\ProjectPhase;
use App\Models\PhaseTemplate;
use Database\Seeders\PhaseTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

class PhaseTemplateTest extends TestCase
{
    use RefreshesMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshMongoDatabase();
    }

    public function test_phase_template_seeder_populates_five_ordered_phases_with_pmbok_domains(): void
    {
        (new PhaseTemplateSeeder)->run();

        $templates = PhaseTemplate::query()->orderBy('order')->get();

        $this->assertCount(5, $templates);
        $this->assertSame(ProjectPhase::Inicio->value, $templates[0]->phase);
        $this->assertSame(ProjectPhase::Cierre->value, $templates[4]->phase);

        foreach ($templates as $template) {
            $this->assertNotEmpty($template->deliverables);
            foreach ($template->deliverables as $deliverable) {
                $this->assertNotEmpty($deliverable['code']);
                $this->assertNotEmpty($deliverable['title']);
                $this->assertNotEmpty($deliverable['pmbok_domains']);
            }
        }
    }
}
