<?php

namespace App\Services\DataCentre;

/**
 * Published Financial Convergence snapshots shown in the Data Centre.
 *
 * Phase 1 and FY 2025–26 are the issued deck images. FY 2026–27 reuses the
 * FY 2025–26 impact page; values stay empty until that year is published.
 */
final class FinancialConvergenceCatalog
{
    /** @var list<string> */
    public const PHASES = ['phase1', 'phase2', 'phase3'];

    public static function normalize(string $phase): string
    {
        return in_array($phase, self::PHASES, true) ? $phase : 'phase1';
    }

    /**
     * @return array{
     *     phase: string,
     *     phases: list<array{key: string, label: string, period: string}>,
     *     page: array<string, mixed>
     * }
     */
    public static function page(string $phase): array
    {
        $phase = self::normalize($phase);
        $pages = [
            'phase1' => self::phase1(),
            'phase2' => self::phase2(),
            'phase3' => self::unpublishedImpact(self::phase2(), 'Our Impact in FY 2026–27', 'FY 2026–27'),
        ];

        return [
            'phase' => $phase,
            'phases' => [
                ['key' => 'phase1', 'label' => 'Phase 1', 'period' => 'Access to finance'],
                ['key' => 'phase2', 'label' => 'Phase 2', 'period' => 'FY 2025–26'],
                ['key' => 'phase3', 'label' => 'Phase 3', 'period' => 'FY 2026–27'],
            ],
            'page' => $pages[$phase],
        ];
    }

    public static function inr(int|float|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        $rounded = (int) round((float) $amount);
        $negative = $rounded < 0;
        $digits = (string) abs($rounded);
        if (strlen($digits) <= 3) {
            $formatted = $digits;
        } else {
            $tail = substr($digits, -3);
            $head = substr($digits, 0, -3);
            $head = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $head) ?? $head;
            $formatted = $head.','.$tail;
        }

        return ($negative ? '−' : '').$formatted;
    }

    public static function lakhs(int|float|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        $rounded = round((float) $amount, 2);
        if (abs($rounded - round($rounded)) < 0.001) {
            return number_format($rounded, 0, '.', '');
        }

        return number_format($rounded, 2, '.', '');
    }

    /**
     * @return array<string, mixed>
     */
    private static function phase1(): array
    {
        return [
            'layout' => 'access',
            'display' => 'image',
            'image' => 'images/financial-convergence/phase-1.png',
            'image_alt' => 'Access to finance — Phase 1 support through scheme convergence and private investors',
            'published' => true,
            'title' => 'Access to finance',
            'period' => 'Phase 1',
            'source' => 'Published Phase 1 access-to-finance snapshot.',
            'districts' => [
                ['district' => 'Almora', 'applied_count' => 76, 'applied_lakhs' => 363.70, 'sanctioned_count' => 69, 'sanctioned_lakhs' => 290.80],
                ['district' => 'Bageshwar', 'applied_count' => 6, 'applied_lakhs' => 27.50, 'sanctioned_count' => 6, 'sanctioned_lakhs' => 23.50],
                ['district' => 'Chamoli', 'applied_count' => 52, 'applied_lakhs' => 208.47, 'sanctioned_count' => 27, 'sanctioned_lakhs' => 98.09],
                ['district' => 'Champawat', 'applied_count' => 19, 'applied_lakhs' => 55.65, 'sanctioned_count' => 15, 'sanctioned_lakhs' => 36.48],
                ['district' => 'Dehradun', 'applied_count' => 24, 'applied_lakhs' => 115.40, 'sanctioned_count' => 6, 'sanctioned_lakhs' => 27.10],
                ['district' => 'Haridwar', 'applied_count' => 13, 'applied_lakhs' => 51.01, 'sanctioned_count' => 4, 'sanctioned_lakhs' => 17.25],
                ['district' => 'Nainital', 'applied_count' => 25, 'applied_lakhs' => 208.86, 'sanctioned_count' => 16, 'sanctioned_lakhs' => 116.48],
                ['district' => 'Pauri', 'applied_count' => 34, 'applied_lakhs' => 259, 'sanctioned_count' => 27, 'sanctioned_lakhs' => 192.10],
                ['district' => 'Pithoragarh', 'applied_count' => 3, 'applied_lakhs' => 8.70, 'sanctioned_count' => 2, 'sanctioned_lakhs' => 3.30],
                ['district' => 'Rudraprayag', 'applied_count' => 17, 'applied_lakhs' => 144.85, 'sanctioned_count' => 8, 'sanctioned_lakhs' => 58.25],
                ['district' => 'Tehri', 'applied_count' => 29, 'applied_lakhs' => 220.50, 'sanctioned_count' => 27, 'sanctioned_lakhs' => 157.50],
                ['district' => 'US Nagar', 'applied_count' => 4, 'applied_lakhs' => 3.50, 'sanctioned_count' => 4, 'sanctioned_lakhs' => 2.75],
                ['district' => 'Uttarkashi', 'applied_count' => 50, 'applied_lakhs' => 313.75, 'sanctioned_count' => 29, 'sanctioned_lakhs' => 147.80],
            ],
            'district_total' => [
                'applied_count' => 352,
                'applied_lakhs' => 1980.89,
                'sanctioned_count' => 240,
                'sanctioned_lakhs' => 1171.40,
            ],
            'success_rates' => [
                'title' => 'Success rate of schemes (Applied v/s Sanctioned) at the central and RBI level',
                'rows' => [
                    ['scheme' => 'MSY Scheme', 'rbi' => 75, 'scheme_rate' => 27],
                    ['scheme' => 'PMFME Scheme', 'rbi' => 68, 'scheme_rate' => 35],
                ],
            ],
            'scheme_amounts' => [
                ['label' => 'MSY', 'amount' => '430+ lakhs'],
                ['label' => 'PMFME', 'amount' => '395+ lakhs'],
                ['label' => 'DDUGAY', 'amount' => '188 lakhs+'],
                ['label' => 'PMEGP', 'amount' => '76 lakhs+'],
                ['label' => 'VCSGAY', 'amount' => '3 lakhs+'],
                ['label' => 'RKVY', 'amount' => '12+ lakhs'],
                ['label' => 'MSY Nano', 'amount' => '5 lakhs+'],
            ],
            'investors' => [
                ['amount' => '5 Lakhs+', 'kind' => 'Peer to Peer Lending', 'partner' => 'Rang De', 'detail' => 'Rang De P2P Financial Services Pvt. Ltd.'],
                ['amount' => '25 Lakhs', 'kind' => 'Seed Funding', 'partner' => 'IIM Kashipur', 'detail' => 'Indian Institute of Management Kashipur'],
                ['amount' => '5 Lakhs', 'kind' => 'Grants by Pvt. Investors', 'partner' => 'Gullak', 'detail' => 'Gram Uttarakhand Entrepreneurship Summit'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function phase2(): array
    {
        return [
            'layout' => 'impact',
            'display' => 'image',
            'image' => 'images/financial-convergence/phase-2-fy-2025-26.png',
            'image_alt' => 'Our Impact in FY 2025–26 — scheme convergence, cost saving, and income augmentation',
            'published' => true,
            'title' => 'Our Impact in FY 2025–26',
            'period' => 'FY 2025–26',
            'source' => 'Published FY 2025–26 impact snapshot.',
            'cumulative_impact' => '24+ Cr.',
            'gov_amount' => '~20 Cr',
            'gov_label' => 'Convergence through Government Schemes',
            'schemes_note' => 'Additional schemes convergence through other schemes.',
            'schemes' => [
                ['name' => 'MSY', 'incubatees' => 184, 'conversion' => 38, 'amount' => 93789197],
                ['name' => 'PMFME', 'incubatees' => 57, 'conversion' => 45, 'amount' => 52708693],
                ['name' => 'DDU Grah Awas Yojana (Homestay)', 'incubatees' => 6, 'conversion' => 43, 'amount' => 11128500],
                ['name' => 'MUDRA', 'incubatees' => 16, 'conversion' => 55, 'amount' => 1837500],
                ['name' => 'MSME', 'incubatees' => 3, 'conversion' => 100, 'amount' => 946000],
                ['name' => 'PMEGP', 'incubatees' => 1, 'conversion' => 50, 'amount' => 500000],
            ],
            'schemes_total' => ['incubatees' => 267, 'amount' => 160909890],
            'benchmarks' => [
                ['label' => 'PMFME National', 'value' => '39%'],
                ['label' => 'MUY', 'value' => '45%'],
            ],
            'income' => [
                ['name' => 'ShriStuti', 'pct' => 7900, 'from' => 5000, 'to' => 400000],
                ['name' => 'BNK Herbal Tea', 'pct' => 33, 'from' => 6000, 'to' => 8000],
                ['name' => 'Diva Dangles', 'pct' => 275, 'from' => 12000, 'to' => 45000],
                ['name' => 'Kalika SHG & Resham Navi Pehal', 'pct' => 700, 'from' => 25000, 'to' => 200000],
                ['name' => 'Chani Enterprises', 'pct' => 40, 'from' => 25000, 'to' => 35000],
            ],
            'cost_saving' => [
                'headline' => '62 Lakhs+',
                'source' => 'Source of market rate for services is CSC center.',
                'assisted_total' => 6710,
                'saved_total' => 6210800,
                'rows' => [
                    ['service' => 'Udyam Registration', 'market_rate' => 400, 'assisted' => 4527, 'saved' => 1810800],
                    ['service' => 'FSSAI', 'market_rate' => 1000, 'assisted' => 732, 'saved' => 732000],
                    ['service' => 'GST Registration', 'market_rate' => 2500, 'assisted' => 348, 'saved' => 870000],
                    ['service' => 'e-market space', 'market_rate' => 5000, 'assisted' => 400, 'saved' => 2000000],
                    ['service' => 'Artisan Card', 'market_rate' => 250, 'assisted' => 255, 'saved' => 63750],
                    // 1,000 × 280 = 2,80,000. That product is what brings the published total to 62,10,800.
                    ['service' => 'Homestay Registration', 'market_rate' => 1000, 'assisted' => 280, 'saved' => 280000],
                    ['service' => 'GI Seller Registration', 'market_rate' => 250, 'assisted' => 125, 'saved' => 31250],
                    ['service' => 'Trademark', 'market_rate' => 5000, 'assisted' => 27, 'saved' => 135000],
                    ['service' => 'Company Registration', 'market_rate' => 18000, 'assisted' => 16, 'saved' => 288000],
                ],
            ],
            'homestay' => [
                'name' => 'Uma Homestay',
                'place' => 'Chamoli',
                'channels' => 'Hotelzify & Booking.com',
                'avg_booking' => '7',
                'avg_amount' => '~1,500',
                'monthly' => '10,500',
                'onboarded' => '217',
                'onboarded_label' => 'Homestay onboarded by MUY',
                'year_1' => '2.73 Cr',
                'year_3' => '8.73 Cr',
            ],
            'income_rollup' => [
                'caption' => 'Calculated for 5 incubatees',
                'monthly' => 615000,
                'months' => 12,
                'total_label' => '73 Lakhs',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>
     */
    private static function unpublishedImpact(array $page, string $title, string $period): array
    {
        $page['layout'] = 'impact';
        $page['display'] = 'page';
        unset($page['image'], $page['image_alt']);
        $page['published'] = false;
        $page['title'] = $title;
        $page['period'] = $period;
        $page['source'] = 'Same layout as FY 2025–26. Figures for this year are not published yet.';
        $page['cumulative_impact'] = null;
        $page['gov_amount'] = null;
        $page['schemes_note'] = null;
        $page['schemes_total'] = ['incubatees' => null, 'amount' => null];
        $page['schemes'] = array_map(fn (array $row): array => [
            'name' => $row['name'],
            'incubatees' => null,
            'conversion' => null,
            'amount' => null,
        ], $page['schemes']);
        $page['benchmarks'] = array_map(fn (array $row): array => [
            'label' => $row['label'],
            'value' => null,
        ], $page['benchmarks']);
        $page['income'] = array_map(fn (array $row): array => [
            'name' => $row['name'],
            'pct' => null,
            'from' => null,
            'to' => null,
        ], $page['income']);
        $page['cost_saving']['headline'] = null;
        $page['cost_saving']['assisted_total'] = null;
        $page['cost_saving']['saved_total'] = null;
        $page['cost_saving']['rows'] = array_map(fn (array $row): array => [
            'service' => $row['service'],
            'market_rate' => null,
            'assisted' => null,
            'saved' => null,
        ], $page['cost_saving']['rows']);
        $page['homestay'] = [
            'name' => null,
            'place' => null,
            'channels' => null,
            'avg_booking' => null,
            'avg_amount' => null,
            'monthly' => null,
            'onboarded' => null,
            'onboarded_label' => 'Homestay onboarded by MUY',
            'year_1' => null,
            'year_3' => null,
        ];
        $page['income_rollup'] = [
            'caption' => 'Calculated for 5 incubatees',
            'monthly' => null,
            'months' => null,
            'total_label' => null,
        ];

        return $page;
    }
}
