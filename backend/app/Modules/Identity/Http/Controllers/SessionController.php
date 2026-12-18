<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sessions ouvertes du membre (§5.1) : où il est connecté, et fermeture à distance.
 * L'identifiant réel d'une session n'est jamais renvoyé : on expose une empreinte.
 */
class SessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $current = $request->session()->getId();

        $sessions = DB::table('sessions')->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($s) => [
                'key' => self::key($s->id),
                'current' => hash_equals($s->id, $current),
                'device' => self::describe($s->user_agent),
                'ip_address' => $s->ip_address,
                'last_active_at' => Carbon::createFromTimestamp($s->last_activity)->toIso8601ZuluString(),
            ]);

        return response()->json(['data' => $sessions->values()]);
    }

    /** Ferme une autre session. */
    public function destroy(Request $request, string $key): Response
    {
        $current = $request->session()->getId();
        $target = DB::table('sessions')->where('user_id', $request->user()->id)->pluck('id')
            ->first(fn ($id) => hash_equals(self::key($id), $key) && $id !== $current);
        abort_if($target === null, 404);

        DB::table('sessions')->where('id', $target)->delete();
        $this->forgetRememberedDevices($request);

        return response()->noContent();
    }

    /** Ferme toutes les autres sessions ; celle en cours reste ouverte. */
    public function destroyOthers(Request $request): Response
    {
        DB::table('sessions')->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())->delete();
        $this->forgetRememberedDevices($request);

        return response()->noContent();
    }

    /** Un appareil fermé ne doit pas se reconnecter tout seul avec « Se souvenir de moi ». */
    private function forgetRememberedDevices(Request $request): void
    {
        $request->user()->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    public static function key(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 32);
    }

    /** Résumé lisible du navigateur et du système, sans bibliothèque externe. */
    public static function describe(?string $agent): array
    {
        $agent ??= '';
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };
        $os = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return ['browser' => $browser, 'os' => $os];
    }
}
