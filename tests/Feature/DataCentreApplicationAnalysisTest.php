<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataCentreApplicationAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_analysis_tab_renders_with_phase_filter(): void
    {
        $admin = User::factory()->create([
            'role' => 'state_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.data-centre.index', [
            'view' => 'analysis',
            'phase' => 'combined',
        ]));

        $response->assertOk();
        $response->assertSee('Analysis Card (All phase)');
        $response->assertSee('Filters — Analysis Card (All phase)');
        $response->assertSee('Combine (Phase 2 + Phase 3) (2025–2027)');
        $response->assertDontSee('name="date_from"', false);
        $response->assertDontSee('name="date_to"', false);
    }

    public function test_phase23_option_is_accepted(): void
    {
        $admin = User::factory()->create([
            'role' => 'state_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.data-centre.index', [
            'view' => 'analysis',
            'phase' => 'phase23',
        ]));

        $response->assertOk();
        $response->assertSee('Combine (Phase 2 + Phase 3) (2025–2027)', false);
        $response->assertSee('value="phase23" selected', false);
    }
}
