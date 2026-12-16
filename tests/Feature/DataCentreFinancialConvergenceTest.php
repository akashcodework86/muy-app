<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $categoryId = \Illuminate\Support\Facades\DB::table('service_categories')->insertGetId([
            'slug' => 'convergence-test',
            'name' => 'Convergence',
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $msyId = \App\Models\Service::query()->create([
            'service_category_id' => $categoryId,
            'code' => 'm_s_y_2_0',
            'name' => 'MSY 2.0',
            'sort_order' => 1,
            'is_active' => true,
        ])->id;

        $reapId = \App\Models\Service::query()->create([
            'service_category_id' => $categoryId,
            'code' => 'support_to_m_u_y_incubatee_through_reap',
            'name' => 'Support to MUY Incubatee through Reap',
            'sort_order' => 2,
            'is_active' => true,
        ])->id;

        \App\Models\ServiceCase::query()->create([
            'service_id' => $msyId,
            'status' => \App\Models\ServiceCase::STATUS_APPROVED,
            'submitted_at' => '2026-06-01 10:00:00',
            'payload' => ['applied_amount' => 50000, 'sanctioned_amount' => 20000],
        ]);
        \App\Models\ServiceCase::query()->create([
            'service_id' => $msyId,
            'status' => \App\Models\ServiceCase::STATUS_PENDING_APPROVAL,
            'submitted_at' => '2026-07-01 10:00:00',
            'payload' => ['applied_amount' => '10,000'],
        ]);
        \App\Models\ServiceCase::query()->create([
            'service_id' => $reapId,
            'status' => \App\Models\ServiceCase::STATUS_APPROVED,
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
}
