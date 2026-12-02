<?php

namespace Tests\Feature;

use App\Enums\CampaignContactStatus;
use App\Enums\CampaignStatus;
use App\Jobs\DispatchCampaignContacts;
use App\Jobs\DialCampaignContact;
use App\Models\Agent;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Organization;
use App\Models\User;
use App\Services\CampaignContactParser;
use App\Services\CampaignDialOutcome;
use App\Services\CampaignService;
use App\Services\FakeCampaignDialer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Mockery;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CampaignModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_parser_validates_e164_and_removes_duplicate_numbers(): void
    {
        $file = $this->contactFile(
            "phone,name,context,segment\n+14155550123,Ada,Renewal,west\n+14155550123,Duplicate,Ignored,east\n+442071838750,Grace,Follow up,uk\n",
        );

        $result = app(CampaignContactParser::class)->parse($file);

        $this->assertSame(2, count($result['contacts']));
        $this->assertSame(1, $result['duplicates_removed']);
        $this->assertSame('Ada', $result['contacts'][0]['name']);
        $this->assertSame(['segment' => 'west'], $result['contacts'][0]['custom_data']);

        try {
            app(CampaignContactParser::class)->parse($this->contactFile("phone\n2025550100\n"));
            $this->fail('The parser accepted a phone number that is not in E.164 format.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('contacts_file', $exception->errors());
        }
    }

    public function test_contact_limit_applies_to_unique_contacts_not_raw_rows(): void
    {
        config(['campaigns.max_contacts' => 2]);
        $parser = app(CampaignContactParser::class);

        $accepted = $parser->parse($this->contactFile(
            "phone,name\n+14155550123,A\n+14155550123,Duplicate\n+442071838750,B\n",
        ));
        $this->assertCount(2, $accepted['contacts']);
        $this->assertSame(1, $accepted['duplicates_removed']);

        try {
            $parser->parse($this->contactFile(
                "phone,name\n+14155550123,A\n+442071838750,B\n+81312345678,C\n",
            ));
            $this->fail('The parser accepted more than the configured unique-contact limit.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('contacts_file', $exception->errors());
        }
    }

    public function test_contact_parser_reads_xlsx_uploads(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'campaign-contacts-');

        if ($temporaryFile === false) {
            $this->fail('Unable to allocate a temporary XLSX file.');
        }

        $path = $temporaryFile.'.xlsx';
        unlink($temporaryFile);

        try {
            $workbook = new Spreadsheet;
            $sheet = $workbook->getActiveSheet();
            $sheet->fromArray([['phone', 'name']], null, 'A1');
            $sheet->setCellValueExplicit('A2', '+14155550123', DataType::TYPE_STRING);
            $sheet->setCellValue('B2', 'Ada');
            (new Xlsx($workbook))->save($path);
            $workbook->disconnectWorksheets();

            $file = new UploadedFile(
                $path,
                'contacts.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );
            $result = app(CampaignContactParser::class)->parse($file);

            $this->assertSame('+14155550123', $result['contacts'][0]['phone']);
            $this->assertSame('Ada', $result['contacts'][0]['name']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_client_can_create_campaign_and_only_queues_contacts_for_its_organization(): void
    {
        Queue::fake();
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()
            ->for($organization)
            ->active()
            ->outbound()
            ->create();

        $response = $this->actingAs($client)->post('/api/v1/campaigns', [
            'name' => 'Spring Follow Up',
            'agent_id' => $agent->id,
            'outbound_number' => '+14155550111',
            'contacts_file' => $this->contactFile("phone,name\n+14155550123,Ada\n+442071838750,Grace\n"),
        ]);

        $response->assertCreated()
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.name', 'Spring Follow Up')
            ->assertJsonPath('data.contacts_count', 2);

        $campaign = Campaign::query()->firstOrFail();
        $this->assertSame($organization->id, $campaign->organization_id);
        $this->assertSame($client->id, $campaign->created_by);
        $this->assertSame(CampaignStatus::Queued, $campaign->status);
        $this->assertDatabaseHas('campaign_contacts', [
            'campaign_id' => $campaign->id,
            'phone' => '+14155550123',
            'custom_data' => '[]',
        ]);
        Queue::assertPushed(DispatchCampaignContacts::class, fn (DispatchCampaignContacts $job): bool => $job->campaignId === $campaign->id);
    }

    public function test_contact_preview_reports_existing_active_campaign_conflicts(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Running);
        $this->contactFor($campaign, $organization, '+14155550123');

        $this->actingAs($client)
            ->post('/api/v1/campaigns/contacts/preview', [
                'contacts_file' => $this->contactFile("phone,name\n+14155550123,Ada\n+442071838750,Grace\n"),
            ])
            ->assertOk()
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.duplicates_removed', 0)
            ->assertJsonPath('data.conflicting_phones.0', '+14155550123');
    }

    public function test_client_without_an_organization_can_load_an_empty_campaign_list(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->getJson('/api/v1/campaigns')
            ->assertOk()
            ->assertJsonPath('error', false)
            ->assertJsonPath('data.data', []);

        $this->get('/app/campaigns')->assertOk();
    }

    public function test_campaign_creation_rejects_an_agent_or_contact_number_in_another_active_campaign(): void
    {
        Queue::fake();
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Running);
        $this->contactFor($campaign, $organization, '+14155550123');

        $agentConflict = $this->actingAs($client)->post('/api/v1/campaigns', [
            'name' => 'Second campaign',
            'agent_id' => $agent->id,
            'outbound_number' => '+14155550111',
            'contacts_file' => $this->contactFile("phone\n+442071838750\n"),
        ]);
        $agentConflict->assertUnprocessable()
            ->assertJsonPath('error', true)
            ->assertJsonPath('data.agent_id.0', 'This agent already has an active campaign.');

        $otherAgent = Agent::factory()->for($organization)->active()->outbound()->create();
        $numberConflict = $this->actingAs($client)->post('/api/v1/campaigns', [
            'name' => 'Number conflict',
            'agent_id' => $otherAgent->id,
            'outbound_number' => '+14155550112',
            'contacts_file' => $this->contactFile("phone\n+14155550123\n"),
        ]);
        $numberConflict->assertUnprocessable()
            ->assertJsonPath('error', true)
            ->assertJsonPath('data.contacts_file.0', 'These numbers are already in an active campaign: +14155550123');
    }

    public function test_campaign_policy_prevents_a_client_from_viewing_another_organizations_campaign(): void
    {
        $owner = User::factory()->client()->create();
        $otherClient = User::factory()->client()->create();
        $organization = $this->organizationFor($owner);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($owner, $organization, $agent, CampaignStatus::Running);

        $this->actingAs($otherClient)
            ->getJson("/api/v1/campaigns/{$campaign->id}")
            ->assertForbidden()
            ->assertJsonPath('error', true);
    }

    public function test_pausing_and_stopping_preserves_an_in_flight_contact_and_cancels_pending_contacts(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Running);
        $inFlight = $this->contactFor($campaign, $organization, '+14155550123', CampaignContactStatus::InProgress);
        $pending = $this->contactFor($campaign, $organization, '+442071838750', CampaignContactStatus::Pending);
        $this->actingAs($client);
        $service = app(CampaignService::class);

        $service->pause($campaign);
        $this->assertSame(CampaignStatus::Paused, $campaign->fresh()->status);
        $this->assertSame(CampaignContactStatus::InProgress, $inFlight->fresh()->status);

        $service->stop($campaign->fresh());
        $this->assertSame(CampaignStatus::Stopped, $campaign->fresh()->status);
        $this->assertSame(CampaignContactStatus::InProgress, $inFlight->fresh()->status);
        $this->assertSame(CampaignContactStatus::Cancelled, $pending->fresh()->status);
    }

    public function test_resuming_a_campaign_paused_before_dispatch_starts_it_and_queues_contacts(): void
    {
        Queue::fake();
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Queued);
        $this->contactFor($campaign, $organization, '+14155550123');
        $this->actingAs($client);

        $service = app(CampaignService::class);
        $service->pause($campaign);
        $resumed = $service->resume($campaign->fresh());

        $this->assertSame(CampaignStatus::Running, $resumed->status);
        $this->assertNotNull($resumed->started_at);
        Queue::assertPushed(DispatchCampaignContacts::class, fn (DispatchCampaignContacts $job): bool => $job->campaignId === $campaign->id);
    }

    public function test_dial_job_records_a_deterministic_outcome_and_completes_the_campaign(): void
    {
        config(['campaigns.answer_visibility_delay_milliseconds' => 0]);
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Running);
        $contact = $this->contactFor($campaign, $organization, '+14155550123');
        $dialer = Mockery::mock(FakeCampaignDialer::class);
        $dialer->shouldReceive('dial')
            ->once()
            ->andReturn(new CampaignDialOutcome(CampaignContactStatus::Ended, 42));
        $this->app->instance(FakeCampaignDialer::class, $dialer);

        (new DialCampaignContact($contact->id))->handle($dialer);

        $this->assertSame(CampaignContactStatus::Ended, $contact->fresh()->status);
        $this->assertSame(1, $contact->fresh()->attempts);
        $this->assertSame(42, $contact->fresh()->duration_seconds);
        $this->assertSame(CampaignStatus::Completed, $campaign->fresh()->status);
    }

    public function test_redelivered_dial_job_finishes_a_contact_left_in_progress(): void
    {
        config(['campaigns.answer_visibility_delay_milliseconds' => 0]);
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Running);
        $contact = $this->contactFor($campaign, $organization, '+14155550123');
        $job = new DialCampaignContact($contact->id);
        $contact->update([
            'status' => CampaignContactStatus::InProgress,
            'attempts' => 1,
            'dial_token' => $job->attemptToken,
            'duration_seconds' => 42,
        ]);
        $dialer = Mockery::mock(FakeCampaignDialer::class);
        $dialer->shouldNotReceive('dial');

        $job->handle($dialer);

        $this->assertSame(CampaignContactStatus::Ended, $contact->fresh()->status);
        $this->assertNull($contact->fresh()->dial_token);
        $this->assertSame(CampaignStatus::Completed, $campaign->fresh()->status);
    }

    public function test_report_stream_neutralizes_formula_cells(): void
    {
        $client = User::factory()->client()->create();
        $organization = $this->organizationFor($client);
        $agent = Agent::factory()->for($organization)->active()->outbound()->create();
        $campaign = $this->campaignFor($client, $organization, $agent, CampaignStatus::Completed);
        $this->contactFor($campaign, $organization, '+14155550123', CampaignContactStatus::Ended, [
            'name' => '=HYPERLINK("https://example.test")',
            'context' => '@SUM(A1:A2)',
        ]);
        $this->actingAs($client);

        $response = app(CampaignService::class)->exportReport($campaign);
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString("'+14155550123", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@SUM(A1:A2)", $csv);
    }

    private function organizationFor(User $user): Organization
    {
        return Organization::factory()->active()->create(['owner_user_id' => $user->id]);
    }

    private function campaignFor(
        User $user,
        Organization $organization,
        Agent $agent,
        CampaignStatus $status,
    ): Campaign {
        return Campaign::query()->create([
            'organization_id' => $organization->id,
            'agent_id' => $agent->id,
            'created_by' => $user->id,
            'name' => 'Test campaign',
            'outbound_number' => '+14155550111',
            'status' => $status,
        ]);
    }

    private function contactFor(
        Campaign $campaign,
        Organization $organization,
        string $phone,
        CampaignContactStatus $status = CampaignContactStatus::Pending,
        array $overrides = [],
    ): CampaignContact {
        return CampaignContact::query()->create([
            'organization_id' => $organization->id,
            'campaign_id' => $campaign->id,
            'phone' => $phone,
            'status' => $status,
            ...$overrides,
        ]);
    }

    private function contactFile(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('contacts.csv', $contents);
    }
}
