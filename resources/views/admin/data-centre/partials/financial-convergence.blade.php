@php
    use App\Services\DataCentre\FinancialConvergenceCatalog;

    $fc = $financial_convergence ?? FinancialConvergenceCatalog::page('phase1');
    $page = $fc['page'];
    $active = $fc['phase'];
    $dash = static fn (mixed $value): string => ($value === null || $value === '') ? '—' : (string) $value;
@endphp

@push('styles')
<style>
.fc-block { background:#fff; border:1px solid #e2e8f0; border-radius:1rem; box-shadow:0 1px 3px rgba(0,0,0,.06); overflow:hidden; }
.fc-body { padding:1rem 1.15rem 1.35rem; }
.fc-filter { display:flex; flex-wrap:wrap; gap:.45rem; margin-bottom:1rem; }
.fc-filter a {
    display:inline-flex; flex-direction:column; gap:.05rem; text-decoration:none;
    border:1px solid #e2e8f0; background:#fff; color:#475569; border-radius:.65rem;
    padding:.45rem .8rem; min-width:9rem;
}
.fc-filter a strong { font-size:.78rem; font-weight:800; color:#334155; }
.fc-filter a span { font-size:.68rem; color:#94a3b8; }
.fc-filter a.is-active { background:#9a3412; border-color:#9a3412; }
.fc-filter a.is-active strong, .fc-filter a.is-active span { color:#fff; }
.fc-title { font-size:1.35rem; font-weight:800; color:#b91c1c; letter-spacing:-.01em; margin:0 0 .85rem; }
.fc-shot { display:block; width:100%; height:auto; border:1px solid #fed7aa; border-radius:.75rem; background:#fffaf5; }
.fc-table th { background:#c2410c; color:#fff; border-bottom:none; text-transform:none; letter-spacing:0; font-size:.7rem; white-space:normal; }
.fc-table th._num, .fc-table td._num { white-space:nowrap; }
.fc-table td { border-bottom:1px solid #fed7aa; }
.fc-table tr._total td { background:#fff7ed; color:#9a3412; border-top:2px solid #fdba74; }
.fc-impact { display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,1fr); gap:1rem; align-items:start; }
@media (max-width:980px) { .fc-impact { grid-template-columns:1fr; } }
.fc-banner { display:flex; flex-wrap:wrap; gap:.55rem; margin-bottom:.85rem; }
.fc-banner__impact, .fc-banner__gov { border-radius:.55rem; padding:.55rem .8rem; }
.fc-banner__impact { background:#f97316; color:#fff; font-weight:800; }
.fc-banner__gov { background:#fff7ed; border:1px solid #fdba74; color:#9a3412; }
.fc-banner__gov b { font-size:1.15rem; color:#c2410c; margin-right:.35rem; }
.fc-headline { display:flex; align-items:center; justify-content:space-between; gap:.75rem; margin:0 0 .65rem; }
.fc-headline h3 { margin:0; font-size:.92rem; font-weight:800; color:#1e293b; }
.fc-headline b { background:#ffedd5; color:#c2410c; border-radius:.45rem; padding:.25rem .55rem; font-size:.95rem; }
.fc-benchmarks { display:flex; gap:.5rem; flex-wrap:wrap; margin:.75rem 0 .15rem; }
.fc-benchmark { background:#f8fafc; border:1px solid #e2e8f0; border-radius:.55rem; padding:.45rem .7rem; min-width:8rem; }
.fc-benchmark b { display:block; font-size:1.05rem; color:#b91c1c; }
.fc-benchmark span { font-size:.68rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.03em; }
.fc-note { margin:.45rem 0 0; font-size:.72rem; color:#94a3b8; }
.fc-income { margin-top:1rem; }
.fc-income__head { font-size:.78rem; font-weight:800; color:#fff; background:#c2410c; display:inline-block; padding:.28rem .6rem; border-radius:.35rem .35rem 0 0; }
.fc-income__grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:.55rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:0 .65rem .65rem .65rem; padding:.75rem; }
.fc-income__card b { display:block; color:#b91c1c; font-size:1.05rem; }
.fc-income__card strong { display:block; font-size:.78rem; color:#1e293b; margin:.1rem 0; }
.fc-income__card span { font-size:.72rem; color:#64748b; }
.fc-stay { margin-top:1rem; display:grid; gap:.75rem; }
.fc-stay__card, .fc-rollup { border:1px solid #fed7aa; border-radius:.75rem; background:#fff7ed; padding:.85rem .95rem; }
.fc-stay__name { font-weight:800; color:#9a3412; }
.fc-stay__flow { display:flex; flex-wrap:wrap; gap:.4rem .7rem; align-items:center; margin-top:.55rem; font-size:.78rem; color:#7c2d12; }
.fc-stay__pill { background:#fff; border:1px solid #fdba74; border-radius:999px; padding:.15rem .55rem; font-weight:700; }
.fc-stay__big { font-size:1.05rem; font-weight:800; color:#c2410c; }
.fc-rollup { display:flex; flex-direction:column; justify-content:center; gap:.4rem; }
.fc-rollup__row { display:flex; align-items:center; justify-content:space-between; gap:.5rem; font-size:.8rem; color:#7c2d12; }
.fc-rollup__row b { color:#b91c1c; font-size:1rem; }
.fc-rollup__eq { text-align:center; font-size:.72rem; font-weight:800; letter-spacing:.08em; color:#c2410c; }
.fc-await { margin:0 0 .85rem; padding:.65rem .8rem; border-radius:.6rem; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:.78rem; }
</style>
@endpush

<section class="fc-block" id="sec-financial-convergence" aria-labelledby="fc-title">
    <div class="fc-body">
        <nav class="fc-filter" aria-label="Financial convergence phase">
            @foreach ($fc['phases'] as $option)
                <a href="{{ route('admin.data-centre.index', ['view' => 'financial', 'fc_phase' => $option['key']]) }}"
                   class="{{ $active === $option['key'] ? 'is-active' : '' }}"
                   @if ($active === $option['key']) aria-current="page" @endif>
                    <strong>{{ $option['label'] }}</strong>
                    <span>{{ $option['period'] }}</span>
                </a>
            @endforeach
        </nav>

        <h2 class="fc-title" id="fc-title">{{ $page['title'] }}</h2>

        @if (($page['display'] ?? '') === 'image')
            <img class="fc-shot" src="{{ asset($page['image']) }}" alt="{{ $page['image_alt'] }}">
            <p class="fc-note">{{ $page['source'] }} Shown as the issued deck image.</p>
        @elseif (($page['display'] ?? '') === 'fy2026')
            @include('admin.data-centre.partials.financial-convergence-phase3')
        @else
            @if (! ($page['published'] ?? false))
                <p class="fc-await">FY 2026–27 uses the same impact page as FY 2025–26. Scheme sanctions, cost saving, income augmentation, and the homestay example stay blank until this year is published.</p>
            @endif

            <div class="fc-impact">
                <div>
                    <div class="fc-banner">
                        <div class="fc-banner__impact">Cumulative impact: {{ $dash($page['cumulative_impact']) }}</div>
                        <div class="fc-banner__gov"><b>{{ $dash($page['gov_amount']) }}</b> {{ $page['gov_label'] }}</div>
                    </div>
                    <div class="dc-table-wrap" style="padding:0;">
                        <table class="dc-table fc-table">
                            <thead>
                                <tr>
                                    <th>Schemes</th>
                                    <th class="_num">No. of incubatees</th>
                                    <th class="_num">Conversion %</th>
                                    <th class="_num">Sanctioned amount (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($page['schemes'] as $row)
                                    <tr>
                                        <td>{{ $row['name'] }}</td>
                                        <td class="_num">{{ $row['incubatees'] === null ? '—' : number_format($row['incubatees']) }}</td>
                                        <td class="_num">{{ $row['conversion'] === null ? '—' : $row['conversion'].'%' }}</td>
                                        <td class="_num">{{ $row['amount'] === null ? '—' : FinancialConvergenceCatalog::inr($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="_total">
                                    <td>Grand total</td>
                                    <td class="_num">{{ $page['schemes_total']['incubatees'] === null ? '—' : number_format($page['schemes_total']['incubatees']) }}</td>
                                    <td class="_num"></td>
                                    <td class="_num">{{ $page['schemes_total']['amount'] === null ? '—' : FinancialConvergenceCatalog::inr($page['schemes_total']['amount']) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    @if ($page['schemes_note'])
                        <p class="fc-note">{{ $page['schemes_note'] }}</p>
                    @endif
                    <div class="fc-benchmarks">
                        @foreach ($page['benchmarks'] as $bench)
                            <div class="fc-benchmark">
                                <span>{{ $bench['label'] }}</span>
                                <b>{{ $dash($bench['value']) }}</b>
                            </div>
                        @endforeach
                    </div>

                    <div class="fc-income">
                        <div class="fc-income__head">Income augmentation · monthly revenue</div>
                        <div class="fc-income__grid">
                            @foreach ($page['income'] as $story)
                                <div class="fc-income__card">
                                    <b>{{ $story['pct'] === null ? '—' : number_format($story['pct']).'%' }}</b>
                                    <strong>{{ $story['name'] }}</strong>
                                    <span>₹{{ $story['from'] === null ? '—' : FinancialConvergenceCatalog::inr($story['from']) }} to ₹{{ $story['to'] === null ? '—' : FinancialConvergenceCatalog::inr($story['to']) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <div class="fc-headline">
                        <h3>Impact: cost saving for incubatees</h3>
                        <b>{{ $dash($page['cost_saving']['headline']) }}</b>
                    </div>
                    <div class="dc-table-wrap" style="padding:0;">
                        <table class="dc-table fc-table">
                            <thead>
                                <tr>
                                    <th>Services</th>
                                    <th class="_num">Market rate (₹)</th>
                                    <th class="_num">Assisted by PMC</th>
                                    <th class="_num">Total cost saved (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($page['cost_saving']['rows'] as $row)
                                    <tr>
                                        <td>{{ $row['service'] }}</td>
                                        <td class="_num">{{ $row['market_rate'] === null ? '—' : number_format($row['market_rate']) }}</td>
                                        <td class="_num">{{ $row['assisted'] === null ? '—' : number_format($row['assisted']) }}</td>
                                        <td class="_num">{{ $row['saved'] === null ? '—' : FinancialConvergenceCatalog::inr($row['saved']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="_total">
                                    <td>Total</td>
                                    <td class="_num"></td>
                                    <td class="_num">{{ $page['cost_saving']['assisted_total'] === null ? '—' : number_format($page['cost_saving']['assisted_total']) }}</td>
                                    <td class="_num">{{ $page['cost_saving']['saved_total'] === null ? '—' : FinancialConvergenceCatalog::inr($page['cost_saving']['saved_total']) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="fc-note">{{ $page['cost_saving']['source'] }}</p>

                    <div class="fc-stay">
                        <div class="fc-stay__card">
                            <div class="fc-stay__name">{{ $dash($page['homestay']['name']) }}@if ($page['homestay']['place']) · {{ $page['homestay']['place'] }}@endif</div>
                            <div class="fc-stay__flow">
                                <span class="fc-stay__pill">{{ $dash($page['homestay']['channels']) }}</span>
                                <span>Avg booking {{ $dash($page['homestay']['avg_booking']) }}</span>
                                <span>Avg amount {{ $dash($page['homestay']['avg_amount']) }}</span>
                                <span class="fc-stay__big">Monthly INR {{ $dash($page['homestay']['monthly']) }}</span>
                            </div>
                            <div class="fc-stay__flow">
                                <span><b>{{ $dash($page['homestay']['onboarded']) }}</b> {{ $page['homestay']['onboarded_label'] }}</span>
                                <span>1 year <b class="fc-stay__big">{{ $dash($page['homestay']['year_1']) }}</b></span>
                                <span>3 year <b class="fc-stay__big">{{ $dash($page['homestay']['year_3']) }}</b></span>
                            </div>
                        </div>
                        <div class="fc-rollup">
                            <div class="fc-note" style="margin:0;">{{ $page['income_rollup']['caption'] }}</div>
                            <div class="fc-rollup__row"><span>Cumulative income augmentation</span><b>{{ $page['income_rollup']['monthly'] === null ? '—' : '₹'.FinancialConvergenceCatalog::inr($page['income_rollup']['monthly']) }}</b></div>
                            <div class="fc-rollup__eq">×</div>
                            <div class="fc-rollup__row"><span>Estimated months</span><b>{{ $dash($page['income_rollup']['months']) }}</b></div>
                            <div class="fc-rollup__eq">=</div>
                            <div class="fc-rollup__row"><span>Total income augmentation</span><b>{{ $page['income_rollup']['total_label'] === null ? '—' : '₹'.$page['income_rollup']['total_label'] }}</b></div>
                        </div>
                    </div>
                </div>
            </div>
            <p class="fc-note">{{ $page['source'] }}</p>
        @endif
    </div>
</section>
