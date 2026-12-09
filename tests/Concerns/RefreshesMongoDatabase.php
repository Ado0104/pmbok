<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait RefreshesMongoDatabase
{
    protected function refreshMongoDatabase(): void
    {
        $connection = DB::connection('mongodb');
        if (! method_exists($connection, 'getDatabase')) {
            return;
        }

        $database = $connection->getDatabase();
        foreach ([
            'users',
            'audit_logs',
            'projects',
            'phase_templates',
            'project_charters',
            'stakeholders',
            'project_plans',
            'baseline_versions',
            'project_risks',
            'execution_tasks',
            'project_incidents',
            'execution_deliverables',
            'evm_snapshots',
            'change_requests',
            'lessons_learned',
            'project_closures',
            'kpi_thresholds',
            'password_reset_tokens',
        ] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }
}
