<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Models\Report;
use App\Modules\Identity\Models\Profile;
use App\Modules\Moderation\Actions\LiftSanction;
use App\Modules\Moderation\Actions\SanctionMember;
use App\Modules\Moderation\Http\Resources\MemberResource;
use App\Modules\Moderation\Models\Sanction;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Membres : recherche et fiche (users.view), suspension, bannissement et rétablissement (users.suspend).
 * Chaque décision exige un motif et est inscrite au journal d'audit.
 */
class MemberController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_BANNED])],
            'staff' => ['nullable', 'boolean'],
        ]);
        $q = trim($filters['q'] ?? '');
        $byEmail = $q !== '' && str_contains($q, '@') && $request->user()->hasPermission('users.suspend');

        $users = User::query()->with(['profile', 'roles'])
            ->when($q !== '' && $byEmail, fn ($query) => $query->where('email', mb_strtolower($q)))
            ->when($q !== '' && ! $byEmail, fn ($query) => $query->whereHas('profile', fn ($p) => $p->whereRaw("username_normalized LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Profile::normalize($q)).'%'])))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($request->boolean('staff'), fn ($query) => $query->whereHas('roles'))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return MemberResource::collection($users);
    }

    public function show(User $user): MemberResource
    {
        return $this->detail($user);
    }

    public function suspend(Request $request, User $user, SanctionMember $sanction): MemberResource
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
            'until' => ['nullable', 'date', 'after:now', 'before:+5 years'],
        ]);
        $sanction($request->user(), $user, Sanction::SUSPENSION, $data['reason'], isset($data['until']) ? Carbon::parse($data['until']) : null);

        return $this->detail($user);
    }

    public function ban(Request $request, User $user, SanctionMember $sanction): MemberResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $sanction($request->user(), $user, Sanction::BAN, $data['reason']);

        return $this->detail($user);
    }

    public function reinstate(Request $request, User $user, LiftSanction $lift): MemberResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $lift($request->user(), $user, $data['reason']);

        return $this->detail($user);
    }

    private function detail(User $user): MemberResource
    {
        $user = User::query()->with(['profile', 'roles'])->findOrFail($user->id);
        $sanctions = Sanction::query()->where('user_id', $user->id)->with(['issuer.profile', 'lifter.profile'])->latest('id')->limit(20)->get();
        $subscription = Subscription::query()->current()->where('user_id', $user->id)->with('plan')->latest('ends_at')->first();

        $resource = new MemberResource($user);
        $resource->details = [
            'bio' => $user->profile?->bio,
            'stats' => [
                'applications' => Application::query()->where('owner_id', $user->id)->count(),
                'campaigns' => Campaign::query()->whereHas('application', fn ($q) => $q->where('owner_id', $user->id))->count(),
                'candidacies' => CampaignCandidate::query()->where('user_id', $user->id)->count(),
                'reports_received_open' => Report::query()->where('status', Report::OPEN)->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('reportable_type', 'user')->where('reportable_id', $user->id))
                    ->orWhere(fn ($q) => $q->where('reportable_type', 'message')->whereIn('reportable_id', fn ($s) => $s->select('id')->from('messages')->where('sender_id', $user->id)))
                    ->orWhere(fn ($q) => $q->where('reportable_type', 'campaign')->whereIn('reportable_id', Campaign::query()->select('campaigns.id')->whereHas('application', fn ($a) => $a->where('owner_id', $user->id))))
                )->count(),
                'reports_sent' => Report::query()->where('reporter_id', $user->id)->count(),
            ],
            'plan' => $subscription?->plan?->code ?? 'free',
            'plan_ends_at' => $subscription?->ends_at?->toIso8601ZuluString(),
            'sanctions' => $sanctions->map(fn (Sanction $s) => [
                'id' => $s->id,
                'type' => $s->type,
                'reason' => $s->reason,
                'starts_at' => $s->starts_at->toIso8601ZuluString(),
                'ends_at' => $s->ends_at?->toIso8601ZuluString(),
                'issued_by' => $s->issuer?->profile?->username,
                'lifted_at' => $s->lifted_at?->toIso8601ZuluString(),
                'lifted_by' => $s->lifter?->profile?->username,
                'lift_reason' => $s->lift_reason,
            ])->values(),
        ];

        return $resource;
    }
}
