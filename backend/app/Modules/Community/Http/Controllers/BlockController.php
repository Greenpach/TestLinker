<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\Block;
use App\Modules\Identity\Models\Profile;
use App\Support\Media\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Membres que j'ai bloqués. Un blocage empêche tout message entre les deux membres ; l'autre membre n'est pas prévenu. */
class BlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $blocks = Block::query()->where('blocker_id', $request->user()->id)
            ->with('blocked.profile')->latest('created_at')->latest('id')->get();

        return response()->json(['data' => $blocks->map(fn (Block $b) => [
            'username' => $b->blocked?->profile?->username,
            'avatar_url' => ImageStore::url($b->blocked?->profile?->avatar_path),
            'blocked_at' => $b->created_at?->toIso8601ZuluString(),
        ])->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $me = $request->user();
        $target = $this->member($request->validate(['username' => ['required', 'string', 'max:30']])['username']);
        if ($target->id === $me->id) {
            throw ValidationException::withMessages(['username' => __('validation.block_self')]);
        }
        $block = Block::query()->firstOrNew(['blocker_id' => $me->id, 'blocked_id' => $target->id]);
        $created = ! $block->exists;
        if ($created) {
            $block->forceFill(['blocker_id' => $me->id, 'blocked_id' => $target->id])->save();
        }

        return response()->json(['data' => ['username' => $target->profile->username, 'blocked' => true]], $created ? 201 : 200);
    }

    public function destroy(Request $request, string $username): JsonResponse
    {
        $target = $this->member($username);
        Block::query()->where('blocker_id', $request->user()->id)->where('blocked_id', $target->id)->delete();

        return response()->json(['data' => ['username' => $target->profile->username, 'blocked' => false]]);
    }

    private function member(string $username): User
    {
        $profile = Profile::query()->with('user.profile')->where('username_normalized', Profile::normalize($username))->first();
        abort_if($profile === null || $profile->user === null, 404);

        return $profile->user;
    }
}
