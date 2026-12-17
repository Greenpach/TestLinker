<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Profile;
use App\Modules\Moderation\Http\Resources\AuditLogResource;
use App\Modules\Moderation\Models\AdminLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Journal d'audit (permission audit.view) : lecture seule, du plus récent au plus ancien. */
class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:60', 'regex:/^[a-z_.]+$/'],
            'actor' => ['nullable', 'string', 'max:30'],
            'target_type' => ['nullable', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
            'target_id' => ['nullable', 'integer'],
        ]);

        $logs = AdminLog::query()->with('actor.profile')
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where(fn ($w) => $w->where('action', $action)->orWhere('action', 'like', $action.'.%')))
            ->when($filters['actor'] ?? null, fn ($q, $actor) => $q->whereHas('actor.profile', fn ($p) => $p->where('username_normalized', Profile::normalize($actor))))
            ->when($filters['target_type'] ?? null, fn ($q, $type) => $q->where('target_type', $type))
            ->when($filters['target_id'] ?? null, fn ($q, $id) => $q->where('target_id', $id))
            ->latest('id')
            ->paginate(50)->withQueryString();

        return AuditLogResource::collection($logs);
    }
}
