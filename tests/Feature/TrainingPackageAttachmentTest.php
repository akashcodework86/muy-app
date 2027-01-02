<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Hub;
use App\Models\TrainingPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrainingPackageAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        Storage::fake();
        $hub = Hub::create(['slug' => 'training-media-hub', 'name' => 'Test Hub', 'sort_order' => 1]);
        $district = District::create(['slug' => 'training-media-district', 'name' => 'Test District', 'hub_id' => $hub->id, 'sort_order' => 1]);
        $other = District::create(['slug' => 'training-media-other', 'name' => 'Other District', 'hub_id' => $hub->id, 'sort_order' => 2]);
        $staff = User::factory()->create(['role' => 'district_staff', 'district_id' => $district->id, 'is_active' => true]);
        $otherStaff = User::factory()->create(['role' => 'district_staff', 'district_id' => $other->id, 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'state_admin', 'is_active' => true]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD1kAAAAASUVORK5CYII=');
        Storage::put('training-package-attendance-media/sample.png', $png);
        Storage::put('training-package-attendance-media/second.pdf', 'second attachment test');
        Storage::put('training-package-attendance-media/unsafe.png', '<html><script>alert(1)</script></html>');
        $record = TrainingPackage::create([
            'submitted_by_user_id' => $staff->id, 'submitted_by_name' => $staff->name,
            'event_date' => now()->toDateString(), 'district_id' => $district->id, 'district_name' => $district->name,
            'training_package' => 't1', 'training_packages' => ['t1'], 'selected_incubatee_ids' => [],
            'selected_incubatees_snapshot' => [], 'attendance_file_path' => null, 'attendance_file_name' => null,
            'attendance_media_json' => [
                ['path' => 'training-package-attendance-media/sample.png', 'original_name' => 'photo.png', 'mime' => 'image/png'],
                ['path' => 'training-package-attendance-media/second.pdf', 'original_name' => 'report.pdf', 'mime' => 'application/pdf'],
                ['path' => 'training-package-attendance-media/unsafe.png', 'original_name' => 'unsafe.png', 'mime' => 'image/png'],
                ['path' => 'training-package-attendance-media/missing.png', 'original_name' => 'missing.png', 'mime' => 'image/png'],
            ],
        ]);
        return [$record, $staff, $otherStaff, $admin, $png];
    }

    public function test_authorized_users_receive_indexed_media_without_public_exposure(): void
    {
        [$row, $staff, $otherStaff, $admin, $png] = $this->fixture();
        $url = route('staff.training-packages.attachment', ['trainingPackage' => $row, 'index' => 0, 'inline' => 1]);
        $this->get($url)->assertRedirect();
        $this->actingAs($otherStaff)->get($url)->assertForbidden();
        $response = $this->actingAs($staff)->get($url)->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame($png, $response->streamedContent());

        $download = $this->actingAs($admin)->get(route('admin.training-packages.attachment', ['trainingPackage' => $row, 'index' => 1]))
            ->assertOk()->assertDownload('report.pdf');
        $this->assertSame('second attachment test', $download->streamedContent());

        $this->actingAs($admin)->get(route('admin.training-packages.attachment', ['trainingPackage' => $row, 'index' => 2, 'inline' => 1]))
            ->assertOk()->assertDownload('unsafe.png')->assertHeader('Content-Type', 'application/octet-stream');
        foreach ([3, 99, -1, 'invalid'] as $index) {
            $this->get(route('admin.training-packages.attachment', ['trainingPackage' => $row, 'index' => $index]))->assertNotFound();
        }
        $this->get(route('admin.training-packages.attachment', $row))->assertOk()->assertDownload('photo.png');
    }

    public function test_show_and_edit_use_authorized_links_for_each_attachment(): void
    {
        [$row, $staff, $otherStaff, $admin] = $this->fixture();
        $preview = fn (string $prefix) => route($prefix.'.training-packages.attachment', ['trainingPackage' => $row, 'index' => 0, 'inline' => 1]);
        $download = fn (string $prefix) => route($prefix.'.training-packages.attachment', ['trainingPackage' => $row, 'index' => 1]);
        $this->actingAs($admin)->get(route('admin.training-packages.show', $row))
            ->assertOk()->assertSee($preview('admin'))->assertSee($download('admin'))
            ->assertDontSee('/storage/training-package-attendance-media/');
        $this->actingAs($staff)->get(route('staff.training-packages.edit', $row))
            ->assertOk()->assertSee($preview('staff'))->assertSee($download('staff'))
            ->assertDontSee('/storage/training-package-attendance-media/');
    }
}
