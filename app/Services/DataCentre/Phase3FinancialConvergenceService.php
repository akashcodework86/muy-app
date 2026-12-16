<?php

namespace App\Services\DataCentre;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Live FY 2026–27 financial convergence: applied vs sanctioned by scheme,
 * plus the cost-saving services from the published deck.
 */
final class Phase3FinancialConvergenceService
{
    /** @var list<array{name: string, codes: list<string>, reap: bool}> */
    private const SCHEMES = [
        ['name' => 'MSY', 'codes' => ['m_s_y_2_0', 'msy_nano', 'msy'], 'reap' => false],
        ['name' => 'PMFME', 'codes' => ['p_m_f_m_e', 'pmfme'], 'reap' => false],
        ['name' => 'DDU Grah Awas Yojana (Homestay)', 'codes' => ['deen_dayal_upadhyay_grah_awas_vikas_yojana_d_d_u_g_a_v_y_homestay', 'ddu_homestay'], 'reap' => false],
        ['name' => 'MUDRA', 'codes' => ['mudra'], 'reap' => false],
        ['name' => 'MSME', 'codes' => ['msme'], 'reap' => false],
        ['name' => 'PMEGP', 'codes' => ['p_m_e_g_p', 'pmegp'], 'reap' => false],
        ['name' => 'Support through REAP', 'codes' => ['support_to_m_u_y_incubatee_through_reap', 'support_muy_incubatee_reap'], 'reap' => true],
    ];

    /**
     * Market rate falls back to the published CSC rate when the service has no stored price.
     * Homestay Registration is UTDB registration. e-market space is online/offline market linkage.
     *
     * @var list<array{service: string, codes: list<string>, fallback_rate: int}>
     */
    private const COST_SERVICES = [
        ['service' => 'Udyam Registration', 'codes' => ['udyam_registration'], 'fallback_rate' => 400],
        ['service' => 'FSSAI', 'codes' => ['f_s_s_a_i_registration_renewal', 'fssai'], 'fallback_rate' => 1000],
        ['service' => 'GST Registration', 'codes' => ['g_s_t', 'gst'], 'fallback_rate' => 2500],
        ['service' => 'e-market space', 'codes' => ['incubatees_linked_to_online_offline_market', 'market_link'], 'fallback_rate' => 5000],
        ['service' => 'Artisan Card', 'codes' => ['artisan_card'], 'fallback_rate' => 250],
        ['service' => 'Homestay Registration', 'codes' => ['u_t_d_b_registration'], 'fallback_rate' => 1000],
        ['service' => 'GI Seller Registration', 'codes' => ['g_i_seller_registration'], 'fallback_rate' => 250],
        ['service' => 'Trademark', 'codes' => ['trademark_application_filling', 'trademark_registration'], 'fallback_rate' => 5000],
        ['service' => 'Company Registration', 'codes' => ['company_registration'], 'fallback_rate' => 18000],
    ];

    /**
     * @return array<string, mixed>
     */
    public function page(): array
    {
        $stats = $this->statsByCode();
        $rates = $this->marketRatesByCode();

        $schemes = [];
        $appliedCount = 0;
        $appliedAmount = 0.0;
        $sanctionedCount = 0;
        $sanctionedAmount = 0.0;

        foreach (self::SCHEMES as $scheme) {
            $row = $this->fold($scheme['codes'], $stats, $scheme['reap']);
            $schemes[] = ['name' => $scheme['name']] + $row;
            $appliedCount += $row['applied_count'];
            $appliedAmount += $row['applied_amount'];
            $sanctionedCount += $row['sanctioned_count'];
            $sanctionedAmount += $row['sanctioned_amount'];
        }

        $costRows = [];
        $assistedTotal = 0;
        $savedTotal = 0;
        foreach (self::COST_SERVICES as $service) {
            $folded = $this->fold($service['codes'], $stats, false);
            $rate = $this->rateFor($service['codes'], $rates, $service['fallback_rate']);
            $saved = $folded['applied_count'] * $rate;
            $costRows[] = [
                'service' => $service['service'],
                'market_rate' => $rate,
                'assisted' => $folded['applied_count'],
                'saved' => $saved,
            ];
            $assistedTotal += $folded['applied_count'];
            $savedTotal += $saved;
        }

        return [
            'layout' => 'fy2026',
            'display' => 'fy2026',
            'published' => true,
            'title' => 'Our Impact in FY 2026–27',
            'period' => 'FY 2026–27',
            'source' => 'Live Phase 3 cases recorded from 1 Apr 2026. Applied is every case except draft, rejected, and cancelled. Sanctioned is a case with a sanctioned amount. REAP applied amount uses the 1 Lakh or 3 Lakh slab when no rupee amount is stored. Cost-saving market rate is the service’s stored average price, or the published CSC rate when that price is blank. Homestay Registration counts UTDB registration. e-market space counts online/offline market linkage.',
            'schemes' => $schemes,
            'schemes_total' => [
                'applied_count' => $appliedCount,
                'applied_amount' => round($appliedAmount, 2),
                'sanctioned_count' => $sanctionedCount,
                'sanctioned_amount' => round($sanctionedAmount, 2),
            ],
            'cost_saving' => [
                'headline' => null,
                'source' => 'Assisted by PMC is the same Phase 3 case count. Total cost saved is assisted × market rate.',
                'assisted_total' => $assistedTotal,
                'saved_total' => $savedTotal,
                'rows' => $costRows,
            ],
        ];
    }

    /**
     * @param  list<string>  $codes
     * @param  array<string, array{applied_count: int, applied_amount: float, reap_amount: float, sanctioned_count: int, sanctioned_amount: float}>  $stats
     * @return array{applied_count: int, applied_amount: float, sanctioned_count: int, sanctioned_amount: float}
     */
    private function fold(array $codes, array $stats, bool $reap): array
    {
        $appliedCount = 0;
        $appliedAmount = 0.0;
        $sanctionedCount = 0;
        $sanctionedAmount = 0.0;

        foreach ($codes as $code) {
            $row = $stats[$code] ?? null;
            if ($row === null) {
                continue;
            }
            $appliedCount += $row['applied_count'];
            $appliedAmount += $reap ? $row['reap_amount'] : $row['applied_amount'];
            $sanctionedCount += $row['sanctioned_count'];
            $sanctionedAmount += $row['sanctioned_amount'];
        }

        return [
            'applied_count' => $appliedCount,
            'applied_amount' => round($appliedAmount, 2),
            'sanctioned_count' => $sanctionedCount,
            'sanctioned_amount' => round($sanctionedAmount, 2),
        ];
    }

    /**
     * @return array<string, array{applied_count: int, applied_amount: float, reap_amount: float, sanctioned_count: int, sanctioned_amount: float}>
     */
    private function statsByCode(): array
    {
        if (! Schema::hasTable('service_cases') || ! Schema::hasTable('services')) {
            return [];
        }

        $codes = $this->allCodes();
        $applied = $this->amountSql('applied_amount');
        $sanctioned = $this->amountSql('sanctioned_amount');
        $reapApplied = $this->reapAppliedSql($applied);
        $date = Schema::hasColumn('service_cases', 'submitted_at')
            ? 'COALESCE(sc.submitted_at, sc.created_at)'
            : 'sc.created_at';

        $rows = DB::table('service_cases as sc')
            ->join('services as s', 's.id', '=', 'sc.service_id')
            ->whereIn('s.code', $codes)
            ->whereNotIn('sc.status', ['draft', 'rejected', 'cancelled'])
            ->whereRaw($date.' >= ?', ['2026-04-01 00:00:00'])
            ->whereRaw($date.' < ?', ['2027-04-01 00:00:00'])
            ->groupBy('s.code')
            ->selectRaw('s.code as code')
            ->selectRaw('COUNT(*) as applied_count')
            ->selectRaw('COALESCE(SUM('.$applied.'), 0) as applied_amount')
            ->selectRaw('COALESCE(SUM('.$reapApplied.'), 0) as reap_amount')
            ->selectRaw('COALESCE(SUM(CASE WHEN '.$sanctioned.' > 0 THEN 1 ELSE 0 END), 0) as sanctioned_count')
            ->selectRaw('COALESCE(SUM('.$sanctioned.'), 0) as sanctioned_amount')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row->code] = [
                'applied_count' => (int) $row->applied_count,
                'applied_amount' => (float) $row->applied_amount,
                'reap_amount' => (float) $row->reap_amount,
                'sanctioned_count' => (int) $row->sanctioned_count,
                'sanctioned_amount' => (float) $row->sanctioned_amount,
            ];
        }

        return $out;
    }

    /**
     * @return array<string, int>
     */
    private function marketRatesByCode(): array
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'estimated_market_price_avg')) {
            return [];
        }

        $rates = [];
        $rows = DB::table('services')
            ->whereIn('code', $this->costCodes())
            ->where('estimated_market_price_avg', '>', 0)
            ->get(['code', 'estimated_market_price_avg']);

        foreach ($rows as $row) {
            $rates[(string) $row->code] = (int) round((float) $row->estimated_market_price_avg);
        }

        return $rates;
    }

    /**
     * @param  list<string>  $codes
     * @param  array<string, int>  $rates
     */
    private function rateFor(array $codes, array $rates, int $fallback): int
    {
        foreach ($codes as $code) {
            if (isset($rates[$code])) {
                return $rates[$code];
            }
        }

        return $fallback;
    }

    /**
     * @return list<string>
     */
    private function allCodes(): array
    {
        $codes = [];
        foreach (self::SCHEMES as $scheme) {
            array_push($codes, ...$scheme['codes']);
        }
        array_push($codes, ...$this->costCodes());

        return array_values(array_unique($codes));
    }

    /**
     * @return list<string>
     */
    private function costCodes(): array
    {
        $codes = [];
        foreach (self::COST_SERVICES as $service) {
            array_push($codes, ...$service['codes']);
        }

        return $codes;
    }

    private function amountSql(string $key): string
    {
        $json = match (DB::connection()->getDriverName()) {
            'sqlite' => "json_extract(sc.payload, '$.\"{$key}\"')",
            'pgsql' => "sc.payload::jsonb ->> '{$key}'",
            default => "JSON_UNQUOTE(JSON_EXTRACT(sc.payload, '$.\"{$key}\"'))",
        };
        $normalized = "REPLACE(REPLACE(REPLACE({$json}, ',', ''), '₹', ''), ' ', '')";

        return "COALESCE(CAST(NULLIF({$normalized}, '') AS DECIMAL(18,2)), 0)";
    }

    private function reapAppliedSql(string $appliedSql): string
    {
        $band = match (DB::connection()->getDriverName()) {
            'sqlite' => "json_extract(sc.payload, '$.\"reap_amount\"')",
            'pgsql' => "sc.payload::jsonb ->> 'reap_amount'",
            default => "JSON_UNQUOTE(JSON_EXTRACT(sc.payload, '$.\"reap_amount\"'))",
        };

        return "CASE WHEN {$appliedSql} > 0 THEN {$appliedSql} ELSE CASE {$band} WHEN '1_lakh' THEN 100000 WHEN '3_lakh' THEN 300000 ELSE 0 END END";
    }
}
