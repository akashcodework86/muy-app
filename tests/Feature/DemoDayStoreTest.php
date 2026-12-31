<?php

namespace Tests\Feature;

use App\Models\DemoDay;
use App\Models\District;
use App\Models\Hub;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDayStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_keeps_every_selected_cfa_incubatee(): void
    {
        Storage::fake();

        [$district, $firstId, $secondId] = $this->createTwoCfaIncubatees();
        $anjali = $this->anjali();

        $this->actingAs($anjali)
            ->post(route('spoc.demo-days.store'), [
                'event_date' => now()->toDateString(),
                'event_name' => 'Four incubatee demo day',
                'event_type' => 'workshop',
                'participating_incubatees' => [
                    [
                        'key' => 'cfa:'.$firstId,
                        'cfa_submission_id' => $firstId,
                        'legacy_application_id' => 0,
                        'legacy_phase1_application_id' => 0,
                        'name' => 'First Incubatee',
                        'application_no' => '40803991',
                    ],
                    [
                        'key' => 'cfa:'.$secondId,
                        'cfa_submission_id' => $secondId,
                        'legacy_application_id' => 0,
                        'legacy_phase1_application_id' => 0,
                        'name' => 'Second Incubatee',
                        'application_no' => '40803992',
                    ],
                ],
                'event_photos' => [UploadedFile::fake()->image('proof.jpg')],
            ])
            ->assertRedirect(route('spoc.demo-days.dashboard'))
            ->assertSessionHas('status');

        $row = DemoDay::query()->first();
        $this->assertNotNull($row);
        $this->assertSame($district->id, (int) $row->district_id);
        $this->assertCount(2, $row->participatingIncubatees());
        $this->assertSame(2, $row->participantCounts()['total']);
        $this->assertSame('First Incubatee; Second Incubatee', $row->incubateeNamesSummary());
    }

    public function test_store_keeps_phase1_incubatee_selected_with_cfa_incubatees(): void
    {
        if (! $this->phase1DatabaseAvailable()) {
            $this->markTestSkipped('Phase 1 database is not available.');
        }

        Storage::fake();

        $hub = Hub::query()->create(['slug' => 'ddy-p1-hub', 'name' => 'Hub', 'sort_order' => 1]);
        District::query()->create([
            'hub_id' => $hub->id,
            'slug' => 'ddy-p1-pauri',
            'name' => 'Pauri Garhwal',
            'sort_order' => 1,
        ]);
        [, $cfaId] = $this->createCfaIncubatee('CFA Partner', '40803993');
        $anjali = $this->anjali();

        $phase1 = collect($this->actingAs($anjali)
            ->getJson(route('spoc.demo-days.incubatees.search', ['q' => '9911140226']))
            ->assertOk()
            ->json('results'))
            ->first(fn (array $row): bool => ($row['source'] ?? '') === 'Phase 1');

        $this->assertNotNull($phase1, 'Phase 1 applicant should be searchable on demo days.');
        $phase1Id = (int) $phase1['legacy_phase1_application_id'];
        $this->assertGreaterThan(0, $phase1Id);

        $this->actingAs($anjali)
            ->post(route('spoc.demo-days.store'), [
                'event_date' => now()->toDateString(),
                'event_name' => 'Mixed phase demo day',
                'event_type' => 'workshop',
                'participating_incubatees' => [
                    [
                        'key' => 'cfa:'.$cfaId,
                        'cfa_submission_id' => $cfaId,
                        'legacy_application_id' => 0,
                        'name' => 'CFA Partner',
                    ],
                    [
                        'key' => 'phase1:'.$phase1Id,
                        'cfa_submission_id' => 0,
                        'legacy_application_id' => 0,
                        'name' => (string) ($phase1['name'] ?? 'Phase 1 Incubatee'),
                        'application_no' => (string) ($phase1['application_no'] ?? ''),
                    ],
                ],
                'event_photos' => [UploadedFile::fake()->image('proof.jpg')],
            ])
            ->assertRedirect(route('spoc.demo-days.dashboard'))
            ->assertSessionHas('status');

        $row = DemoDay::query()->first();
        $this->assertNotNull($row);
        $this->assertCount(2, $row->participatingIncubatees());
        $this->assertSame(2, $row->participantCounts()['total']);
        $this->assertSame($phase1Id, (int) ($row->participatingIncubatees()[1]['legacy_phase1_application_id'] ?? 0));
        $this->assertStringContainsString((string) $phase1['name'], $row->incubateeNamesSummary());
    }

    public function test_store_rejects_when_a_selected_incubatee_cannot_be_identified(): void
    {
        Storage::fake();

        [, $cfaId] = $this->createCfaIncubatee('CFA Partner', '40803994');
        $anjali = $this->anjali();

        $this->actingAs($anjali)
            ->from(route('spoc.demo-days.create'))
            ->post(route('spoc.demo-days.store'), [
                'event_date' => now()->toDateString(),
                'event_name' => 'Incomplete incubatee demo day',
                'event_type' => 'workshop',
                'participating_incubatees' => [
                    [
                        'key' => 'cfa:'.$cfaId,
                        'cfa_submission_id' => $cfaId,
                        'legacy_application_id' => 0,
                        'legacy_phase1_application_id' => 0,
                        'name' => 'CFA Partner',
                    ],
                    [
                        'key' => '',
                        'cfa_submission_id' => 0,
                        'legacy_application_id' => 0,
                        'legacy_phase1_application_id' => 0,
                        'name' => 'Missing Id Incubatee',
                    ],
                ],
                'event_photos' => [UploadedFile::fake()->image('proof.jpg')],
            ])
            ->assertRedirect(route('spoc.demo-days.create'))
            ->assertSessionHasErrors('participating_incubatees');

        $this->assertSame(0, DemoDay::query()->count());
    }

    public function test_dashboard_shows_edit_and_delete_on_each_entry(): void
    {
        $anjali = $this->anjali();
        $row = DemoDay::query()->create([
            'event_date' => now()->toDateString(),
            'event_name' => 'Dashboard action demo day',
            'event_type' => 'workshop',
            'male_participants' => 1,
            'female_participants' => 0,
            'incubatee_name' => 'Test Incubatee',
            'entered_by_user_id' => $anjali->id,
            'entered_by_name' => $anjali->name,
        ]);

        $this->actingAs($anjali)
            ->get(route('spoc.demo-days.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard action demo day', false)
            ->assertSee(route('spoc.demo-days.edit', $row), false)
            ->assertSee(route('spoc.demo-days.destroy', $row), false)
            ->assertSee('Edit', false)
            ->assertSee('Delete', false);
    }

    private function anjali(): User
    {
        return User::factory()->create([
            'role' => 'state_staff',
            'name' => 'Anjali Sood',
            'email' => 'anjali.sood@pwc.com',
            'is_active' => true,
        ]);
    }

    /**
     * @return array{0: District, 1: int, 2: int}
     */
    private function createTwoCfaIncubatees(): array
    {
        [$district, $firstId] = $this->createCfaIncubatee('First Incubatee', '40803991');
        $secondId = (int) DB::table('cfa_submissions')->insertGetId([
            'district_id' => $district->id,
            'application_no' => '40803992',
            'applicant_name' => 'Second Incubatee',
            'phone' => '9000000092',
            'payload' => json_encode(['form_stage' => 'seed', 'gender' => 'Female']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$district, $firstId, $secondId];
    }

    /**
     * @return array{0: District, 1: int}
     */
    private function createCfaIncubatee(string $name, string $applicationNo): array
    {
        $hub = Hub::query()->first() ?? Hub::query()->create(['slug' => 'ddy-hub', 'name' => 'Hub', 'sort_order' => 1]);
        $district = District::query()->first() ?? District::query()->create([
            'hub_id' => $hub->id,
            'slug' => 'ddy-dist',
            'name' => 'DDY District',
            'sort_order' => 1,
        ]);

        $cfaId = (int) DB::table('cfa_submissions')->insertGetId([
            'district_id' => $district->id,
            'application_no' => $applicationNo,
            'applicant_name' => $name,
            'phone' => '90000000'.substr($applicationNo, -2),
            'payload' => json_encode(['form_stage' => 'seed', 'gender' => 'Male']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$district, $cfaId];
    }

    private function phase1DatabaseAvailable(): bool
    {
        if ((string) config('database.connections.legacy_phase1.driver') === 'sqlite') {
            config([
                'database.connections.legacy_phase1.driver' => 'mysql',
                'database.connections.legacy_phase1.host' => env('PHASE1_DB_HOST', '127.0.0.1'),
                'database.connections.legacy_phase1.port' => env('PHASE1_DB_PORT', '3306'),
                'database.connections.legacy_phase1.database' => env('PHASE1_DB_DATABASE', 'ukrbiin_rbi'),
                'database.connections.legacy_phase1.username' => env('PHASE1_DB_USERNAME', 'root'),
                'database.connections.legacy_phase1.password' => env('PHASE1_DB_PASSWORD', ''),
            ]);
            DB::purge('legacy_phase1');
        }

        if ((string) config('database.connections.legacy_phase1.database', '') === '') {
            return false;
        }

        try {
            return Schema::connection('legacy_phase1')->hasTable('tblapplication');
        } catch (\Throwable) {
            return false;
        }
    }
}
