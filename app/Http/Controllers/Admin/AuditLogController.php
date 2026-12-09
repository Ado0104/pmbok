<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $filters = [
            'action' => $request->string('action')->toString(),
            'entity_type' => $request->string('entity_type')->toString(),
            'actor_email' => $request->string('actor_email')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
        ];

        return view('admin.audit.index', [
            'logs' => $this->auditService->search($filters),
            'filters' => $filters,
            'actions' => $this->auditService->availableActions(),
            'entityTypes' => $this->auditService->availableEntityTypes(),
        ]);
    }
}
