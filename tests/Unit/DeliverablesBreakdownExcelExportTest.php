<?php

namespace Tests\Unit;

use App\Services\Deliverables\Exports\DeliverablesBreakdownExcelExport;
use Tests\TestCase;

class DeliverablesBreakdownExcelExportTest extends TestCase
{
    public function test_large_cfa_record_sheet_downloads_as_xlsx(): void
    {
        $records = [];
        for ($i = 1; $i <= 1600; $i++) {
            $records[] = [
                'reference' => 'CFA-'.$i,
                'applicant' => 'Applicant '.$i,
                'district' => 'Nainital',
                'hub' => 'Kumaon',
                'service' => 'CFA',
                'status' => 'Submitted',
                'date' => '02 May 2026',
            ];
        }

        $response = app(DeliverablesBreakdownExcelExport::class)->download(
            [
                'name' => 'Call for Application',
                'source_type' => 'cfa_count',
                'source_type_label' => 'CFA submissions',
                'total' => 1600,
                'by_district' => [[
                    'district' => 'Nainital',
                    'hub' => 'Kumaon',
                    'target' => 2800,
                    'achievement' => 1600,
                    'achievement_pct' => 57,
                    'share_pct' => 100,
                ]],
                'by_month' => [[
                    'month' => 'May 2026',
                    'count' => 1600,
                    'share_pct' => 100,
                ]],
                'by_service' => [],
                'records' => $records,
            ],
            ['target' => 28000, 'achievement_pct' => 94],
            ['scope_label' => 'All districts', 'period_label' => 'FY 2026-27'],
            '1.1',
        );

        ob_start();
        $response->sendContent();
        $bytes = ob_get_clean();

        $this->assertIsString($bytes);
        $this->assertStringStartsWith('PK', $bytes);
        $this->assertGreaterThan(10000, strlen($bytes));
    }
}
