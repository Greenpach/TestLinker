<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Models\TestInvitation;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Notifications\DeveloperUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Lot 9, décision Q5 : un rappel au développeur, une seule fois, et jamais de libération automatique. */
class InactivityReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_rappel_unique_pour_un_testeur_qui_n_a_pas_commence(): void
    {
        Notification::fake();
        $dev = User::factory()->create();
        $app = Application::factory()->create(['owner_id' => $dev->id]);
        $campaign = Campaign::factory()->status('in_progress')->create(['application_id' => $app->id, 'inactivity_reminder_days' => 3]);

        $make = function (int $daysAgo, string $participation) use ($campaign, $dev) {
            $candidate = CampaignCandidate::factory()->status('link_sent')->create(['campaign_id' => $campaign->id]);
            $invitation = new TestInvitation(['test_url' => 'https://example.com/t']);
            $invitation->forceFill(['campaign_candidate_id' => $candidate->id, 'sent_by' => $dev->id, 'sent_at' => now()->subDays($daysAgo)])->save();
            TestParticipation::query()->forceCreate(['campaign_candidate_id' => $candidate->id, 'status' => $participation]);

            return $candidate;
        };
        $late = $make(4, 'not_started');
        $make(2, 'not_started');   // délai pas encore atteint
        $make(10, 'started');      // a commencé

        $this->artisan('testing:remind-inactive')->assertSuccessful();
        Notification::assertSentToTimes($dev, DeveloperUpdate::class, 1);
        Notification::assertSentTo($dev, DeveloperUpdate::class, fn ($n) => $n->event === 'inactive' && $n->candidate->is($late));

        // Pas de second rappel, et la place n'est pas libérée.
        $this->artisan('testing:remind-inactive')->assertSuccessful();
        Notification::assertSentToTimes($dev, DeveloperUpdate::class, 1);
        $this->assertSame('link_sent', $late->fresh()->status);
    }
}
