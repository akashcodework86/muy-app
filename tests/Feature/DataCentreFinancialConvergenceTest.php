<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Hub;
use App\Models\MarketLinkagePartner;
use App\Models\MarketLinkageSubmission;
use App\Models\Service;
use App\Models\ServiceCase;
use App\Models\User;
use App\Services\DataCentre\Phase3FinancialConvergenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataCentreFinancialConvergenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_tab_sits_beside_analysis_and_shows_phase_images(): void
    {
        $admin = User::factory()->create([
            'role' => 'state_admin',
            'is_active' => true,
        ]);

        $phase1 = $this->actingAs($admin)->get(route('admin.data-centre.index', [
            'view' => 'financial',
        ]));

        $phase1->assertOk();
        $phase1->assertSeeInOrder([
            'Analysis Card (All phase)',
            'Financial Convergence',
        ], false);
        $phase1->assertSee('Access to finance');
        $phase1->assertSee('images/financial-convergence/phase-1.png', false);
        $phase1->assertSee('aria-label="Financial convergence phase"', false);
        $phase1->assertDontSee('id="sec-yearwise-indicators"', false);
        $phase1->assertDontSee('id="dc-extract-title"', false);
        $phase1->assertDontSee('All applications');

        $phase2 = $this->actingAs($admin)->get(route('admin.data-centre.index', [
            'view' => 'financial',
            'fc_phase' => 'phase2',
        ]));

        $phase2->assertOk();
        $phase2->assertSee('Our Impact in FY 2025–26');
        $phase2->assertSee('images/financial-convergence/phase-2-fy-2025-26.png', false);
        $phase2->assertSee('aria-current="page"', false);
    }

    public function test_phase3_shows_applied_and_sanctioned_with_reap_and_cost_saving(): void
    {
        $admin = User::factory()->create([
            'role' => 'state_admin',
            'is_active' => true,
        ]);

        $categoryId = DB::table('service_categories')->insertGetId([
            'slug' => 'convergence-test',
            'name' => 'Convergence',
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $msyId = Service::query()->create([
            'service_category_id' => $categoryId,
            'code' => 'm_s_y_2_0',
            'name' => 'MSY 2.0',
            'sort_order' => 1,
            'is_active' => true,
        ])->id;

        $reapId = Service::query()->create([
            'service_category_id' => $categoryId,
            'code' => 'support_to_m_u_y_incubatee_through_reap',
            'name' => 'Support to MUY Incubatee through Reap',
            'sort_order' => 2,
            'is_active' => true,
        ])->id;

        ServiceCase::query()->create([
            'service_id' => $msyId,
            'status' => ServiceCase::STATUS_APPROVED,
            'submitted_at' => '2026-06-01 10:00:00',
            'payload' => ['applied_amount' => 50000, 'sanctioned_amount' => 20000],
        ]);
        ServiceCase::query()->create([
            'service_id' => $msyId,
            'status' => ServiceCase::STATUS_PENDING_APPROVAL,
            'submitted_at' => '2026-07-01 10:00:00',
            'payload' => ['applied_amount' => '10,000'],
        ]);
        ServiceCase::query()->create([
            'service_id' => $reapId,
            'status' => ServiceCase::STATUS_APPROVED,
            'submitted_at' => '2026-08-01 10:00:00',
            'payload' => ['reap_amount' => '1_lakh', 'sanctioned_amount' => 80000],
        ]);

        $response = $this->actingAs($admin)->get(route('admin.data-centre.index', [
            'view' => 'financial',
            'fc_phase' => 'phase3',
        ]));

        $response->assertOk();
        $response->assertSee('Our Impact in FY 2026–27');
        $response->assertSee('Support through scheme convergence');
        $response->assertSee('Support through REAP');
        $response->assertSee('Applied amount');
        $response->assertSee('Sanctioned amount');
        $response->assertSee('60,000');
        $response->assertSee('1,00,000');
        $response->assertSee('Udyam Registration');
        $response->assertDontSee('ShriStuti');
        $response->assertDontSee('PMFME National');
        $response->assertDontSee('Income augmentation');
        $response->assertDontSee('images/financial-convergence/phase-2-fy-2025-26.png', false);
    }

    public function test_phase3_cost_saving_counts_approved_cases_and_unique_online_incubatees(): void
    {
        DB::connection()->getPdo()->sqliteCreateFunction(
            'CONCAT',
            static fn (...$parts): string => implode('', $parts),
        );

        $admin = User::factory()->create([
            'role' => 'state_admin',
            'is_active' => true,
        ]);
        $hub = Hub::query()->create([
            'name' => 'Convergence Hub',
            'slug' => 'convergence-hub',
            'is_active' => true,
        ]);
        $district = District::query()->create([
            'hub_id' => $hub->id,
            'name' => 'Convergence District',
            'slug' => 'convergence-district',
            'is_active' => true,
        ]);
        $staff = User::factory()->create([
            'role' => 'district_staff',
            'district_id' => $district->id,
            'is_active' => true,
        ]);

        $categoryId = DB::table('service_categories')->insertGetId([
            'slug' => 'cost-saving-test',
            'name' => 'Cost saving',
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $udyamId = Service::query()->create([
            'service_category_id' => $categoryId,
            'code' => 'udyam_registration',
            'name' => 'Udyam Registration',
            'sort_order' => 1,
            'is_active' => true,
            'estimated_market_price_avg' => 400,
        ])->id;
        $marketId = Service::query()->create([
            'service_category_id' => $categoryId,
            'code' => 'incubatees_linked_to_online_offline_market',
            'name' => 'Incubatees linked to online/offline Market',
            'sort_order' => 2,
            'is_active' => false,
            'estimated_market_price_avg' => 5000,
        ])->id;

        ServiceCase::query()->create([
            'service_id' => $udyamId,
            'status' => ServiceCase::STATUS_APPROVED,
            'submitted_at' => '2026-06-01 10:00:00',
            'approved_at' => '2026-06-02 10:00:00',
        ]);
        ServiceCase::query()->create([
            'service_id' => $udyamId,
            'status' => ServiceCase::STATUS_PENDING_APPROVAL,
            'submitted_at' => '2026-06-03 10:00:00',
        ]);
        ServiceCase::query()->create([
            'service_id' => $marketId,
            'status' => ServiceCase::STATUS_APPROVED,
            'submitted_at' => '2026-06-04 10:00:00',
            'approved_at' => '2026-06-05 10:00:00',
        ]);

        $this->createLinkage($district, $staff, 'Online Incubatee', ServiceCase::STATUS_APPROVED, [
            ['Amazon', 'online'],
            ['Flipkart', 'online'],
        ]);
        $this->createLinkage($district, $staff, 'Offline Incubatee', ServiceCase::STATUS_APPROVED, [
            ['Local buyer', 'offline'],
        ]);
        $this->createLinkage($district, $staff, 'Pending Online Incubatee', ServiceCase::STATUS_PENDING_APPROVAL, [
            ['Meesho', 'online'],
        ]);

        $page = app(Phase3FinancialConvergenceService::class)->page();
        $rows = collect($page['cost_saving']['rows'])->keyBy('service');

        $this->assertSame(1, $rows['Udyam Registration']['assisted']);
        $this->assertSame(400, $rows['Udyam Registration']['saved']);
        $this->assertSame(1, $rows['e-market space']['assisted']);
        $this->assertSame(5000, $rows['e-market space']['market_rate']);
        $this->assertSame(5000, $rows['e-market space']['saved']);
        $this->assertSame(5400, $page['cost_saving']['saved_total']);

        $response = $this->actingAs($admin)->get(route('admin.data-centre.index', [
            'view' => 'financial',
            'fc_phase' => 'phase3',
        ]));

        $response->assertOk();
        $response->assertSee('unique approved online-linked incubatees', false);
        $response->assertSee('5,400');
    }

    /**
     * @param  list<array{0: string, 1: string}>  $partners
     */
    private function createLinkage(District $district, User $staff, string $name, string $status, array $partners): MarketLinkageSubmission
    {
        $cfaId = (int) DB::table('cfa_submissions')->insertGetId([
            'district_id' => $district->id,
            'applicant_name' => $name,
            'phone' => '9'.str_pad((string) random_int(1, 999999999), 9, '0', STR_PAD_LEFT),
            'payload' => json_encode([]),
            'created_at' => '2026-08-01 10:00:00',
            'updated_at' => '2026-08-01 10:00:00',
        ]);

        $submission = MarketLinkageSubmission::query()->create([
            'submitted_by_user_id' => $staff->id,
            'submitted_by_name' => $staff->name,
            'district_id' => $district->id,
            'district_name' => $district->name,
            'cfa_submission_id' => $cfaId,
            'incubatee_name' => $name,
            'application_no' => 'ML-'.$cfaId,
            'status' => $status,
            'submitted_at' => '2026-08-01 10:00:00',
            'approved_at' => $status === ServiceCase::STATUS_APPROVED ? '2026-08-02 10:00:00' : null,
            'approved_by' => $status === ServiceCase::STATUS_APPROVED ? $staff->id : null,
        ]);

        foreach ($partners as $index => [$partnerName, $mode]) {
            MarketLinkagePartner::query()->create([
                'market_linkage_submission_id' => $submission->id,
                'partner_name' => $partnerName,
                'linkage_mode' => $mode,
                'linkage_date' => '2026-08-01',
                'sort_order' => $index + 1,
            ]);
        }

        return $submission->load('partners');
    }
}
