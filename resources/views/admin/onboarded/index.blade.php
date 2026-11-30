@extends('layouts.admin')

@section('title', $pageTitle ?? 'Onboarded Applicants')
@section('heading', $pageHeading ?? 'Onboarded Applicants')

@push('styles')
<style>
    .onb-shell { display: flex; flex-direction: column; gap: 1.1rem; }

    /* ── KPI strip ── */
    .onb-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.75rem;
    }
    @media (max-width: 1200px) { .onb-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 960px) { .onb-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 520px) { .onb-kpi-grid { grid-template-columns: 1fr; } }

    .onb-kpi {
        border-radius: 14px;
        padding: 1rem 1.05rem;
        border: 1px solid transparent;
        position: relative;
        overflow: hidden;
    }
    .onb-kpi::after {
        content: '';
        position: absolute;
        inset: auto -20% -40% auto;
        width: 90px;
        height: 90px;
        border-radius: 50%;
        opacity: 0.12;
        background: currentColor;
    }
    .onb-kpi--total { background: linear-gradient(135deg, #eef2ff, #e0e7ff); border-color: #c7d2fe; color: #4338ca; }
    .onb-kpi--districts { background: linear-gradient(135deg, #ecfeff, #cffafe); border-color: #a5f3fc; color: #0e7490; }
    .onb-kpi--female { background: linear-gradient(135deg, #fdf2f8, #fce7f3); border-color: #f9a8d4; color: #be185d; }
    .onb-kpi--recent { background: linear-gradient(135deg, #fff7ed, #ffedd5); border-color: #fdba74; color: #c2410c; }
    .onb-kpi--lakhpati { background: linear-gradient(135deg, #f0fdf4, #dcfce7); border-color: #86efac; color: #15803d; }

    .onb-kpi__label {
        font-size: 0.68rem;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        font-weight: 800;
        opacity: 0.85;
    }
    .onb-kpi__value {
        margin-top: 0.25rem;
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
        color: #0f172a;
    }
    .onb-kpi__sub {
        margin-top: 0.35rem;
        font-size: 0.78rem;
        color: #475569;
        line-height: 1.35;
    }

    /* ── District cards ── */
    .onb-section-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .onb-section-head h3 {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 800;
        color: #0f172a;
    }
    .onb-section-head p {
        margin: 0.2rem 0 0;
        font-size: 0.8rem;
        color: #64748b;
    }

    .onb-district-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 0.7rem;
    }

    .onb-district-card {
        display: block;
        text-decoration: none;
        color: inherit;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.85rem 0.95rem;
        transition: border-color 0.2s, box-shadow 0.2s, transform 0.2s;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .onb-district-card:hover {
        border-color: #818cf8;
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.1);
        transform: translateY(-1px);
    }
    .onb-district-card.is-active {
        border-color: #4f46e5;
        background: linear-gradient(180deg, #fafafe 0%, #fff 100%);
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.15);
    }
    .onb-district-card__top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .onb-district-card__name {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.3;
    }
    .onb-district-card__hub {
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 0.15rem;
    }
    .onb-district-card__count {
        font-size: 1.35rem;
        font-weight: 800;
        color: #4f46e5;
        line-height: 1;
        white-space: nowrap;
    }
    .onb-district-card__bar {
        margin-top: 0.65rem;
        height: 6px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .onb-district-card__bar span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #6366f1, #14b8a6);
    }
    .onb-district-card__meta {
        margin-top: 0.55rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem 0.55rem;
        font-size: 0.72rem;
        color: #64748b;
    }
    .onb-district-card__meta strong { color: #334155; }

    .onb-district-all {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.65rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
    }
    .onb-district-all.is-active {
        background: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
    }

    /* ── Filters ── */
    .onb-filters {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.75rem 0.7rem;
        align-items: end;
        padding: 1rem 1.05rem;
        border-radius: 14px;
        background: #fff;
        border: 1px solid #e2e8f0;
    }
    .onb-fld {
        display: flex;
        flex-direction: column;
        gap: 0.28rem;
        min-width: 0;
        width: 100%;
    }
    .onb-fld--search { grid-column: span 2; }
    .onb-fld label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #64748b;
        font-weight: 700;
        line-height: 1.2;
    }
    .onb-fld select,
    .onb-fld input {
        width: 100%;
        height: 2.45rem;
        box-sizing: border-box;
        padding: 0.45rem 0.65rem;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        font: inherit;
        font-size: 0.86rem;
        background: #fff;
        color: #0f172a;
        min-width: 0;
    }
    .onb-fld select:focus,
    .onb-fld input:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }
    .onb-actions {
        display: flex;
        gap: 0.4rem;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        min-width: 0;
    }
    .onb-actions .btn-sm {
        white-space: nowrap;
        height: 2.45rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
    }
    @media (max-width: 1100px) {
        .onb-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .onb-fld--search { grid-column: span 2; }
        .onb-actions { grid-column: 1 / -1; }
    }
    @media (max-width: 700px) {
        .onb-filters { grid-template-columns: 1fr 1fr; }
        .onb-fld--search,
        .onb-actions { grid-column: 1 / -1; }
    }
    @media (max-width: 480px) {
        .onb-filters { grid-template-columns: 1fr; }
    }
    .btn-sm {
        padding: 0.45rem 0.8rem;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 600;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
        text-decoration: none;
        cursor: pointer;
    }
    .btn-primary {
        background: linear-gradient(135deg, #4f46e5, #0d9488);
        color: #fff;
        border-color: transparent;
    }

    /* ── Applicant records table ── */
    .onb-list-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .onb-list-head h3 { margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a; }
    .onb-list-meta { font-size: 0.82rem; color: #64748b; }

    .onb-records {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .onb-records .onb-table { min-width: 1380px; }
    .onb-records .onb-table tbody tr:hover { background: #fafafe; }
    .onb-name { font-weight: 800; color: #0f172a; }
    .onb-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .onb-table thead th.onb-num { text-align: right; }
    .onb-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .onb-badge--phase3 { background: #eff6ff; color: #1d4ed8; }
    .onb-badge--legacy { background: #fef3c7; color: #92400e; }
    .onb-services { display: flex; flex-wrap: wrap; gap: 0.3rem; max-width: 280px; }
    .onb-flag { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; }
    .onb-flag--yes { background: #dcfce7; color: #166534; }
    .onb-flag--no { background: #f1f5f9; color: #64748b; }
    .onb-badge--service { background: #ecfdf5; color: #047857; white-space: normal; line-height: 1.25; text-decoration: none; }
    .onb-badge--service:hover { background: #d1fae5; color: #065f46; }

    .onb-empty {
        padding: 2.5rem 1rem;
        text-align: center;
        color: #64748b;
        background: #fff;
        border: 1px dashed #cbd5e1;
        border-radius: 14px;
    }
    .onb-pager {
        padding: 0.85rem 1rem;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }

    details.onb-full-table { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }
    details.onb-full-table summary {
        cursor: pointer;
        padding: 0.75rem 1rem;
        font-size: 0.82rem;
        font-weight: 700;
        color: #475569;
        background: #f8fafc;
        list-style: none;
    }
    details.onb-full-table summary::-webkit-details-marker { display: none; }
    .onb-table-wrap { overflow: auto; }
    .onb-table { width: 100%; border-collapse: collapse; min-width: 900px; }
    .onb-table thead th {
        text-align: left;
        padding: 0.7rem 0.9rem;
        background: #f8fafc;
        font-size: 0.72rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #475569;
        font-weight: 700;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .onb-table tbody td {
        padding: 0.75rem 0.9rem;
        font-size: 0.86rem;
        border-bottom: 1px solid #f1f5f9;
        color: #0f172a;
        vertical-align: top;
    }
    .muted { color: #64748b; font-size: 0.79rem; }

    /* ── Target progress ── */
    .onb-target {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .onb-target__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.75rem;
    }
    .onb-target__title {
        margin: 0;
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
    }
    .onb-target__sub {
        margin: 0.2rem 0 0;
        font-size: 0.78rem;
        color: #64748b;
    }
    .onb-target__stats {
        text-align: right;
        font-size: 0.78rem;
        color: #475569;
        line-height: 1.45;
    }
    .onb-target__stats strong {
        display: block;
        font-size: 1.25rem;
        color: #4338ca;
        line-height: 1.1;
    }
    .onb-target__bar {
        height: 10px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }
    .onb-target__bar span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #4f46e5, #14b8a6);
    }
    .onb-target__meta {
        margin-top: 0.55rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem 0.85rem;
        font-size: 0.75rem;
        color: #64748b;
    }
    .onb-target__meta strong { color: #334155; }

    /* ── Insights + sector ── */
    .onb-analysis-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr);
        gap: 0.75rem;
    }
    @media (max-width: 900px) { .onb-analysis-grid { grid-template-columns: 1fr; } }

    .onb-panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.95rem 1.05rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .onb-panel__title {
        margin: 0 0 0.65rem;
        font-size: 0.88rem;
        font-weight: 800;
        color: #0f172a;
    }
    .onb-insights {
        margin: 0;
        padding-left: 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        font-size: 0.82rem;
        color: #334155;
        line-height: 1.45;
    }
    .onb-sector-list { display: flex; flex-direction: column; gap: 0.55rem; }
    .onb-sector-row__top {
        display: flex;
        justify-content: space-between;
        gap: 0.5rem;
        font-size: 0.78rem;
        color: #475569;
        margin-bottom: 0.25rem;
    }
    .onb-sector-row__top strong { color: #0f172a; font-size: 0.8rem; }
    .onb-sector-row__bar {
        height: 7px;
        border-radius: 999px;
        background: #f1f5f9;
        overflow: hidden;
    }
    .onb-sector-row__bar span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #6366f1, #8b5cf6);
    }

    /* ── Stage mix cards ── */
    .onb-stage-section {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.85rem 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .onb-stage-section__head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.65rem;
    }
    .onb-stage-section__head h3 {
        margin: 0;
        font-size: 0.88rem;
        font-weight: 800;
        color: #0f172a;
    }
    .onb-stage-section__head p {
        margin: 0;
        font-size: 0.72rem;
        color: #64748b;
    }
    .onb-stage-cards {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.55rem;
    }
    @media (max-width: 900px) { .onb-stage-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 420px) { .onb-stage-cards { grid-template-columns: 1fr; } }

    .onb-stage-card {
        display: block;
        text-decoration: none;
        color: inherit;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        padding: 0.7rem 0.75rem;
        background: #f8fafc;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }
    a.onb-stage-card:hover {
        border-color: #c7d2fe;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.1);
        transform: translateY(-1px);
    }
    .onb-stage-card.is-active {
        border-color: #818cf8;
        box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
        background: #eef2ff;
    }
    .onb-stage-card--early { background: linear-gradient(135deg, #eff6ff, #dbeafe); border-color: #93c5fd; }
    .onb-stage-card--seed { background: linear-gradient(135deg, #fffbeb, #fef3c7); border-color: #fcd34d; }
    .onb-stage-card--growth { background: linear-gradient(135deg, #ecfdf5, #d1fae5); border-color: #6ee7b7; }
    .onb-stage-card--unknown { background: linear-gradient(135deg, #f8fafc, #f1f5f9); border-color: #cbd5e1; }

    .onb-stage-card__label {
        font-size: 0.65rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #475569;
    }
    .onb-stage-card__value {
        margin-top: 0.15rem;
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        font-variant-numeric: tabular-nums;
    }
    .onb-stage-card__meta {
        margin-top: 0.2rem;
        font-size: 0.72rem;
        color: #64748b;
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem 0.55rem;
    }
    .onb-stage-card__meta strong { color: #334155; }
    .onb-stage-card__bar {
        margin-top: 0.45rem;
        height: 6px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.7);
        overflow: hidden;
        border: 1px solid rgba(148, 163, 184, 0.25);
    }
    .onb-stage-card__bar span {
        display: block;
        height: 100%;
        border-radius: inherit;
    }
    .onb-stage-card--early .onb-stage-card__bar span { background: linear-gradient(90deg, #60a5fa, #6366f1); }
    .onb-stage-card--seed .onb-stage-card__bar span { background: linear-gradient(90deg, #facc15, #f97316); }
    .onb-stage-card--growth .onb-stage-card__bar span { background: linear-gradient(90deg, #34d399, #14b8a6); }
    .onb-stage-card--unknown .onb-stage-card__bar span { background: linear-gradient(90deg, #94a3b8, #64748b); }
</style>
@endpush

@section('content')
@php
    $overview = $overview ?? [];
    $districtSummaries = $districtSummaries ?? [];
    $targetProgress = $targetProgress ?? [];
    $sectorBreakdown = $sectorBreakdown ?? [];
    $stageBreakdown = $stageBreakdown ?? [];
    $insights = $insights ?? [];
    $businessStages = $businessStages ?? ['early' => 'Early', 'seed' => 'Seed', 'growth' => 'Growth'];
    $potentialLakhpatiLabel = 'Potential Lakhpati Didi/ SHG Members/ CBOs';
    $pageVariant = $pageVariant ?? 'phase3';
    $isPhase2Page = $pageVariant === 'phase2';
    $sourceBadgeLabel = $sourceBadgeLabel ?? ($isPhase2Page ? 'FY 2025-26' : null);
    $activeDistrict = (int) ($filters['district'] ?? 0);
    $activeStage = (string) ($filters['stage'] ?? '');
    $routeIndex = $routeIndex ?? 'admin.onboarded.index';
    $filterQuery = array_filter([
        'hub' => $filters['hub'] ?? null,
        'district' => $filters['district'] ?? null,
        'q' => $filters['q'] ?? null,
        'stage' => $filters['stage'] ?? null,
        'category' => $filters['category'] ?? null,
        'caste' => $filters['caste'] ?? null,
        'income' => $filters['income'] ?? null,
        'service' => $filters['service'] ?? null,
    ], fn ($value) => $value !== null && $value !== '');
    $stageFilterBaseQuery = array_filter([
        'hub' => $filters['hub'] ?? null,
        'district' => $filters['district'] ?? null,
        'q' => $filters['q'] ?? null,
        'category' => $filters['category'] ?? null,
        'caste' => $filters['caste'] ?? null,
        'income' => $filters['income'] ?? null,
        'service' => $filters['service'] ?? null,
    ], fn ($value) => $value !== null && $value !== '');
    $hasListFilters = ($filters['hub'] ?? null)
        || ($filters['district'] ?? null)
        || ($filters['q'] ?? null)
        || ($filters['stage'] ?? null)
        || ($filters['category'] ?? null)
        || ($filters['caste'] ?? null)
        || ($filters['income'] ?? null)
        || ($filters['service'] ?? null);
@endphp

<div class="onb-shell">
    {{-- KPI overview --}}
    <div class="onb-kpi-grid">
        <div class="onb-kpi onb-kpi--total">
            <div class="onb-kpi__label">Total onboarded</div>
            <div class="onb-kpi__value">{{ number_format((int) ($overview['total'] ?? 0)) }}</div>
            <div class="onb-kpi__sub">
                @if ($isPhase2Page)
                    FY 2025-26 · Phase 2
                    @if (! $activeDistrict)
                        · {{ number_format((int) ($overview['this_month'] ?? 0)) }} this month
                    @endif
                @elseif ($activeDistrict)
                    {{ number_format((int) ($overview['phase3_onboarded_count'] ?? 0)) }} Phase 3 · {{ number_format((int) ($overview['legacy_onboarded_count'] ?? 0)) }} Legacy
                @else
                    {{ number_format((int) ($overview['phase3_onboarded_count'] ?? 0)) }} Phase 3 · {{ number_format((int) ($overview['legacy_onboarded_count'] ?? 0)) }} Legacy · {{ number_format((int) ($overview['this_month'] ?? 0)) }} this month
                @endif
            </div>
        </div>
        <div class="onb-kpi onb-kpi--districts">
            <div class="onb-kpi__label">Districts covered</div>
            <div class="onb-kpi__value">{{ number_format((int) ($overview['districts_covered'] ?? 0)) }}</div>
            <div class="onb-kpi__sub">{{ $isPhase2Page ? 'Active districts with Phase 2 onboarded incubatees' : 'Active districts with locked onboarding batches' }}</div>
        </div>
        <div class="onb-kpi onb-kpi--female">
            <div class="onb-kpi__label">Women onboarded</div>
            <div class="onb-kpi__value">{{ number_format((int) ($overview['female_count'] ?? 0)) }}</div>
            <div class="onb-kpi__sub">
                @if (! is_null($overview['female_pct'] ?? null))
                    {{ $overview['female_pct'] }}% of recorded gender · {{ number_format((int) ($overview['male_count'] ?? 0)) }} male
                @else
                    Gender not recorded for all applicants
                @endif
            </div>
        </div>
        <div class="onb-kpi onb-kpi--lakhpati">
            <div class="onb-kpi__label">{{ $potentialLakhpatiLabel }}</div>
            <div class="onb-kpi__value">{{ number_format((int) ($overview['potential_lakhpati_count'] ?? 0)) }}</div>
            <div class="onb-kpi__sub">
                @if (! is_null($overview['potential_lakhpati_pct'] ?? null))
                    {{ $overview['potential_lakhpati_pct'] }}% of onboarded · {{ $isPhase2Page ? 'Lakhpati Yes + SHG member Yes' : 'Phase 3: SHG/CBO or member Yes · Legacy: Lakhpati Yes + member Yes' }}
                @else
                    No onboarded applicants in current filter scope
                @endif
            </div>
        </div>
        <div class="onb-kpi onb-kpi--recent">
            <div class="onb-kpi__label">Last 7 days</div>
            <div class="onb-kpi__value">{{ number_format((int) ($overview['recent_7_days'] ?? 0)) }}</div>
            <div class="onb-kpi__sub">Recent onboarding activity in current filter scope</div>
        </div>
    </div>

    @if (($targetProgress['configured'] ?? false) && (int) ($targetProgress['target'] ?? 0) > 0)
        @php
            $targetPct = min(100, max(0, (int) ($targetProgress['progress_pct'] ?? 0)));
        @endphp
        <div class="onb-target">
            <div class="onb-target__head">
                <div>
                    <h3 class="onb-target__title">{{ $targetProgress['label'] ?? 'Onboarding target' }}</h3>
                    <p class="onb-target__sub">
                        @if ($isPhase2Page)
                            FY {{ $targetProgress['fiscal_year'] ?? '2025-26' }} · {{ number_format((int) ($targetProgress['achieved'] ?? 0)) }} onboarded
                        @else
                            FY {{ $targetProgress['fiscal_year'] ?? '—' }} · {{ number_format((int) ($overview['phase3_onboarded_count'] ?? 0)) }} Phase 3 + {{ number_format((int) ($overview['legacy_onboarded_count'] ?? 0)) }} Legacy = {{ number_format((int) ($targetProgress['achieved'] ?? 0)) }} achieved
                        @endif
                    </p>
                </div>
                <div class="onb-target__stats">
                    <strong>{{ number_format((int) ($targetProgress['achieved'] ?? 0)) }} / {{ number_format((int) ($targetProgress['target'] ?? 0)) }}</strong>
                    {{ $targetPct }}% achieved
                </div>
            </div>
            <div class="onb-target__bar" aria-hidden="true">
                <span style="width: {{ max(3, $targetPct) }}%;"></span>
            </div>
            <div class="onb-target__meta">
                @if ((int) ($targetProgress['gap'] ?? 0) > 0)
                    <span><strong>{{ number_format((int) $targetProgress['gap']) }}</strong> remaining</span>
                @else
                    <span><strong>Target met</strong></span>
                @endif
                @if (! is_null($targetProgress['expected_pct_by_now'] ?? null))
                    <span>Expected by now: <strong>{{ (int) $targetProgress['expected_pct_by_now'] }}%</strong> of FY timeline</span>
                @endif
                @if (! is_null($targetProgress['pace_delta'] ?? null))
                    @php $paceDelta = (int) $targetProgress['pace_delta']; @endphp
                    <span>
                        FY pace:
                        <strong>@if ($paceDelta >= 0)+@endif{{ number_format($paceDelta) }}</strong>
                        vs expected
                    </span>
                @endif
            </div>
        </div>
    @endif

    @if ((($stageBreakdown['rows'] ?? []) !== []) && (int) ($stageBreakdown['total'] ?? 0) > 0)
        <div class="onb-stage-section">
            <div class="onb-stage-section__head">
                <h3>Business stage mix</h3>
                <p>Policy target Early 60% · Seed 30% · Growth 10% · {{ number_format((int) $stageBreakdown['total']) }} onboarded</p>
            </div>
            <div class="onb-stage-cards">
                @foreach ($stageBreakdown['rows'] as $stageRow)
                    @php
                        $stageKey = (string) ($stageRow['key'] ?? '');
                        $isClickable = in_array($stageKey, ['early', 'seed', 'growth'], true);
                        $stageQuery = $isClickable
                            ? array_filter(array_merge($stageFilterBaseQuery, ['stage' => $stageKey]), fn ($value) => $value !== null && $value !== '')
                            : $stageFilterBaseQuery;
                        $isStageActive = $activeStage !== '' && $activeStage === $stageKey;
                    @endphp
                    @if ($isClickable)
                        <a
                            href="{{ route($routeIndex, $stageQuery) }}"
                            class="onb-stage-card onb-stage-card--{{ $stageKey }} @if ($isStageActive) is-active @endif"
                        >
                    @else
                        <div class="onb-stage-card onb-stage-card--{{ $stageKey }}">
                    @endif
                            <div class="onb-stage-card__label">{{ $stageRow['label'] }}</div>
                            <div class="onb-stage-card__value">{{ number_format((int) ($stageRow['count'] ?? 0)) }}</div>
                            <div class="onb-stage-card__meta">
                                <span><strong>{{ (int) ($stageRow['pct'] ?? 0) }}%</strong> of onboarded</span>
                                @if (! is_null($stageRow['target_pct'] ?? null))
                                    <span>Target {{ (int) $stageRow['target_pct'] }}%</span>
                                @endif
                            </div>
                            <div class="onb-stage-card__bar" aria-hidden="true">
                                <span style="width: {{ max(4, (int) ($stageRow['pct'] ?? 0)) }}%;"></span>
                            </div>
                    @if ($isClickable)
                        </a>
                    @else
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    @if ($insights !== [] || (($sectorBreakdown['rows'] ?? []) !== []))
        <div class="onb-analysis-grid">
            @if ($insights !== [])
                <div class="onb-panel">
                    <h3 class="onb-panel__title">Key insights</h3>
                    <ul class="onb-insights">
                        @foreach ($insights as $insight)
                            <li>{{ $insight }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (($sectorBreakdown['rows'] ?? []) !== [])
                <div class="onb-panel">
                    <h3 class="onb-panel__title">Sector mix (all onboarded)</h3>
                    <div class="onb-sector-list">
                        @foreach ($sectorBreakdown['rows'] as $sectorRow)
                            <div class="onb-sector-row">
                                <div class="onb-sector-row__top">
                                    <strong>{{ $sectorRow['sector'] }}</strong>
                                    <span>{{ number_format((int) $sectorRow['count']) }} · {{ (int) $sectorRow['pct'] }}%</span>
                                </div>
                                <div class="onb-sector-row__bar" aria-hidden="true">
                                    <span style="width: {{ max(4, (int) $sectorRow['pct']) }}%;"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- District-wise cards --}}
    @if ($districtSummaries !== [])
        <div>
            <div class="onb-section-head" style="margin-bottom:0.65rem;">
                <div>
                    <h3>District-wise onboarding</h3>
                    <p>Click a district to filter applicants below. Share shows contribution within current hub/search scope.</p>
                </div>
                @php
                    $allDistrictQuery = array_filter([
                        'hub' => $filters['hub'] ?? null,
                        'q' => $filters['q'] ?? null,
                        'stage' => $filters['stage'] ?? null,
                        'category' => $filters['category'] ?? null,
                        'caste' => $filters['caste'] ?? null,
                        'income' => $filters['income'] ?? null,
                        'service' => $filters['service'] ?? null,
                    ], fn ($value) => $value !== null && $value !== '');
                @endphp
                <a
                    href="{{ route($routeIndex, $allDistrictQuery) }}"
                    class="onb-district-all @if (! $activeDistrict) is-active @endif"
                >All districts</a>
            </div>
            <div class="onb-district-grid">
                @foreach ($districtSummaries as $districtRow)
                    @php
                        $cardQuery = array_filter([
                            'hub' => $filters['hub'] ?? null,
                            'district' => $districtRow['district_id'] > 0 ? $districtRow['district_id'] : null,
                            'q' => $filters['q'] ?? null,
                            'stage' => $filters['stage'] ?? null,
                            'category' => $filters['category'] ?? null,
                            'caste' => $filters['caste'] ?? null,
                            'income' => $filters['income'] ?? null,
                            'service' => $filters['service'] ?? null,
                        ], fn ($value) => $value !== null && $value !== '');
                        $isActive = $activeDistrict > 0 && $activeDistrict === (int) $districtRow['district_id'];
                    @endphp
                    <a
                        href="{{ route($routeIndex, $cardQuery) }}"
                        class="onb-district-card @if ($isActive) is-active @endif"
                    >
                        <div class="onb-district-card__top">
                            <div>
                                <div class="onb-district-card__name">{{ $districtRow['district_name'] }}</div>
                                @if ($districtRow['hub_name'] !== '')
                                    <div class="onb-district-card__hub">{{ $districtRow['hub_name'] }}</div>
                                @endif
                            </div>
                            <div class="onb-district-card__count">{{ number_format((int) $districtRow['total']) }}</div>
                        </div>
                        <div class="onb-district-card__bar" aria-hidden="true">
                            <span style="width: {{ max(4, (int) $districtRow['share_pct']) }}%;"></span>
                        </div>
                        <div class="onb-district-card__meta">
                            <span><strong>{{ $districtRow['share_pct'] }}%</strong> share</span>
                            <span><strong>{{ $districtRow['female_pct'] }}%</strong> women</span>
                            <span><strong>{{ number_format((int) ($districtRow['potential_lakhpati_count'] ?? 0)) }}</strong> {{ $potentialLakhpatiLabel }} ({{ $districtRow['potential_lakhpati_pct'] ?? 0 }}%)</span>
                            @if ((int) ($districtRow['target'] ?? 0) > 0)
                                <span><strong>{{ (int) ($districtRow['target_progress_pct'] ?? 0) }}%</strong> of target</span>
                            @endif
                            @if ((int) $districtRow['recent_7_days'] > 0)
                                <span><strong>+{{ number_format((int) $districtRow['recent_7_days']) }}</strong> this week</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <form method="get" action="{{ route($routeIndex) }}" class="onb-filters">
        <div class="onb-fld">
            <label for="fld-hub">Hub</label>
            <select id="fld-hub" name="hub">
                <option value="">All hubs</option>
                @foreach ($hubs as $hub)
                    <option value="{{ $hub->id }}" @selected((int) ($filters['hub'] ?? 0) === (int) $hub->id)>{{ $hub->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld">
            <label for="fld-district">District</label>
            <select id="fld-district" name="district">
                <option value="">All districts</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}" @selected((int) ($filters['district'] ?? 0) === (int) $district->id)>{{ $district->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld">
            <label for="fld-stage">Business stage</label>
            <select id="fld-stage" name="stage">
                <option value="">All stages</option>
                @foreach ($businessStages as $stageKey => $stageLabel)
                    <option value="{{ $stageKey }}" @selected(($filters['stage'] ?? '') === $stageKey)>{{ $stageLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld">
            <label for="fld-category">Category</label>
            <select id="fld-category" name="category">
                <option value="">All categories</option>
                @foreach ($applicantCategories ?? [] as $categoryKey => $categoryLabel)
                    <option value="{{ $categoryKey }}" @selected(($filters['category'] ?? '') === $categoryKey)>{{ $categoryLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld">
            <label for="fld-caste">Caste</label>
            <select id="fld-caste" name="caste">
                <option value="">All castes</option>
                @foreach ($casteOptions ?? \App\Services\Cfa\CfaSubmissionListQuery::casteFilterOptions() as $casteKey => $casteLabel)
                    <option value="{{ $casteKey }}" @selected(($filters['caste'] ?? '') === $casteKey)>{{ $casteLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld">
            <label for="fld-income">Annual income</label>
            <select id="fld-income" name="income">
                <option value="">-- Select --</option>
                @foreach ($incomeSlabs ?? [] as $incomeKey => $incomeLabel)
                    <option value="{{ $incomeKey }}" @selected(($filters['income'] ?? '') === $incomeKey)>{{ $incomeLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld">
            <label for="fld-service">Service</label>
            <select id="fld-service" name="service">
                <option value="">All services</option>
                <option value="__none__" @selected(($filters['service'] ?? '') === '__none__')">No services taken</option>
                @foreach ($services ?? [] as $service)
                    <option value="{{ $service->id }}" @selected((string) ($filters['service'] ?? '') === (string) $service->id)>{{ $service->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="onb-fld onb-fld--search">
            <label for="fld-q">Search</label>
            <input
                id="fld-q"
                type="search"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                placeholder="Application no, name, phone, batch"
                autocomplete="off"
            >
        </div>
        <div class="onb-actions">
            @if ($hasListFilters)
                <a href="{{ route($routeIndex) }}" class="btn-sm">Clear</a>
            @endif
            <a href="{{ route($routeExport ?? 'admin.onboarded.export', $filterQuery) }}" class="btn-sm">Export Excel</a>
            <button type="submit" class="btn-sm btn-primary">Apply</button>
        </div>
    </form>

    {{-- Applicant records table --}}
    <div>
        <div class="onb-list-head" style="margin-bottom:0.65rem;">
            <h3>Applicant records</h3>
            <div class="onb-list-meta">
                <strong>{{ number_format($rows->total()) }}</strong> total
                @if ($rows->total() > 0)
                    · showing {{ number_format($rows->firstItem() ?? 0) }}–{{ number_format($rows->lastItem() ?? 0) }}
                @endif
            </div>
        </div>

        @if ($rows->count() > 0)
            <div class="onb-records">
                <div class="onb-table-wrap">
                    <table class="onb-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Applicant</th>
                                <th>Category</th>
                                <th>Caste</th>
                                <th>District</th>
                                <th>Phone</th>
                                <th>Business category</th>
                                <th>Annual income</th>
                                <th>Services taken</th>
                                <th>Business Registration</th>
                                <th>Market linkage</th>
                                <th>Source</th>
                                <th>Batch</th>
                                <th>Onboarded at</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php
                                    $isLegacy = ($row['data_source'] ?? '') === 'legacy_phase2';
                                    $rowSourceLabel = $sourceBadgeLabel
                                        ?? ($isLegacy ? 'Legacy' : 'Phase 3');
                                    $onboardedLabel = ! empty($row['onboarded_at'])
                                        ? \Illuminate\Support\Carbon::parse($row['onboarded_at'])->timezone(config('app.timezone'))->format('d M Y, H:i')
                                        : '—';
                                    $servicesTaken = $row['services_taken'] ?? [];
                                @endphp
                                <tr>
                                    <td><strong>{{ (int) (($rows->firstItem() ?? 1) + $loop->index) }}</strong></td>
                                    <td>
                                        <div class="onb-name">{{ $row['common_values']['applicant_name'] ?? $row['applicant_name'] ?? '—' }}</div>
                                        <div class="muted">{{ $row['common_values']['application_no'] ?? $row['application_no'] ?? '—' }}</div>
                                    </td>
                                    <td>{{ $row['applicant_category'] ?? ($row['common_values']['category'] ?? '—') }}</td>
                                    <td>{{ $row['common_values']['caste'] ?? ($row['caste'] ?? '—') }}</td>
                                    <td>
                                        <div>{{ $row['district'] ?: '—' }}</div>
                                        <div class="muted">{{ $row['block_name'] ?: '—' }}</div>
                                    </td>
                                    <td>{{ $row['common_values']['phone'] ?? $row['phone'] ?? '—' }}</td>
                                    <td>{{ $row['common_values']['business_category'] ?? '—' }}</td>
                                    <td>{{ $row['annual_income'] ?? ($row['common_values']['turnover_last_fy'] ?? '—') }}</td>
                                    <td>
                                        @if ($servicesTaken !== [])
                                            <div class="onb-services">
                                                @foreach ($servicesTaken as $takenService)
                                                    @php
                                                        $takenId = is_array($takenService) ? (int) ($takenService['id'] ?? 0) : 0;
                                                        $takenName = is_array($takenService) ? (string) ($takenService['name'] ?? '') : (string) $takenService;
                                                        $takenQuery = array_filter(
                                                            array_merge($filterQuery, ['service' => $takenId > 0 ? $takenId : null]),
                                                            fn ($value) => $value !== null && $value !== ''
                                                        );
                                                    @endphp
                                                    @if ($takenName === '')
                                                        @continue
                                                    @endif
                                                    @if ($takenId > 0)
                                                        <a href="{{ route($routeIndex, $takenQuery) }}" class="onb-badge onb-badge--service">{{ $takenName }}</a>
                                                    @else
                                                        <span class="onb-badge onb-badge--service">{{ $takenName }}</span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="muted">—</span>
                                        @endif
                                    </td>
                                    <td><span class="onb-flag onb-flag--{{ ($row['business_registration'] ?? 'No') === 'Yes' ? 'yes' : 'no' }}">{{ $row['business_registration'] ?? 'No' }}</span></td>
                                    <td><span class="onb-flag onb-flag--{{ ($row['market_linkage'] ?? 'No') === 'Yes' ? 'yes' : 'no' }}">{{ $row['market_linkage'] ?? 'No' }}</span></td>
                                    <td>
                                        <span class="onb-badge {{ ($isPhase2Page || $isLegacy) ? 'onb-badge--legacy' : 'onb-badge--phase3' }}">
                                            {{ $rowSourceLabel }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong>{{ $row['onboarding_batch_name'] ?: '—' }}</strong>
                                        @if ($row['hub_name'] ?? null)
                                            <div class="muted">{{ $row['hub_name'] }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $onboardedLabel }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="onb-empty">No onboarded applicants found for the selected filters.</div>
        @endif

        @if ($rows->hasPages())
            <div class="onb-pager" style="margin-top:0.75rem;">
                {{ $rows->links() }}
            </div>
        @endif
    </div>

    {{-- Full export-oriented table (collapsed) --}}
    <details class="onb-full-table">
        <summary>View full data table (all columns for export reference)</summary>
        <div class="onb-table-wrap">
            <table class="onb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Application No</th>
                        <th>Source</th>
                        <th>District</th>
                        <th>Hub</th>
                        <th>Batch</th>
                        <th>Onboarded at</th>
                        <th>Services taken</th>
                        <th>Business Registration</th>
                        <th>Market linkage</th>
                        @foreach (($commonColumns ?? []) as $columnKey => $column)
                            @if ($columnKey === 'application_no')
                                @continue
                            @endif
                            <th>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td><strong>{{ (int) (($rows->firstItem() ?? 1) + $loop->index) }}</strong></td>
                            <td>{{ $row['common_values']['application_no'] ?? $row['application_no'] ?? '—' }}</td>
                            <td><span class="muted">{{ $sourceBadgeLabel ?? (($row['data_source'] ?? '') === 'legacy_phase2' ? 'Legacy Phase 2' : 'Phase 3') }}</span></td>
                            <td>
                                <div>{{ $row['district'] ?: '—' }}</div>
                                <div class="muted">Block: {{ $row['block_name'] ?: '—' }}</div>
                            </td>
                            <td>{{ $row['hub_name'] ?: '—' }}</td>
                            <td>
                                <strong>{{ $row['onboarding_batch_name'] ?: '—' }}</strong>
                                <div class="muted">Batch #{{ $row['onboarding_batch_id'] ?: '—' }}</div>
                            </td>
                            <td>{{ ! empty($row['onboarded_at']) ? \Illuminate\Support\Carbon::parse($row['onboarded_at'])->timezone(config('app.timezone'))->format('d M Y, H:i') : '—' }}</td>
                            <td>{{ ($row['services_taken_label'] ?? '') !== '' ? $row['services_taken_label'] : '—' }}</td>
                            <td>{{ $row['business_registration'] ?? 'No' }}</td>
                            <td>{{ $row['market_linkage'] ?? 'No' }}</td>
                            @foreach (array_keys($commonColumns ?? []) as $columnKey)
                                @if ($columnKey === 'application_no')
                                    @continue
                                @endif
                                <td>{{ $row['common_values'][$columnKey] ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
@endsection
