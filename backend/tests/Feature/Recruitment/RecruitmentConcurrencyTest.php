<?php

namespace Tests\Feature\Recruitment;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Actions\ApplyToCampaign;
use App\Modules\Recruitment\Actions\DecideCandidacy;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Support\CapacityReached;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;
use Throwable;

/**
 * Opérations réellement simultanées (§6.2, §6.3, test n° 11 du cahier des charges) :
 * plusieurs processus, chacun avec sa propre connexion MySQL, lancés en même temps.
 * Nécessite MySQL (les verrous SELECT … FOR UPDATE n'existent pas sous SQLite) :
 *   DB_CONNECTION=mysql DB_DATABASE=… php artisan test --group=concurrency
 */
#[Group('concurrency')]
class RecruitmentConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mysql' || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Test de concurrence : nécessite MySQL et l\'extension pcntl.');
        }
        parent::setUp();
        Notification::fake();
    }

    /**
     * Lance chaque tâche dans un processus séparé, au même instant, et renvoie leurs résultats.
     *
     * @param  list<callable(): string>  $tasks
     * @return list<string>
     */
    private function inParallel(array $tasks): array
    {
        DB::disconnect(); // chaque processus ouvre sa propre connexion
        $start = microtime(true) + 0.5;
        $files = [];
        $pids = [];

        foreach ($tasks as $i => $task) {
            $files[$i] = tempnam(sys_get_temp_dir(), 'tl-race-');
            $pid = pcntl_fork();
            if ($pid === 0) {
                time_sleep_until($start);
                try {
                    $result = $task();
                } catch (Throwable $e) {
                    $result = 'error:'.$e::class.':'.$e->getMessage();
                }
                file_put_contents($files[$i], $result);
                // Quitte sans exécuter les fonctions d'arrêt de PHPUnit.
                posix_kill(getmypid(), SIGKILL);
            }
            $pids[] = $pid;
        }
        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
        }

        return array_map(function ($f) {
            $r = (string) file_get_contents($f);
            unlink($f);

            return $r;
        }, $files);
    }

    private function campaign(User $dev, int $capacity): Campaign
    {
        $app = Application::factory()->create(['owner_id' => $dev->id]);

        return Campaign::factory()->published()->create(['application_id' => $app->id, 'capacity' => $capacity]);
    }

    public function test_deux_selections_simultanees_ne_depassent_jamais_la_capacite(): void
    {
        $dev = User::factory()->create();
        $campaign = $this->campaign($dev, 1);
        $candidates = CampaignCandidate::factory()->count(6)->sequence(fn ($s) => ['queue_position' => $s->index + 1])
            ->create(['campaign_id' => $campaign->id]);

        $results = $this->inParallel($candidates->map(fn ($c) => function () use ($c, $dev) {
            try {
                app(DecideCandidacy::class)->select(CampaignCandidate::findOrFail($c->id), User::findOrFail($dev->id));

                return 'selected';
            } catch (CapacityReached) {
                return 'capacity_reached';
            }
        })->all());

        sort($results);
        $this->assertSame(['capacity_reached', 'capacity_reached', 'capacity_reached', 'capacity_reached', 'capacity_reached', 'selected'], $results);
        $campaign->refresh();
        $this->assertSame(1, $campaign->candidates()->active()->count());
        $this->assertSame(1, $campaign->selected_count);
        $this->assertSame('recruitment_full', $campaign->status);
    }

    public function test_des_candidatures_simultanees_recoivent_des_positions_distinctes(): void
    {
        $campaign = $this->campaign(User::factory()->create(), 10);
        $members = User::factory()->count(6)->create();

        $results = $this->inParallel($members->map(fn ($m) => function () use ($m, $campaign) {
            return app(ApplyToCampaign::class)(Campaign::findOrFail($campaign->id), User::findOrFail($m->id), 'race@example.com', null)->status;
        })->all());

        $this->assertSame(array_fill(0, 6, 'pending'), $results);
        $positions = $campaign->candidates()->orderBy('queue_position')->pluck('queue_position')->all();
        $this->assertSame([1, 2, 3, 4, 5, 6], $positions);
        $this->assertSame(6, $campaign->fresh()->applications_count);
    }

    public function test_une_double_candidature_simultanee_ne_cree_qu_une_ligne(): void
    {
        $campaign = $this->campaign(User::factory()->create(), 10);
        $member = User::factory()->create();

        $results = $this->inParallel(array_fill(0, 4, function () use ($member, $campaign) {
            try {
                app(ApplyToCampaign::class)(Campaign::findOrFail($campaign->id), User::findOrFail($member->id), 'race@example.com', null);

                return 'created';
            } catch (ValidationException) {
                return 'refused';
            }
        }));

        sort($results);
        $this->assertSame(['created', 'refused', 'refused', 'refused'], $results);
        $this->assertSame(1, $campaign->candidates()->count());
    }
}
