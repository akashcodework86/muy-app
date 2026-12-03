@extends('layouts.admin')

@section('title', 'SPOC dashboard')
@section('heading', 'State staff (SPOC) dashboard')

@section('content')
@php
    $pending = (int) ($pendingApprovals ?? 0);
    $overdue = (int) ($overduePending ?? 0);
    $approved = (int) ($approvedByYou ?? 0);
    $districtCount = $spocDistricts->count();
    $workloadMax = max(1, collect($workloadDays ?? [])->flatMap(fn ($day) => [$day['pending'], $day['approved']])->max() ?? 0);
@endphp

<style>
    :root {
        --ss-bg: #f4f7fb;
        --ss-card: #ffffff;
        --ss-text: #172033;
        --ss-muted: #667085;
        --ss-border: #dfe7f1;
        --ss-teal: #079b91;
        --ss-teal-dark: #05756f;
        --ss-blue: #2563eb;
        --ss-amber: #d97706;
        --ss-red: #dc2626;
        --ss-radius: 18px;
        --ss-shadow: 0 12px 30px rgba(15, 42, 68, 0.07);
    }
    .ss-dashboard {
        width: 100%;
        max-width: none;
        color: var(--ss-text);
        font-family: 'DM Sans', system-ui, sans-serif;
    }
    .ss-welcome {
        position: relative;
        isolation: isolate;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.2rem 1.35rem;
        margin-bottom: 1rem;
        min-height: 10rem;
        border: 1px solid rgba(7, 155, 145, 0.18);
        border-radius: var(--ss-radius);
        background-color: #e7f8fd;
        background-image: linear-gradient(90deg, rgba(255,255,255,.98) 0%, rgba(247,253,255,.96) 37%, rgba(241,250,255,.64) 56%, rgba(231,248,253,.12) 100%), url('{{ route('assets.state-staff-dashboard-banner') }}');
        background-size: cover;
        background-position: center 54%;
        box-shadow: var(--ss-shadow);
    }
    .ss-welcome__copy, .ss-actions { position: relative; z-index: 1; }
    .ss-eyebrow {
        margin: 0 0 0.3rem;
        color: var(--ss-teal-dark);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.09em;
        text-transform: uppercase;
    }
    .ss-welcome h1 {
        margin: 0;
        color: var(--ss-text);
        font-size: clamp(1.35rem, 2vw, 1.9rem);
        line-height: 1.15;
        letter-spacing: -0.03em;
    }
    .ss-welcome p {
        max-width: 48rem;
        margin: 0.4rem 0 0;
        color: var(--ss-muted);
        font-size: 0.9rem;
        line-height: 1.5;
    }
    .ss-actions { display: flex; flex-wrap: wrap; gap: 0.55rem; flex: 0 0 auto; }
    .ss-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        min-height: 2.6rem;
        padding: 0.62rem 0.95rem;
        border: 1px solid transparent;
        border-radius: 12px;
        font-size: 0.82rem;
        font-weight: 800;
        line-height: 1;
        text-decoration: none;
        transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
    }
    .ss-btn:hover { transform: translateY(-1px); }
    .ss-btn--primary {
        color: #fff;
        background: linear-gradient(135deg, var(--ss-teal-dark), var(--ss-teal));
        box-shadow: 0 7px 16px rgba(7, 155, 145, 0.22);
    }
    .ss-btn--secondary { color: #344054; background: #fff; border-color: var(--ss-border); }
    .ss-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
        margin-bottom: 1rem;
    }
    .ss-kpi {
        position: relative;
        min-height: 8.25rem;
        padding: 1rem 1.05rem;
        overflow: hidden;
        border: 1px solid var(--ss-border);
        border-radius: 16px;
        background: var(--ss-card);
        box-shadow: var(--ss-shadow);
    }
    .ss-kpi::after {
        position: absolute;
        right: -1.25rem;
        bottom: -1.85rem;
        width: 5.5rem;
        height: 5.5rem;
        border-radius: 50%;
        background: rgba(7, 155, 145, 0.07);
        content: '';
    }
    .ss-kpi--warning { border-color: #fed7aa; background: #fffaf3; }
    .ss-kpi--warning::after { background: rgba(217, 119, 6, 0.09); }
    .ss-kpi__top { display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; }
    .ss-kpi__label {
        color: #667085;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }
    .ss-kpi__icon {
        display: grid;
        width: 2rem;
        height: 2rem;
        place-items: center;
        border-radius: 10px;
        color: var(--ss-teal-dark);
        background: #e8f8f6;
    }
    .ss-kpi--warning .ss-kpi__icon { color: var(--ss-amber); background: #ffedd5; }
    .ss-kpi__value {
        margin-top: 0.5rem;
        color: var(--ss-text);
        font-size: 2rem;
        font-weight: 850;
        line-height: 1;
        letter-spacing: -0.05em;
    }
    .ss-kpi--warning .ss-kpi__value { color: var(--ss-amber); }
    .ss-kpi--blue { border-color: #c7d7fe; background: linear-gradient(145deg, #fff, #f5f8ff); }
    .ss-kpi--blue .ss-kpi__icon { color: #3156c9; background: #e7edff; }
    .ss-kpi--blue::after { background: rgba(79, 70, 229, .08); }
    .ss-kpi--coral { border-color: #fecaca; background: linear-gradient(145deg, #fff, #fff7f5); }
    .ss-kpi--coral .ss-kpi__icon { color: #dc4c3f; background: #ffe5e1; }
    .ss-kpi--coral::after { background: rgba(239, 68, 68, .08); }
    .ss-kpi--green { border-color: #bbf7d0; background: linear-gradient(145deg, #fff, #f3fff7); }
    .ss-kpi--green .ss-kpi__icon { color: #16834a; background: #dcfce7; }
    .ss-kpi--green::after { background: rgba(34, 197, 94, .08); }
    .ss-kpi__sub { position: relative; z-index: 1; margin-top: 0.45rem; color: var(--ss-muted); font-size: 0.77rem; }
    .ss-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.65fr) minmax(18rem, 0.85fr);
        gap: 1rem;
        align-items: start;
    }
    .ss-panel {
        border: 1px solid var(--ss-border);
        border-radius: var(--ss-radius);
        background: var(--ss-card);
        box-shadow: var(--ss-shadow);
    }
    .ss-panel__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.1rem 1.2rem;
        border-bottom: 1px solid #edf1f6;
    }
    .ss-panel__head h2, .ss-panel__head h3 { margin: 0; color: var(--ss-text); font-size: 1rem; }
    .ss-panel__head p { margin: 0.28rem 0 0; color: var(--ss-muted); font-size: 0.8rem; }
    .ss-panel__body { padding: 1.15rem 1.2rem; }
    .ss-queue-callout {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 1rem;
        align-items: center;
        padding: 1.1rem;
        border: 1px solid #ccece8;
        border-radius: 14px;
        background: linear-gradient(120deg, #effcf9, #f8fbff);
    }
    .ss-queue-callout--urgent { border-color: #fed7aa; background: linear-gradient(120deg, #fff7ed, #fffdf8); }
    .ss-queue-number {
        display: grid;
        width: 4rem;
        height: 4rem;
        place-items: center;
        border-radius: 15px;
        color: #fff;
        background: linear-gradient(135deg, var(--ss-teal-dark), var(--ss-teal));
        font-size: 1.45rem;
        font-weight: 850;
    }
    .ss-queue-callout--urgent .ss-queue-number { background: linear-gradient(135deg, #b45309, #f59e0b); }
    .ss-queue-copy strong { display: block; margin-bottom: 0.25rem; font-size: 0.95rem; }
    .ss-queue-copy span { display: block; color: var(--ss-muted); font-size: 0.8rem; line-height: 1.45; }
    .ss-note {
        display: flex;
        gap: 0.65rem;
        align-items: flex-start;
        margin-top: 0.85rem;
        padding: 0.8rem 0.9rem;
        border-radius: 12px;
        color: #475467;
        background: #f7f9fc;
        font-size: 0.78rem;
        line-height: 1.45;
    }
    .ss-note i { margin-top: 0.12rem; color: var(--ss-blue); }
    .ss-district-list { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .ss-district {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.55rem 0.7rem;
        border: 1px solid #ccece8;
        border-radius: 11px;
        color: #075e59;
        background: #f0fdfa;
        font-size: 0.8rem;
        font-weight: 750;
    }
    .ss-empty { padding: 0.85rem; border-radius: 12px; color: #9a3412; background: #fff7ed; font-size: 0.82rem; }
    .ss-quick-links { display: grid; gap: 0.55rem; }
    .ss-quick-link {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        padding: 0.72rem 0.78rem;
        border: 1px solid #e5eaf1;
        border-radius: 12px;
        color: #344054;
        background: #fff;
        text-decoration: none;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .ss-quick-link:hover { border-color: #8ed7d1; background: #f7fffd; }
    .ss-quick-link__icon {
        display: grid;
        flex: 0 0 2.15rem;
        width: 2.15rem;
        height: 2.15rem;
        place-items: center;
        border-radius: 10px;
        color: var(--ss-teal-dark);
        background: #e8f8f6;
    }
    .ss-quick-link strong { display: block; font-size: 0.82rem; }
    .ss-quick-link span { display: block; margin-top: 0.14rem; color: var(--ss-muted); font-size: 0.71rem; }
    .ss-stack { display: grid; gap: 1rem; }
    .ss-insights { display: grid; grid-template-columns: minmax(0, 1fr) minmax(16rem, .9fr) minmax(18rem, 1.1fr); gap: 1rem; margin: 0 0 1rem; align-items: stretch; }
    .ss-insight-panel { min-width: 0; overflow: hidden; }
    .ss-queue-chart { display: grid; gap: .9rem; }
    .ss-queue-chart__row { display: grid; grid-template-columns: 6.2rem minmax(0,1fr) auto; gap: .65rem; align-items: center; color: #475467; font-size: .78rem; }
    .ss-queue-chart__track { height: .65rem; overflow: hidden; border-radius: 999px; background: #edf1f7; }
    .ss-queue-chart__fill { height: 100%; border-radius: inherit; background: linear-gradient(90deg,#4f46e5,#7188f5); }
    .ss-queue-chart__fill--approved { background: linear-gradient(90deg,#079b91,#34c59b); }
    .ss-queue-chart__fill--overdue { background: linear-gradient(90deg,#f59e0b,#ef6b47); }
    .ss-queue-summary { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: .55rem; margin-top: 1rem; padding-top: .85rem; border-top: 1px solid #edf1f6; }
    .ss-queue-summary div { min-width: 0; }
    .ss-queue-summary strong { display: block; color: var(--ss-text); font-size: 1.05rem; }
    .ss-queue-summary span { color: var(--ss-muted); font-size: .68rem; }
    .ss-event-carousel { position: relative; height: 13rem; overflow: hidden; border-radius: 0 0 var(--ss-radius) var(--ss-radius); background: linear-gradient(135deg,#e7f8f6,#e9efff); }
    .ss-event-card { position: relative; display: none; width: 100%; height: 13rem; overflow: hidden; background: linear-gradient(135deg,#e7f8f6,#e9efff); }
    .ss-event-card.is-active { display: block; animation: ss-event-enter .45s ease both; }
    @keyframes ss-event-enter { from { opacity: .55; transform: scale(1.015); } to { opacity: 1; transform: scale(1); } }
    .ss-event-card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .ss-event-card__placeholder { display: grid; height: 13rem; place-items: center; color: #168c84; font-size: 2.5rem; }
    .ss-event-card__overlay { position: absolute; inset: auto 0 0; padding: 2.6rem .9rem .85rem; color: #fff; background: linear-gradient(180deg,transparent,rgba(9,25,46,.82)); }
    .ss-event-card__overlay strong { display: block; font-size: .92rem; line-height: 1.3; }
    .ss-event-card__overlay span { display: block; margin-top: .28rem; font-size: .72rem; opacity: .92; }
    .ss-event-controls { position: absolute; inset: .55rem .55rem auto; display: flex; justify-content: space-between; align-items: center; pointer-events: none; }
    .ss-event-controls button { display: grid; width: 2rem; height: 2rem; place-items: center; border: 1px solid rgba(255,255,255,.7); border-radius: 50%; color: #fff; background: rgba(17,31,50,.48); cursor: pointer; pointer-events: auto; }
    .ss-event-controls button:hover { background: rgba(17,31,50,.78); }
    .ss-event-dots { position: absolute; right: .75rem; bottom: .62rem; display: flex; gap: .35rem; }
    .ss-event-dots button { width: .45rem; height: .45rem; padding: 0; border: 0; border-radius: 999px; background: rgba(255,255,255,.55); cursor: pointer; }
    .ss-event-dots button[aria-current="true"] { width: 1rem; background: #fff; }
    .ss-event-empty { padding: .9rem 1rem; color: var(--ss-muted); font-size: .78rem; line-height: 1.5; }
    .ss-kpi-link { display: block; color: inherit; text-decoration: none; }
    .ss-kpi-link:focus-visible { outline: 3px solid #4f46e5; outline-offset: 3px; border-radius: 16px; }
    .ss-quick-link__more { color: var(--ss-teal-dark); font-size: .74rem; font-weight: 800; text-decoration: none; white-space: nowrap; }
    .ss-quick-link__more:hover { text-decoration: underline; }
    .ss-workload { display: grid; grid-template-columns: repeat(5,minmax(0,1fr)); gap: .55rem; height: 8rem; align-items: end; border-bottom: 1px solid #dfe7f1; padding: .5rem .1rem 0; }
    .ss-workload__day { display: grid; grid-template-rows: 1fr auto; gap: .45rem; height: 100%; text-align: center; color: var(--ss-muted); font-size: .67rem; }
    .ss-workload__bars { display: flex; align-items: end; justify-content: center; gap: .22rem; min-height: 0; border-bottom: 1px solid #eef1f5; background: repeating-linear-gradient(to bottom, transparent 0, transparent 24%, #f1f4f8 25%); }
    .ss-workload__bar { width: min(28%,1.05rem); min-height: 2px; border-radius: 4px 4px 0 0; }
    .ss-workload__bar--pending { background: linear-gradient(180deg,#64a5ff,#3b82f6); }
    .ss-workload__bar--approved { background: linear-gradient(180deg,#5ac9a2,#16a878); }
    .ss-legend { display: flex; justify-content: center; gap: 1rem; margin-top: .8rem; color: #667085; font-size: .7rem; }
    .ss-legend span { display: inline-flex; gap: .35rem; align-items: center; }
    .ss-legend i { width: .55rem; height: .55rem; display: inline-block; border-radius: 2px; background: #3b82f6; }
    .ss-legend .approved { background: #16a878; }
    .ss-table-wrap { overflow-x: auto; }
    .ss-table { width: 100%; border-collapse: collapse; font-size: .72rem; }
    .ss-table th, .ss-table td { padding: .48rem .35rem; border-bottom: 1px solid #edf1f6; text-align: left; white-space: nowrap; }
    .ss-table th { color: #667085; font-size: .63rem; text-transform: uppercase; letter-spacing: .035em; }
    .ss-table td:first-child { color: #344054; font-weight: 750; }
    .ss-pill { display: inline-block; min-width: 1.7rem; padding: .18rem .42rem; border-radius: 999px; text-align: center; font-weight: 800; }
    .ss-pill--pending { color: #3156c9; background: #e7edff; }
    .ss-pill--overdue { color: #c24132; background: #ffe5e1; }
    .ss-pill--approved { color: #137a4b; background: #dcfce7; }
    .ss-progress { display: inline-block; width: 3.2rem; height: .36rem; margin-right: .25rem; vertical-align: middle; overflow: hidden; border-radius: 999px; background: #e8edf4; }
    .ss-progress i { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg,#0b9b91,#16a878); }
    .ss-attention-list, .ss-activity-list { display: grid; gap: .6rem; }
    .ss-attention-item { display: grid; grid-template-columns: 2rem 1fr auto; align-items: center; gap: .65rem; padding: .62rem; border: 1px solid #e8edf3; border-radius: 12px; }
    .ss-attention-icon { display: grid; width: 2rem; height: 2rem; place-items: center; border-radius: 9px; color: #dc4c3f; background: #fff0ed; }
    .ss-attention-item--pending .ss-attention-icon { color: #d97706; background: #fff7e8; }
    .ss-attention-item strong, .ss-activity-item strong { display: block; font-size: .76rem; }
    .ss-attention-item small, .ss-activity-item small { display: block; margin-top: .12rem; color: var(--ss-muted); font-size: .68rem; line-height: 1.35; }
    .ss-attention-item .ss-btn { min-height: 2rem; padding: .4rem .58rem; font-size: .68rem; }
    .ss-all-clear { padding: .9rem; border: 1px solid #ccece8; border-radius: 12px; color: #087b70; background: #f0fdfa; font-size: .79rem; }
    .ss-activity-item { position: relative; display: grid; grid-template-columns: 1.3rem 1fr; gap: .55rem; padding-bottom: .55rem; }
    .ss-activity-item:not(:last-child)::before { position: absolute; left: .38rem; top: .85rem; bottom: -.05rem; width: 1px; background: #d8e9e7; content: ''; }
    .ss-activity-dot { position: relative; z-index: 1; width: .65rem; height: .65rem; margin: .15rem auto 0; border: 2px solid #fff; border-radius: 50%; background: #14a38f; box-shadow: 0 0 0 1px #a8ded6; }
    .ss-activity-meta { color: #8490a4; font-size: .63rem; white-space: nowrap; }

    @media (max-width: 1100px) {
        .ss-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ss-main-grid { grid-template-columns: 1fr; }
        .ss-insights { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .ss-insight-panel:last-child { grid-column: 1 / -1; }
        .ss-stack { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 720px) {
        .ss-welcome { align-items: flex-start; flex-direction: column; background-position: 62% center; }
        .ss-actions, .ss-actions .ss-btn { width: 100%; }
        .ss-kpis, .ss-stack { grid-template-columns: 1fr; }
        .ss-insights { grid-template-columns: 1fr; }
        .ss-insight-panel:last-child { grid-column: auto; }
        .ss-queue-callout { grid-template-columns: auto 1fr; }
        .ss-queue-callout .ss-btn { grid-column: 1 / -1; }
    }
</style>

<div class="ss-dashboard">
    <section class="ss-welcome">
        <div class="ss-welcome__copy">
            <p class="ss-eyebrow">State Staff · SPOC Workspace</p>
            <h1>Welcome back, {{ $user->name }}</h1>
            <p>Review district service cases, clear overdue decisions and monitor your assigned districts from one place.</p>
        </div>
        <div class="ss-actions">
            <a href="{{ route('spoc.service-cases.index') }}" class="ss-btn ss-btn--primary">
                <i class="fa-solid fa-inbox"></i> Open approval queue
            </a>
            <a href="{{ route('spoc.acceleration-services.dashboard') }}" class="ss-btn ss-btn--secondary">
                <i class="fa-solid fa-chart-line"></i> Acceleration services
            </a>
        </div>
    </section>

    <section class="ss-kpis" aria-label="SPOC summary">
        <article class="ss-kpi ss-kpi--blue">
            <div class="ss-kpi__top"><span class="ss-kpi__label">Assigned districts</span><span class="ss-kpi__icon"><i class="fa-solid fa-location-dot"></i></span></div>
            <div class="ss-kpi__value">{{ number_format($districtCount) }}</div>
            <div class="ss-kpi__sub">Districts currently mapped to you</div>
        </article>
        <article class="ss-kpi">
            <div class="ss-kpi__top"><span class="ss-kpi__label">Pending approvals</span><span class="ss-kpi__icon"><i class="fa-solid fa-inbox"></i></span></div>
            <div class="ss-kpi__value">{{ number_format($pending) }}</div>
            <div class="ss-kpi__sub">Cases waiting for your decision</div>
        </article>
        <article class="ss-kpi {{ $overdue > 0 ? 'ss-kpi--warning' : 'ss-kpi--coral' }}">
            <div class="ss-kpi__top"><span class="ss-kpi__label">Overdue</span><span class="ss-kpi__icon"><i class="fa-solid fa-clock"></i></span></div>
            <div class="ss-kpi__value">{{ number_format($overdue) }}</div>
            <div class="ss-kpi__sub">Pending cases beyond SLA</div>
        </article>
        <article class="ss-kpi ss-kpi--green">
            <div class="ss-kpi__top"><span class="ss-kpi__label">Approved</span><span class="ss-kpi__icon"><i class="fa-solid fa-circle-check"></i></span></div>
            <div class="ss-kpi__value">{{ number_format($approved) }}</div>
            <div class="ss-kpi__sub">Approved cases in your queue</div>
        </article>
    </section>

    <section class="ss-insights" aria-label="SPOC insights">
        <article class="ss-panel ss-insight-panel">
            <div class="ss-panel__head">
                <div><h2>Workload this week</h2><p>Service-case activity across the last five working days</p></div>
                <i class="fa-solid fa-chart-column" style="color:#4f46e5" aria-hidden="true"></i>
            </div>
            <div class="ss-panel__body">
                @if (collect($workloadDays ?? [])->isNotEmpty())
                    <div class="ss-workload" role="img" aria-label="Pending submissions and approvals by day for the last five working days">
                        @foreach ($workloadDays as $day)
                            <div class="ss-workload__day" title="{{ $day['date'] }}: {{ $day['pending'] }} pending submissions, {{ $day['approved'] }} approvals">
                                <div class="ss-workload__bars">
                                    <span class="ss-workload__bar ss-workload__bar--pending" style="height:{{ max(2, ($day['pending'] / $workloadMax) * 100) }}%" aria-label="{{ $day['pending'] }} pending"></span>
                                    <span class="ss-workload__bar ss-workload__bar--approved" style="height:{{ max(2, ($day['approved'] / $workloadMax) * 100) }}%" aria-label="{{ $day['approved'] }} approved"></span>
                                </div>
                                <span>{{ $day['date'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="ss-legend"><span><i></i>Pending submissions</span><span><i class="approved"></i>Approved</span></div>
                @else
                    <div class="ss-empty">No districts are assigned, so there is no workload activity to display.</div>
                @endif
            </div>
        </article>

        <article class="ss-panel ss-insight-panel">
            <div class="ss-panel__head">
                <div><h2>District snapshot</h2><p>Live queue status by assigned district</p></div>
                <i class="fa-solid fa-map-location-dot" style="color:#079b91" aria-hidden="true"></i>
            </div>
            <div class="ss-panel__body">
                @if ($spocDistricts->isEmpty())
                    <div class="ss-empty"><strong>No district assigned.</strong><br>Ask the state admin to map at least one district to your account.</div>
                @else
                    <div class="ss-table-wrap">
                        <table class="ss-table">
                            <thead><tr><th>District</th><th>Pending</th><th>Overdue</th><th>Approved</th><th>Approved share</th></tr></thead>
                            <tbody>
                            @foreach ($districtSnapshots as $snapshot)
                                <tr>
                                    <td>{{ $snapshot['name'] }}</td>
                                    <td><span class="ss-pill ss-pill--pending">{{ number_format($snapshot['pending']) }}</span></td>
                                    <td><span class="ss-pill ss-pill--overdue">{{ number_format($snapshot['overdue']) }}</span></td>
                                    <td><span class="ss-pill ss-pill--approved">{{ number_format($snapshot['approved']) }}</span></td>
                                    <td><span class="ss-progress"><i style="width:{{ $snapshot['approved_percent'] }}%"></i></span>{{ $snapshot['approved_percent'] }}%</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="ss-note"><i class="fa-solid fa-circle-info"></i><span>Approved share = approved ÷ (pending + approved). District rows include service cases, market linkages and assigned MIS approvals; acceleration approvals are included in the overall totals above.</span></div>
                @endif
            </div>
        </article>

        <article class="ss-panel ss-insight-panel">
            <div class="ss-panel__head">
                <div><h2>Field highlights</h2><p>Recent event / seminar entry</p></div>
                <a href="{{ route('event-seminars.index') }}" class="ss-quick-link__more">View all</a>
            </div>
            @if ($featuredEvents->isNotEmpty())
                <div class="ss-event-carousel" data-event-carousel aria-label="Recent event highlights" aria-roledescription="carousel">
                    @foreach ($featuredEvents as $index => $event)
                        <a class="ss-event-card {{ $index === 0 ? 'is-active' : '' }}" data-event-slide href="{{ route('event-seminars.photo', [$event, 0]) }}" target="_blank" rel="noopener" aria-label="Open photo for {{ $event->event_name }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                            <img src="{{ route('event-seminars.photo', [$event, 0]) }}" alt="{{ $event->event_name }}" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                            <span class="ss-event-card__overlay"><strong>{{ $event->event_name }}</strong><span><i class="fa-solid fa-location-dot"></i> {{ $event->venue }} · {{ $event->event_date?->format('d M Y') }}</span></span>
                        </a>
                    @endforeach
                    @if ($featuredEvents->count() > 1)
                        <div class="ss-event-controls" aria-label="Event highlight controls">
                            <button type="button" data-event-prev aria-label="Previous event"><i class="fa-solid fa-chevron-left"></i></button>
                            <button type="button" data-event-next aria-label="Next event"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                        <div class="ss-event-dots" aria-label="Select event">
                            @foreach ($featuredEvents as $index => $event)
                                <button type="button" data-event-dot="{{ $index }}" aria-label="Show event {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="ss-event-empty"><i class="fa-regular fa-images" style="font-size:1.2rem;color:#079b91"></i><br>No event photo is available yet. Saved event photos will appear here.</div>
            @endif
        </article>
    </section>

    <div class="ss-main-grid">
        <section class="ss-panel">
            <div class="ss-panel__head">
                <div>
                    <h2>Needs attention</h2>
                    <p>Action required to keep cases on track.</p>
                </div>
                <i class="fa-solid fa-triangle-exclamation" style="color:#f97316" aria-hidden="true"></i>
            </div>
            <div class="ss-panel__body ss-attention-list">
                @if ($overdue > 0)
                    <div class="ss-attention-item">
                        <span class="ss-attention-icon"><i class="fa-regular fa-clock"></i></span>
                        <span><strong>{{ number_format($overdue) }} {{ \Illuminate\Support\Str::plural('case', $overdue) }} overdue beyond SLA</strong><small>Review and take a decision at the earliest.</small></span>
                        <a href="{{ route('spoc.service-cases.index', ['status' => 'pending_approval']) }}" class="ss-btn ss-btn--secondary">Review cases <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                @endif
                @if ($pending > 0)
                    <div class="ss-attention-item ss-attention-item--pending">
                        <span class="ss-attention-icon"><i class="fa-regular fa-folder-open"></i></span>
                        <span><strong>{{ number_format($pending) }} {{ \Illuminate\Support\Str::plural('case', $pending) }} pending in approval queue</strong><small>Verify details and approve or return with comments.</small></span>
                        <a href="{{ route('spoc.service-cases.index', ['status' => 'pending_approval']) }}" class="ss-btn ss-btn--secondary">Open queue <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                @endif
                @if ($overdue === 0 && $pending === 0)
                    <div class="ss-all-clear"><i class="fa-solid fa-circle-check"></i> No pending or overdue items in your assigned queue.</div>
                @endif
                <div class="ss-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Counts reflect all approval work currently assigned to this State Staff account.</span>
                </div>
            </div>
        </section>

        <aside class="ss-stack">
            <section class="ss-panel">
                <div class="ss-panel__head">
                    <div><h3>Recent activity</h3><p>Latest service-case activity in your districts</p></div>
                    <i class="fa-solid fa-layer-group" style="color:#079b91" aria-hidden="true"></i>
                </div>
                <div class="ss-panel__body ss-activity-list">
                    @forelse ($recentServiceCaseActivity as $activity)
                        @php
                            $activityLabel = match ($activity->action) {
                                'submitted_pending_approval' => 'Service case submitted for approval',
                                'submitted_auto_approved' => 'Service case auto-approved',
                                'spoc_approved' => 'Service case approved',
                                'spoc_sent_back' => 'Service case sent back',
                                'spoc_rejected' => 'Service case rejected',
                                default => \Illuminate\Support\Str::headline(str_replace('_', ' ', $activity->action)),
                            };
                            $case = $activity->serviceCase;
                            $applicant = $case?->cfaSubmission?->applicant_name ?: 'Applicant record';
                            $districtName = $case?->cfaSubmission?->district?->name;
                        @endphp
                        <div class="ss-activity-item">
                            <span class="ss-activity-dot"></span>
                            <span><strong>{{ $activityLabel }}</strong><small>{{ $applicant }}{{ $case?->service?->name ? ' · '.$case->service->name : '' }}{{ $districtName ? ' · '.$districtName : '' }}</small><span class="ss-activity-meta">{{ $activity->created_at?->diffForHumans() }}{{ $activity->user?->name ? ' · '.$activity->user->name : '' }}</span></span>
                        </div>
                    @empty
                        <div class="ss-all-clear">No recent service-case activity is recorded for your districts.</div>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
</div>
@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-event-carousel]').forEach(function (carousel) {
        var slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-event-slide]'));
        var dots = Array.prototype.slice.call(carousel.querySelectorAll('[data-event-dot]'));
        if (slides.length < 2) return;
        var current = 0;
        var timer = null;
        function show(index) {
            current = (index + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                var active = i === current;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            });
            dots.forEach(function (dot, i) { dot.setAttribute('aria-current', i === current ? 'true' : 'false'); });
        }
        function stop() { if (timer) window.clearInterval(timer); timer = null; }
        function start() {
            stop();
            if (!document.hidden) timer = window.setInterval(function () { show(current + 1); }, 6000);
        }
        carousel.querySelector('[data-event-prev]')?.addEventListener('click', function () { show(current - 1); start(); });
        carousel.querySelector('[data-event-next]')?.addEventListener('click', function () { show(current + 1); start(); });
        dots.forEach(function (dot) { dot.addEventListener('click', function () { show(Number(dot.getAttribute('data-event-dot'))); start(); }); });
        carousel.addEventListener('mouseenter', stop);
        carousel.addEventListener('mouseleave', start);
        carousel.addEventListener('focusin', stop);
        carousel.addEventListener('focusout', start);
        document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });
        start();
    });
}());
</script>
@endpush
@endsection
