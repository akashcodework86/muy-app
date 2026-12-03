<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\EventSeminarEntry;
use App\Models\FiscalYear;
use App\Models\Hub;
use App\Models\User;
use App\Services\Deliverables\ProgramDeliverablesFilter;
use App\Services\Deliverables\ProgramDeliverablesScope;
use App\Services\ProgramDeliverablesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventSeminarEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_state_staff_entry_is_saved_counted_and_visible_to_other_staff(): void
    {
        Storage::fake('local');

        $stateStaff = User::factory()->create([
            'role' => 'state_staff',
            'name' => 'Event Recorder',
            'is_active' => true,
        ]);

        $this->actingAs($stateStaff)
            ->post(route('spoc.event-seminars.store'), [
                'event_name' => 'Women Entrepreneurs Workshop',
                'event_date' => '2026-12-01',
                'venue' => 'Dehradun',
                'brief' => 'Market access and business planning sessions.',
                'photos' => [UploadedFile::fake()->create('workshop.jpg', 50, 'image/jpeg')],
            ])
            ->assertRedirect(route('event-seminars.index'));

        $entry = EventSeminarEntry::query()->firstOrFail();
        $this->assertSame('Women Entrepreneurs Workshop', $entry->event_name);
        Storage::disk('local')->assertExists($entry->photos_json[0]);

        $fy = FiscalYear::query()->firstOrCreate(['code' => '2026-27'], [
            'name' => 'FY 2026-27',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_active' => true,
        ]);

        $hub = Hub::query()->create(['slug' => 'events-hub', 'name' => 'Events Hub', 'sort_order' => 1]);
        $district = District::query()->create([
            'hub_id' => $hub->id,
            'slug' => 'events-district',
            'name' => 'Events District',
            'sort_order' => 1,
        ]);
        $districtStaff = User::factory()->create([
            'role' => 'district_staff',
            'district_id' => $district->id,
            'hub_id' => $hub->id,
            'is_active' => true,
        ]);

        $this->actingAs($districtStaff)
            ->get(route('event-seminars.index'))
            ->assertOk()
            ->assertSee('Women Entrepreneurs Workshop')
            ->assertSee('Event Recorder');

        $this->get(route('event-seminars.photo', [$entry, 0]))->assertOk();

        $report = app(ProgramDeliverablesReportService::class)->build(
            new ProgramDeliverablesFilter($fy->id, $district->id, null, null, null, null),
            ProgramDeliverablesScope::forUser($districtStaff),
        );
        $eventRow = collect($report['rows'])->firstWhere('serial', '10.6');

        $this->assertNotNull($eventRow);
        $this->assertSame(1, $eventRow['achievement']);
    }
}
