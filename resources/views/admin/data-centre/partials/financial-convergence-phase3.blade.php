@php
    use App\Services\DataCentre\FinancialConvergenceCatalog;
@endphp

<p class="fc-note" style="margin-top:0;">{{ $page['source'] }}</p>

<div class="fc-impact">
    <div>
        <h3 class="fc-kicker">Support through scheme convergence</h3>
        <div class="dc-table-wrap" style="padding:0;">
            <table class="dc-table fc-table">
                <thead>
                    <tr>
                        <th>Schemes</th>
                        <th class="_num">Applied</th>
                        <th class="_num">Applied amount (₹)</th>
                        <th class="_num">Sanctioned</th>
                        <th class="_num">Sanctioned amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($page['schemes'] as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td class="_num">{{ number_format($row['applied_count']) }}</td>
                            <td class="_num">{{ FinancialConvergenceCatalog::inr($row['applied_amount']) }}</td>
                            <td class="_num">{{ number_format($row['sanctioned_count']) }}</td>
                            <td class="_num">{{ FinancialConvergenceCatalog::inr($row['sanctioned_amount']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="_total">
                        <td>Total</td>
                        <td class="_num">{{ number_format($page['schemes_total']['applied_count']) }}</td>
                        <td class="_num">{{ FinancialConvergenceCatalog::inr($page['schemes_total']['applied_amount']) }}</td>
                        <td class="_num">{{ number_format($page['schemes_total']['sanctioned_count']) }}</td>
                        <td class="_num">{{ FinancialConvergenceCatalog::inr($page['schemes_total']['sanctioned_amount']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <h3 class="fc-kicker">Impact: cost saving for incubatees</h3>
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
                            <td class="_num">{{ number_format($row['market_rate']) }}</td>
                            <td class="_num">{{ number_format($row['assisted']) }}</td>
                            <td class="_num">{{ FinancialConvergenceCatalog::inr($row['saved']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="_total">
                        <td>Total</td>
                        <td class="_num"></td>
                        <td class="_num">{{ number_format($page['cost_saving']['assisted_total']) }}</td>
                        <td class="_num">{{ FinancialConvergenceCatalog::inr($page['cost_saving']['saved_total']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="fc-note">{{ $page['cost_saving']['source'] }}</p>
    </div>
</div>
