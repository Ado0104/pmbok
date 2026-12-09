<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EnsureMongoIndexesCommand extends Command
{
    protected $signature = 'mongodb:ensure-indexes';

    protected $description = 'Crea los índices requeridos en MongoDB para usuarios, auditoría, proyectos y tokens.';

    public function handle(): int
    {
        $connection = DB::connection('mongodb');

        if (! method_exists($connection, 'getDatabase')) {
            $this->error('La conexión mongodb no está disponible.');

            return self::FAILURE;
        }

        $database = $connection->getDatabase();

        $database->selectCollection('users')->createIndex(['email' => 1], ['unique' => true, 'name' => 'email_unique']);
        $database->selectCollection('users')->createIndex(['role' => 1], ['name' => 'role_idx']);
        $database->selectCollection('users')->createIndex(['is_active' => 1], ['name' => 'is_active_idx']);

        $database->selectCollection('audit_logs')->createIndex(['created_at' => -1], ['name' => 'created_at_desc']);
        $database->selectCollection('audit_logs')->createIndex(['action' => 1], ['name' => 'action_idx']);
        $database->selectCollection('audit_logs')->createIndex(['entity_type' => 1], ['name' => 'entity_type_idx']);
        $database->selectCollection('audit_logs')->createIndex(['actor_id' => 1], ['name' => 'actor_id_idx']);
        $database->selectCollection('audit_logs')->createIndex(['actor_email' => 1], ['name' => 'actor_email_idx']);

        $database->selectCollection('projects')->createIndex(['code' => 1], ['unique' => true, 'name' => 'code_unique']);
        $database->selectCollection('projects')->createIndex(['manager_id' => 1], ['name' => 'manager_id_idx']);
        $database->selectCollection('projects')->createIndex(['current_phase' => 1], ['name' => 'current_phase_idx']);
        $database->selectCollection('projects')->createIndex(['status' => 1], ['name' => 'status_idx']);

        $database->selectCollection('phase_templates')->createIndex(['phase' => 1], ['unique' => true, 'name' => 'phase_unique']);
        $database->selectCollection('phase_templates')->createIndex(['order' => 1], ['name' => 'order_idx']);

        $database->selectCollection('project_charters')->createIndex(['project_id' => 1], ['unique' => true, 'name' => 'charter_project_unique']);

        $database->selectCollection('stakeholders')->createIndex(['project_id' => 1], ['name' => 'stakeholder_project_idx']);
        $database->selectCollection('stakeholders')->createIndex(['project_id' => 1, 'power_level' => 1, 'interest_level' => 1], ['name' => 'stakeholder_matrix_idx']);

        $database->selectCollection('project_plans')->createIndex(['project_id' => 1], ['unique' => true, 'name' => 'plan_project_unique']);
        $database->selectCollection('baseline_versions')->createIndex(['project_id' => 1, 'version' => 1], ['unique' => true, 'name' => 'baseline_project_version_unique']);
        $database->selectCollection('project_risks')->createIndex(['project_id' => 1, 'severity' => -1], ['name' => 'risk_project_severity_idx']);
        $database->selectCollection('project_risks')->createIndex(['project_id' => 1, 'code' => 1], ['unique' => true, 'name' => 'risk_project_code_unique']);

        $database->selectCollection('execution_tasks')->createIndex(['project_id' => 1, 'status' => 1], ['name' => 'exec_task_project_status_idx']);
        $database->selectCollection('execution_tasks')->createIndex(['project_id' => 1, 'code' => 1], ['unique' => true, 'name' => 'exec_task_project_code_unique']);
        $database->selectCollection('project_incidents')->createIndex(['project_id' => 1, 'status' => 1], ['name' => 'incident_project_status_idx']);
        $database->selectCollection('project_incidents')->createIndex(['project_id' => 1, 'code' => 1], ['unique' => true, 'name' => 'incident_project_code_unique']);
        $database->selectCollection('execution_deliverables')->createIndex(['project_id' => 1, 'code' => 1], ['unique' => true, 'name' => 'exec_deliverable_project_code_unique']);

        $database->selectCollection('evm_snapshots')->createIndex(['project_id' => 1, 'cutoff_date' => -1], ['name' => 'evm_project_cutoff_idx']);
        $database->selectCollection('change_requests')->createIndex(['project_id' => 1, 'status' => 1], ['name' => 'cr_project_status_idx']);
        $database->selectCollection('change_requests')->createIndex(['project_id' => 1, 'code' => 1], ['unique' => true, 'name' => 'cr_project_code_unique']);
        $database->selectCollection('lessons_learned')->createIndex(['project_id' => 1, 'created_at' => -1], ['name' => 'lesson_project_created_idx']);
        $database->selectCollection('project_closures')->createIndex(['project_id' => 1], ['unique' => true, 'name' => 'closure_project_unique']);
        $database->selectCollection('kpi_thresholds')->createIndex(['key' => 1], ['unique' => true, 'name' => 'threshold_key_unique']);

        $database->selectCollection('password_reset_tokens')->createIndex(['email' => 1], ['name' => 'email_idx']);

        $this->info('Índices de MongoDB verificados correctamente.');

        return self::SUCCESS;
    }
}
