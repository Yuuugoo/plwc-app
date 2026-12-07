<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The activity log: super-admin only ("view activity log"). */
class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'area' => ['nullable', Rule::in(array_keys(ActivityLog::AREAS))],
            'user' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $logs = ActivityLog::query()
            ->with('user:id,name,avatar')
            ->when($filters['area'] ?? null, fn ($q, $area) => $q->where('area', $area))
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$search}%")
                ->orWhere('user_name', 'like', "%{$search}%")
                ->orWhere('ip_address', 'like', "{$search}%")))
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (ActivityLog $log) => [
                'id' => $log->id,
                'at' => $log->created_at?->toIso8601String(),
                'user' => $log->user_name,
                'user_id' => $log->user_id,
                'avatar_url' => $log->user?->avatarUrl(),
                'area' => $log->area,
                'action' => $log->action,
                'description' => $log->description,
                'ip' => $log->ip_address,
            ]);

        return Inertia::render('Admin/Activity/Index', [
            'logs' => $logs,
            'filters' => [
                'area' => $filters['area'] ?? '',
                'user' => isset($filters['user']) ? (string) $filters['user'] : '',
                'search' => $search,
            ],
            'areas' => collect(ActivityLog::AREAS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'people' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
