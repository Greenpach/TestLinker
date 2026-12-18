<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Models\TestReport;
use App\Support\Attachments\Attachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Lot 9 : pièces jointes privées des rapports, preuves de paiement et litiges (§7.4, §10.3, §12.3). */
class AttachmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;

    private CampaignCandidate $candidate;

    private TestParticipation $participation;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->dev = User::factory()->create();
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);
        $campaign = Campaign::factory()->status('in_progress')->create(['application_id' => $app->id]);
        $this->candidate = CampaignCandidate::factory()->status('link_sent')->create(['campaign_id' => $campaign->id]);
        $this->participation = TestParticipation::query()->forceCreate(['campaign_candidate_id' => $this->candidate->id, 'status' => 'feedback_submitted', 'started_at' => now()]);
    }

    private function report(): TestReport
    {
        $report = new TestReport(['type' => 'bug', 'description' => 'Plantage']);
        $report->forceFill(['participation_id' => $this->participation->id])->save();

        return $report;
    }

    private function png(): UploadedFile
    {
        $image = imagecreatetruecolor(80, 40);
        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();

        return UploadedFile::fake()->createWithContent('capture écran.png', $bytes);
    }

    public function test_le_testeur_joint_une_capture_visible_seulement_des_parties(): void
    {
        $report = $this->report();
        $tester = $this->candidate->user;

        $id = $this->actingAs($tester, 'web')
            ->post("/api/v1/me/candidacies/{$this->candidate->id}/reports/{$report->id}/attachments", ['file' => $this->png()])
            ->assertCreated()
            ->assertJsonPath('data.mime', 'image/webp')
            ->assertJsonPath('data.name', 'capture écran.webp')
            ->json('data.id');

        // Réencodée en WebP sur le disque privé.
        $path = Attachment::find($id)->path;
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith('RIFF', Storage::disk('local')->get($path));

        $this->getJson("/api/v1/attachments/$id")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->asVisitor()->actingAs($this->dev, 'web')->getJson("/api/v1/attachments/$id")->assertOk();
        $this->getJson("/api/v1/campaigns/{$this->candidate->campaign_id}/candidates/{$this->candidate->id}/reports")
            ->assertJsonPath('data.0.attachments.0.id', $id);

        // Un autre membre ne peut ni télécharger ni joindre.
        $intrus = User::factory()->create();
        $this->asVisitor()->actingAs($intrus, 'web')->getJson("/api/v1/attachments/$id")->assertNotFound();
        $this->post("/api/v1/me/candidacies/{$this->candidate->id}/reports/{$report->id}/attachments", ['file' => $this->png()], ['Accept' => 'application/json'])->assertNotFound();
    }

    public function test_fichiers_refuses_et_limite_par_element(): void
    {
        $report = $this->report();
        $this->actingAs($this->candidate->user, 'web');
        $url = "/api/v1/me/candidacies/{$this->candidate->id}/reports/{$report->id}/attachments";

        // Un faux PNG (script renommé) est refusé.
        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('photo.png', '<?php echo 1;')], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>')], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('journal.txt', "ligne 1\nligne 2")])->assertCreated()->assertJsonPath('data.mime', 'text/plain');
        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n%%EOF")])->assertCreated()->assertJsonPath('data.mime', 'application/pdf');
        $this->post($url, ['file' => $this->png()])->assertCreated();
        $this->post($url, ['file' => $this->png()], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_preuve_de_paiement_apres_declaration(): void
    {
        $reward = RewardRecord::query()->forceCreate(['participation_id' => $this->participation->id, 'amount' => 5, 'currency' => 'EUR', 'status' => 'due']);
        $url = "/api/v1/campaigns/{$this->candidate->campaign_id}/candidates/{$this->candidate->id}/reward/proof";
        $this->actingAs($this->dev, 'web');

        $this->post($url, ['file' => $this->png()], ['Accept' => 'application/json'])->assertUnprocessable();
        $reward->forceFill(['status' => 'paid_declared'])->save();
        $id = $this->post($url, ['file' => $this->png()])->assertCreated()->json('data.id');

        $this->asVisitor()->actingAs($this->candidate->user, 'web')->getJson("/api/v1/attachments/$id")->assertOk();
    }

    public function test_justificatif_de_litige_par_une_partie_tant_qu_il_est_ouvert(): void
    {
        $dispute = Dispute::query()->forceCreate([
            'disputable_type' => 'test_participation', 'disputable_id' => $this->participation->id,
            'opened_by' => $this->dev->id, 'respondent_id' => $this->candidate->user_id, 'reason' => 'Aucun rapport', 'status' => 'open',
        ]);

        $id = $this->actingAs($this->candidate->user, 'web')
            ->post("/api/v1/disputes/{$dispute->id}/attachments", ['file' => $this->png()])->assertCreated()->json('data.id');
        $this->asVisitor()->actingAs(User::factory()->create(), 'web')
            ->post("/api/v1/disputes/{$dispute->id}/attachments", ['file' => $this->png()], ['Accept' => 'application/json'])->assertNotFound();

        $dispute->forceFill(['status' => 'resolved'])->save();
        $this->asVisitor()->actingAs($this->dev, 'web')
            ->post("/api/v1/disputes/{$dispute->id}/attachments", ['file' => $this->png()], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->getJson("/api/v1/attachments/$id")->assertOk();
    }
}
