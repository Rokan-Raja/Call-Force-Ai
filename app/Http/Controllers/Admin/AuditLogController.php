<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:50'],
            'actor_type' => ['nullable', 'string', 'max:30'],
            'event' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AuditLog::query()
            ->with('user:id,name')
            ->latest('created_at');

        if (filled($filters['category'] ?? null)) {
            $query->where('category', $filters['category']);
        }

        if (filled($filters['actor_type'] ?? null)) {
            $query->where('actor_type', $filters['actor_type']);
        }

        if (filled($filters['event'] ?? null)) {
            $query->where('event', $filters['event']);
        }

        if (filled($filters['user_id'] ?? null)) {
            $query->where('user_id', $filters['user_id']);
        }

        $query->betweenDates($filters['from'] ?? null, $filters['to'] ?? null);

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search): void {
                $q->where('event', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        $logs = $query->paginate($filters['per_page'] ?? 25);

        $logs->getCollection()->transform(
            fn (AuditLog $log): AuditLog => $log->makeVisible(['properties', 'old_values', 'new_values']),
        );

        return ApiResponse::success($logs);
    }
}
