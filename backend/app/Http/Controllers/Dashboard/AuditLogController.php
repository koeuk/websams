<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->input('filter', []);

        $logs = AuditLog::query()
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('auditable_label', 'like', "%{$s}%")
                ->orWhere('user_name', 'like', "%{$s}%")
                ->orWhere('ip_address', 'like', "%{$s}%")))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('auditable_type', $v))
            ->when($filters['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['auditable_id'] ?? null, fn ($q, $v) => $q->where('auditable_id', $v))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest('created_at')->latest('id')
            ->paginate($this->limit())
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id'         => $log->id,
                'action'     => $log->action,
                'type'       => $log->auditable_type ? class_basename($log->auditable_type) : null,
                'type_full'  => $log->auditable_type,
                'subject_id' => $log->auditable_id,
                'label'      => $log->auditable_label,
                'user_id'    => $log->user_id,
                'user_name'  => $log->user_name,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $log->created_at,
            ]);

        return Inertia::render('AuditLogs/Index', [
            'logs'    => $logs,
            'filters' => $filters,
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'types'   => AuditLog::query()->whereNotNull('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type')
                ->map(fn ($t) => ['value' => $t, 'label' => class_basename($t)]),
            'users'   => User::withTrashed()->whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->select('user_id'))
                ->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }
}
