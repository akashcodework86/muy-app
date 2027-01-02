<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingCommunicationTest extends TestCase
{
    use RefreshDatabase;

    private function sanjna(): User
    {
        return User::factory()->create([
            'role' => 'state_staff',
            'name' => 'Sanjna Mishra',
            'is_active' => true,
        ]);
    }

    public function test_non_allowlisted_user_cannot_create_case_study_entry(): void
    {
        $user = User::factory()->create(['role' => 'state_staff', 'name' => 'Other Staff', 'is_active' => true]);

        $this->actingAs($user)
            ->get(route('spoc.case-study-entries.create'))
            ->assertForbidden();
    }

    public function test_sanjna_can_view_case_study_dashboard(): void
    {
        $sanjna = $this->sanjna();

        $this->actingAs($sanjna)
            ->get(route('spoc.case-study-entries.dashboard'))
            ->assertOk();
    }

    public function test_state_admin_can_view_newsletter_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'state_admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.muy-newsletters.dashboard'))
            ->assertOk();
    }

    public function test_sanjna_can_create_newsletter_with_document(): void
    {
        Storage::fake('local');
        $sanjna = $this->sanjna();

        $response = $this->actingAs($sanjna)->post(route('spoc.muy-newsletters.store'), [
            'issue_date' => '2026-06-01',
            'issue_edition' => 'Issue 1',
            'title' => 'MUY Highlights',
            'distribution_mode' => 'email',
            'document' => UploadedFile::fake()->create('newsletter.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('spoc.muy-newsletters.dashboard'));

        $this->assertDatabaseHas('muy_newsletter_entries', [
            'title' => 'MUY Highlights',
            'submitted_by_user_id' => $sanjna->id,
        ]);
    }

    public function test_sanjna_can_create_media_campaign_with_photos(): void
    {
        Storage::fake('local');
        $sanjna = $this->sanjna();

        $response = $this->actingAs($sanjna)->post(route('spoc.media-campaigns.store'), [
            'campaign_date' => now()->toDateString(),
            'media_type' => 'iec_material',
            'campaign_title' => 'MUY poster drive',
            'venue' => 'Dehradun',
            'multimedia' => [
                UploadedFile::fake()->image('proof.jpg'),
            ],
        ]);

        $response->assertRedirect(route('spoc.media-campaigns.dashboard'));

        $this->assertDatabaseHas('media_campaign_entries', [
            'campaign_title' => 'MUY poster drive',
            'venue' => 'Dehradun',
            'media_type' => 'iec_material',
            'submitted_by_user_id' => $sanjna->id,
        ]);

        $this->assertDatabaseCount('media_campaign_attachments', 1);
    }

    public function test_aadil_can_open_branding_communication_forms(): void
    {
        $aadil = User::factory()->create([
            'role' => 'state_staff',
            'name' => 'Aadil Ishrat',
            'is_active' => true,
        ]);

        $this->actingAs($aadil)
            ->get(route('spoc.media-campaigns.create'))
            ->assertOk()
            ->assertSee('Activity name')
            ->assertSee('IEC Material')
            ->assertSee('IEC Promotion');

        $this->actingAs($aadil)
            ->get(route('spoc.case-study-entries.create'))
            ->assertOk();

        $this->actingAs($aadil)
            ->get(route('spoc.muy-newsletters.create'))
            ->assertOk();

        $this->actingAs($aadil)
            ->get(route('spoc.buyer-seller-meets.create'))
            ->assertOk();
    }
}
