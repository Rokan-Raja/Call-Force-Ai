<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CampaignContactParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CampaignTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_phones_preserve_the_plus_and_parse_as_e164(): void
    {
        $user = User::factory()->client()->create(['onboarding_completed_at' => now()]);

        $response = $this->actingAs($user, 'web')->get('/api/v1/campaigns/template');
        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'campaign-template-');
        file_put_contents($path, $response->streamedContent());

        $import = app(CampaignContactParser::class)->parse(
            new UploadedFile($path, 'campaign-contacts-template.xlsx', null, null, true),
        );

        $this->assertCount(2, $import['contacts']);
        $this->assertSame('+14155550123', $import['contacts'][0]['phone']);
        $this->assertSame('+14155550124', $import['contacts'][1]['phone']);

        @unlink($path);
    }
}
