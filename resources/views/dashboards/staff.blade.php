<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    @include('partials.admin-shell-styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
    <style>
        .admin-app-body--dashboard .admin-main {
            padding: 0.65rem clamp(0.75rem, 2vw, 1.35rem) 1.25rem;
        }
        @include('dashboards.state-admin._theme-styles')
        @include('dashboards.state-admin._sad-layout-styles')
        .staff-info-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.5rem 1.75rem;
            max-width: 36rem;
            box-shadow: 0 4px 24px rgba(15, 23, 42, 0.06);
        }
        .staff-info-card p { margin: 0 0 1rem; color: #64748b; font-size: 0.95rem; line-height: 1.55; }
        .staff-info-card p:last-of-type { margin-bottom: 1.25rem; }
        .staff-info-card .admin-topbar__logout button { width: auto; margin-top: 0; }

        :root {
            --text: #0f172a;
            --text-muted: #5f6f86;
            --accent: #4f46e5;
            --accent2: #0d9488;
            --accent3: #ec4899;
            --border: rgba(255, 255, 255, 0.72);
            --glass-border: rgba(255, 255, 255, 0.1);
            --glass-blur: 30px;
            --radius: 24px;
            --shadow: 0 24px 60px rgba(99, 102, 241, 0.12);
            --glass: rgba(255, 255, 255, 0.66);
            --glass-strong: rgba(255, 255, 255, 0.84);
        }
        .glass-surface {
            backdrop-filter: blur(var(--glass-blur));
            -webkit-backdrop-filter: blur(var(--glass-blur));
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.46) 0%, rgba(255, 255, 255, 0.28) 100%);
            border: 1px solid var(--glass-border);
            box-shadow:
                0 8px 32px rgba(31, 38, 135, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.5);
        }
        .dashboard-shell {
            position: relative;
            max-width: 100%;
            overflow-x: clip;
            box-sizing: border-box;
        }
        .dashboard-shell::before {
            content: '';
            position: absolute;
            inset: 0 0 auto;
            height: 16rem;
            background:
                radial-gradient(circle at 10% 10%, rgba(251, 191, 36, 0.22), transparent 22%),
                radial-gradient(circle at 85% 10%, rgba(59, 130, 246, 0.18), transparent 20%),
                radial-gradient(circle at 55% 40%, rgba(236, 72, 153, 0.12), transparent 24%);
            pointer-events: none;
            z-index: 0;
        }
        .dashboard-shell > * {
            position: relative;
            z-index: 1;
        }
        .dashboard-intro {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            justify-content: space-between;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            padding: 1.75rem;
            border-radius: 32px;
            background:
                linear-gradient(135deg, rgba(255, 255, 255, 0.86), rgba(255, 255, 255, 0.58)),
                linear-gradient(120deg, rgba(79, 70, 229, 0.08), rgba(45, 212, 191, 0.04));
            border: 1px solid rgba(255, 255, 255, 0.7);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .dashboard-intro::after {
            content: '';
            position: absolute;
            right: -3rem;
            top: -3rem;
            width: 14rem;
            height: 14rem;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(129, 140, 248, 0.28), rgba(129, 140, 248, 0));
            pointer-events: none;
        }
        .dashboard-intro__content {
            flex: 1 1 34rem;
            max-width: 48rem;
        }
        .dashboard-intro__eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.8rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(99, 102, 241, 0.12);
            color: #5b21b6;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.95rem;
        }
        .dashboard-intro h2 {
            font-family: 'DM Sans', sans-serif;
            font-size: clamp(2rem, 5vw, 3.4rem);
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.05em;
            color: var(--text);
            line-height: 0.98;
            max-width: 12ch;
        }
        .dashboard-intro p {
            margin: 0.8rem 0 0;
            color: var(--text-muted);
            font-size: 1.02rem;
            max-width: 44rem;
            line-height: 1.7;
        }
        .dashboard-meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.15rem;
        }
        .dashboard-meta-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.62rem 0.92rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(148, 163, 184, 0.22);
            color: #334155;
            font-size: 0.86rem;
            font-weight: 600;
            box-shadow: 0 10px 24px rgba(148, 163, 184, 0.12);
        }
        .dashboard-highlight-card {
            flex: 0 1 18rem;
            align-self: center;
            padding: 1.25rem;
            border-radius: 28px;
            background: linear-gradient(135deg, #fff 0%, #eff6ff 100%);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 20px 36px rgba(56, 189, 248, 0.16);
        }
        .dashboard-highlight-card .label {
            font-size: 0.6rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7c3aed;
        }
        .dashboard-highlight-card .highlight-card__header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.35rem;
        }
        .dashboard-highlight-card .label-time {
            font-size: 0.55rem;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 0.2rem;
        }
        .dashboard-highlight-card .value {
            margin-top: 0.3rem;
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1;
            color: #0f172a;
            letter-spacing: -0.05em;
        }
        .dashboard-highlight-card .sub {
            margin-top: 0.3rem;
            color: var(--text-muted);
            font-size: 0.65rem;
            line-height: 1.35;
        }
        
        /* Apps Highlight Section */
        .apps-highlight {
            margin-top: 0.65rem;
        }
        .apps-highlight--with-stages {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.72), rgba(238, 242, 255, 0.35));
            border: 1px solid rgba(99, 102, 241, 0.14);
            border-radius: 18px;
            padding: 0.9rem 0.9rem 1rem;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.6);
        }
        .apps-highlight--with-stages .apps-highlight__main {
            margin-bottom: 0.6rem;
            background: transparent;
            padding: 0.45rem 0 0.25rem;
        }
        .apps-stage-bridge {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0.85rem 0 0.65rem;
        }
        .apps-stage-bridge__line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(99, 102, 241, 0.35), transparent);
        }
        .apps-stage-bridge__label {
            font-size: 0.58rem;
            font-weight: 700;
            color: #6366f1;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            white-space: nowrap;
        }
        .stage-mix-compact--inline {
            background: transparent;
            padding: 0;
            margin: 0;
            border: 0;
            box-shadow: none;
        }
        .apps-highlight__main {
            text-align: center;
            padding: 1rem 0.75rem;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.08) 0%, rgba(139, 92, 246, 0.08) 100%);
            border-radius: 12px;
            margin-bottom: 0.75rem;
        }
        .apps-highlight__number {
            font-family: 'DM Sans', sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.35rem;
        }
        .apps-highlight__label {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }
        .apps-highlight__progress {
            margin-top: 0.85rem;
        }
        .apps-highlight__sub {
            margin-top: 0.5rem;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.65rem;
        }
        .progress-bar-wrapper {
            background: rgba(226, 232, 240, 0.6);
            border-radius: 999px;
            height: 18px;
            overflow: hidden;
            position: relative;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            border-radius: 999px;
            transition: width 0.6s ease;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 0.5rem;
            position: relative;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        .progress-bar-label {
            font-size: 0.6rem;
            font-weight: 800;
            color: white;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        .progress-bar-meta {
            margin-top: 0.4rem;
            font-size: 0.6rem;
            color: #64748b;
            text-align: center;
            font-weight: 600;
        }
        
        /* Business categories — ranked bars (replaces doughnut) */
        .business-mix-compact {
            margin-top: 1rem;
            padding: 1rem 1rem 1.1rem;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.72), rgba(248, 250, 252, 0.45));
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 16px;
            box-shadow:
                0 0 0 1px rgba(255, 255, 255, 0.55) inset,
                0 12px 32px rgba(79, 70, 229, 0.06);
            position: relative;
            overflow: hidden;
        }
        .business-mix-compact::before {
            content: '';
            position: absolute;
            top: -40%;
            right: -20%;
            width: 12rem;
            height: 12rem;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.12), transparent 68%);
            pointer-events: none;
        }
        .business-mix-compact__header {
            margin-bottom: 0.75rem;
            text-align: left;
            position: relative;
            z-index: 1;
        }
        .business-mix-compact__title {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #334155;
            margin-bottom: 0.15rem;
        }
        .business-mix-compact__meta {
            font-size: 0.62rem;
            color: #64748b;
        }
        .business-mix-compact__chart {
            position: relative;
            z-index: 1;
            min-width: 0;
        }
        .no-data-message {
            text-align: center;
            padding: 2rem 1rem;
            color: #94a3b8;
        }
        .no-data-message i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
            opacity: 0.5;
        }
        .no-data-message p {
            margin: 0;
            font-size: 0.75rem;
        }
        .biz-cat-lb {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .biz-cat-lb__row {
            display: grid;
            grid-template-columns: 1.6rem minmax(0, 1fr);
            align-items: stretch;
            gap: 0.45rem;
            padding: 0.4rem 0.45rem 0.45rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(226, 232, 240, 0.95);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }
        .biz-cat-lb__row:hover {
            border-color: rgba(99, 102, 241, 0.35);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.09);
            transform: translateY(-1px);
        }
        .biz-cat-lb__rank {
            font-size: 0.58rem;
            font-weight: 800;
            color: #94a3b8;
            font-variant-numeric: tabular-nums;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding-top: 0.15rem;
        }
        .biz-cat-lb__main {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 0.32rem;
        }
        .biz-cat-lb__label-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.5rem;
            min-width: 0;
        }
        .biz-cat-lb__name {
            font-size: 0.68rem;
            font-weight: 700;
            color: #0f172a;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .biz-cat-lb__nums {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            flex-shrink: 0;
            font-variant-numeric: tabular-nums;
        }
        .biz-cat-lb__pct {
            font-size: 0.58rem;
            font-weight: 700;
            color: #64748b;
        }
        .biz-cat-lb__count {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.82rem;
            font-weight: 800;
            color: #0f172a;
        }
        .biz-cat-lb__track {
            height: 7px;
            border-radius: 999px;
            background: rgba(241, 245, 249, 0.95);
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.85);
        }
        .biz-cat-lb__fill {
            height: 100%;
            width: 0;
            max-width: 100%;
            border-radius: inherit;
            background: var(--biz-color);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.42),
                0 0 18px rgba(15, 23, 42, 0.12);
            animation: bizCatFillBar 0.85s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            animation-delay: var(--biz-delay, 0s);
        }
        @keyframes bizCatFillBar {
            from {
                width: 0;
                opacity: 0.88;
            }
            to {
                width: var(--biz-pct);
                opacity: 1;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .biz-cat-lb__fill {
                animation: none;
                width: var(--biz-pct);
                opacity: 1;
            }
        }
        
        /* Quick Stats Row - Remove */
        .quick-stats-row {
            display: none;
        }
        
        /* Stage Mix Compact with Arrows */
        .stage-mix-compact {
            margin-top: 0.85rem;
            padding-top: 0.85rem;
            border-top: 1px solid rgba(148, 163, 184, 0.15);
        }
        .stage-mix-compact__title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.65rem;
        }
        .stage-mix-compact__title span:first-child {
            font-size: 0.6rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #667eea;
        }
        .stage-mix-compact__target {
            font-size: 0.55rem;
            color: #94a3b8;
            font-weight: 600;
        }
        .stage-arrows {
            width: 100%;
            height: 50px;
            margin-bottom: -12px;
            position: relative;
            z-index: 1;
        }
        .stage-pills-grid {
            display: grid;
            grid-template-columns: 1fr 1.4fr 1fr;
            gap: 0.45rem;
            position: relative;
            z-index: 2;
        }
        .stage-pill-compact {
            background: white;
            border-radius: 10px;
            padding: 0.6rem 0.5rem;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.06);
        }
        .stage-pill-compact:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 18px rgba(0, 0, 0, 0.12);
        }
        .stage-pill-compact--seed {
            border-color: #fbbf24;
            background: linear-gradient(135deg, #fef3c7 0%, #fef9e7 100%);
        }
        .stage-pill-compact--early {
            border-color: #60a5fa;
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
        }
        .stage-pill-compact--early.stage-pill-compact--large {
            padding: 0.75rem 0.6rem;
        }
        .stage-pill-compact--growth {
            border-color: #34d399;
            background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%);
        }
        .stage-pill-compact__label {
            font-size: 0.58rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }
        .stage-pill-compact__value {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.35rem;
            font-weight: 800;
            line-height: 1;
            color: #0f172a;
            margin-bottom: 0.25rem;
        }
        .stage-pill-compact--large .stage-pill-compact__value {
            font-size: 1.65rem;
        }
        .stage-pill-compact__meta {
            font-size: 0.55rem;
            color: #64748b;
            margin-bottom: 0.4rem;
            line-height: 1.25;
        }
        .stage-pill-compact__gap {
            display: inline-block;
            padding: 0.2rem 0.45rem;
            border-radius: 999px;
            font-size: 0.55rem;
            font-weight: 700;
        }
        .stage-pill-compact__gap--positive {
            background: rgba(16, 185, 129, 0.15);
            color: #047857;
            border: 1px solid #10b981;
        }
        .stage-pill-compact__gap--negative {
            background: rgba(239, 68, 68, 0.15);
            color: #dc2626;
            border: 1px solid #ef4444;
        }
        .stage-insight-compact {
            margin-top: 0.65rem;
            padding: 0.6rem 0.75rem;
            background: rgba(241, 245, 249, 0.6);
            border-left: 2px solid #667eea;
            border-radius: 6px;
            font-size: 0.62rem;
            color: #475569;
            line-height: 1.4;
        }
        .stage-insight-compact strong {
            color: #0f172a;
            font-weight: 700;
        }
        
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .kpi {
            background: var(--glass);
            border-radius: var(--radius);
            padding: 1.15rem 1.25rem 1.25rem;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(18px);
        }
        .kpi::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            opacity: 0.95;
        }
        .kpi:nth-child(2)::before { background: linear-gradient(90deg, #7c3aed, #4f46e5); }
        .kpi:nth-child(3)::before { background: linear-gradient(90deg, #0d9488, #14b8a6); }
        .kpi:nth-child(4)::before { background: linear-gradient(90deg, #ea580c, #f59e0b); }
        .kpi .label { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); margin-bottom: 0.35rem; }
        .kpi .val { font-family: 'DM Sans', sans-serif; font-size: 1.75rem; font-weight: 700; letter-spacing: -0.02em; color: var(--text); }
        .kpi .sub { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.35rem; }
        .referral-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.88) 0%, rgba(238, 242, 255, 0.74) 100%);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.35rem 1.45rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
        }
        .referral-card h3 { margin: 0 0 0.5rem; font-size: 1rem; font-weight: 700; color: var(--text); }
        .referral-card p { margin: 0 0 0.75rem; font-size: 0.88rem; color: var(--text-muted); line-height: 1.5; }
        .referral-row { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: stretch; }
        .referral-row input {
            flex: 1 1 16rem;
            padding: 0.55rem 0.65rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.8rem;
            font-family: ui-monospace, monospace;
            background: #fff;
        }
        .referral-row button {
            padding: 0.7rem 1.05rem;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #4f46e5, #ec4899);
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            font-family: inherit;
            box-shadow: 0 12px 24px rgba(129, 140, 248, 0.24);
        }
        .referral-row button:hover { filter: brightness(1.04); }
        .referral-row button.copied { background: #059669; }
        .warn-banner {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            color: #92400e;
            padding: 0.85rem 1rem;
            border-radius: var(--radius);
            font-size: 0.9rem;
            margin-bottom: 1.25rem;
            line-height: 1.5;
        }
        .target-banner {
            background:
                radial-gradient(circle at top right, rgba(255,255,255,0.2), transparent 20%),
                linear-gradient(120deg, #2563eb 0%, #4f46e5 35%, #db2777 100%);
            color: #eff6ff;
            border-radius: var(--radius);
            padding: 1.6rem 1.6rem;
            margin-bottom: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 24px 44px rgba(79, 70, 229, 0.25);
        }
        .target-banner h3 { margin: 0; font-size: 1rem; font-weight: 600; opacity: 0.92; }
        .target-banner .big { font-family: 'DM Sans', sans-serif; font-size: 2rem; font-weight: 700; margin: 0.25rem 0 0; color: #fff; }
        .target-banner .meta { font-size: 0.85rem; opacity: 0.8; max-width: 28rem; line-height: 1.45; }
        .progress-wrap { width: min(100%, 300px); }
        .progress-wrap .bar { height: 10px; background: rgba(255,255,255,0.18); border-radius: 999px; overflow: hidden; margin-top: 0.75rem; }
        .progress-wrap .fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #5eead4, #99f6e4); transition: width 0.6s ease; }
        .month-strip {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(4.5rem, 1fr));
            gap: 0.5rem;
            margin-top: 0.75rem;
        }
        .month-strip span {
            display: block;
            font-size: 0.65rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.15rem;
        }
        .month-strip .cell {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 0.4rem 0.45rem;
            text-align: center;
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text);
        }
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.25rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        .charts-grid > *,
        .charts-grid--2 > *,
        .charts-grid--3 > * {
            min-width: 0;
        }
        @media (max-width: 900px) { .charts-grid { grid-template-columns: 1fr; } }
        .charts-grid--3 {
            grid-template-columns: repeat(3, 1fr);
        }
        @media (max-width: 1100px) { .charts-grid--3 { grid-template-columns: 1fr; } }
        .charts-grid--2 {
            grid-template-columns: repeat(2, 1fr);
        }
        @media (max-width: 900px) { .charts-grid--2 { grid-template-columns: 1fr; } }
        .analytics-section-title {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text);
            margin: 0.25rem 0 0.65rem;
            letter-spacing: -0.02em;
        }
        .chart-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.42), rgba(255, 255, 255, 0.2));
            border-radius: var(--radius);
            border: 1px solid var(--glass-border);
            box-shadow: var(--shadow);
            padding: 1.2rem 1.3rem 1.4rem;
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
        }
        .chart-card h4 { margin: 0 0 0.15rem; font-size: 0.95rem; font-weight: 700; font-family: 'DM Sans', sans-serif; color: var(--text); }
        .chart-card .hint { font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.75rem; }
        .chart-card .canvas-wrap { position: relative; height: 260px; max-width: 100%; overflow: hidden; }
        .chart-card.tall .canvas-wrap { height: 280px; }
        
        /* Insights Container */
        .insights-container {
            padding: 0.5rem 0;
        }
        .insight-cards-compact {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .insight-card-mini {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            border: 2px solid;
            transition: all 0.3s ease;
        }
        .insight-card-mini:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        .insight-card-mini--primary {
            border-color: #6366f1;
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        }
        .insight-card-mini--success {
            border-color: #10b981;
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        }
        .insight-card-mini__icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .insight-card-mini--primary .insight-card-mini__icon {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
        }
        .insight-card-mini--success .insight-card-mini__icon {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .insight-card-mini__content {
            flex: 1;
        }
        .insight-card-mini__value {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1;
            color: #0f172a;
            margin-bottom: 0.35rem;
        }
        .insight-card-mini__label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
            margin-bottom: 0.2rem;
        }
        .insight-card-mini__meta {
            font-size: 0.7rem;
            color: #64748b;
        }
        
        .insight-stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.65rem;
        }
        .insight-stat-item {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(148, 163, 184, 0.15);
            border-radius: 10px;
            padding: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: all 0.2s ease;
        }
        .insight-stat-item:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            background: rgba(255, 255, 255, 0.9);
        }
        .insight-stat-item__icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: white;
            font-size: 1rem;
        }
        .insight-stat-item__content {
            flex: 1;
            min-width: 0;
        }
        .insight-stat-item__value {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        .insight-stat-item__label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            margin-bottom: 0.15rem;
        }
        .insight-stat-item__meta {
            font-size: 0.65rem;
            color: #94a3b8;
        }
        
        .recent-table-wrap {
            background: var(--glass-strong);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow-x: auto;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(14px);
        }
        .recent-table-wrap h4 { margin: 0; padding: 1rem 1.15rem 0.5rem; font-size: 0.95rem; font-weight: 700; color: var(--text); }
        .recent-table-wrap table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        .recent-table-wrap th, .recent-table-wrap td { padding: 0.55rem 1rem; text-align: left; border-bottom: 1px solid #f1f5f9; }
        .recent-table-wrap th { color: var(--text-muted); font-weight: 600; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .staff-note {
            background: linear-gradient(135deg, rgba(255,255,255,0.9), rgba(255,255,255,0.72));
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.15rem 1.3rem;
            font-size: 0.9rem;
            color: var(--text-muted);
            line-height: 1.5;
            box-shadow: var(--shadow);
        }
        .staff-portal-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }
        .staff-portal-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.05rem;
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.92);
            border-radius: 16px;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text);
            text-decoration: none;
            box-shadow: 0 14px 30px rgba(99, 102, 241, 0.08);
            font-family: 'DM Sans', sans-serif;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, color 0.18s ease;
        }
        .staff-portal-link:hover {
            transform: translateY(-2px);
            border-color: rgba(99, 102, 241, 0.28);
            color: #4f46e5;
            box-shadow: 0 18px 34px rgba(99, 102, 241, 0.16);
        }
        .insight-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .insight-card {
            border-radius: var(--radius);
            padding: 1.2rem 1.35rem;
            color: #fff;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18);
            position: relative;
            overflow: hidden;
            min-height: 7.5rem;
        }
        .insight-card::after {
            content: '';
            position: absolute;
            inset: -40% -20% auto auto;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: rgba(255,255,255,0.12);
            pointer-events: none;
        }
        .insight-card .insight-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            opacity: 0.88;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }
        .insight-card .insight-val {
            font-family: 'DM Sans', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.1;
            position: relative;
            z-index: 1;
        }
        .insight-card .insight-sub {
            font-size: 0.82rem;
            opacity: 0.88;
            margin-top: 0.45rem;
            line-height: 1.4;
            position: relative;
            z-index: 1;
        }
        .insight-card--indigo { background: linear-gradient(135deg, #3730a3 0%, #6366f1 55%, #818cf8 100%); }
        .insight-card--teal { background: linear-gradient(135deg, #0f766e 0%, #14b8a6 50%, #2dd4bf 100%); }
        .insight-card--amber { background: linear-gradient(135deg, #b45309 0%, #ea580c 45%, #fbbf24 100%); }
        .insight-card--rose { background: linear-gradient(135deg, #9f1239 0%, #e11d48 50%, #fb7185 100%); }
        
        /* Stage Mix Hero Section */
        .stage-mix-hero {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.96) 0%, rgba(245, 248, 255, 0.88) 100%);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 32px;
            box-shadow: 0 24px 72px rgba(99, 102, 241, 0.14), 0 0 0 1px rgba(148, 163, 184, 0.04) inset;
            padding: 2.5rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }
        .stage-mix-hero::before {
            content: '';
            position: absolute;
            top: -60%;
            right: -15%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(139, 92, 246, 0.12), transparent 70%);
            pointer-events: none;
            animation: floatGlow 10s ease-in-out infinite;
        }
        .stage-mix-hero::after {
            content: '';
            position: absolute;
            bottom: -40%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.1), transparent 70%);
            pointer-events: none;
            animation: floatGlow 12s ease-in-out infinite reverse;
        }
        .stage-mix-hero__header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 2rem;
            margin-bottom: 2.5rem;
            position: relative;
            z-index: 1;
        }
        .stage-mix-hero__title h3 {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: #1e293b;
            margin: 0 0 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .stage-mix-hero__title h3 i {
            color: #667eea;
            font-size: 1.1rem;
        }
        .stage-mix-hero__subtitle {
            font-size: 0.95rem;
            color: #64748b;
            font-weight: 600;
            margin: 0;
        }
        .stage-mix-hero__main-stat {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 24px;
            padding: 1.5rem 2rem;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.08);
            text-align: right;
            min-width: 0;
            max-width: 100%;
            flex: 1 1 260px;
        }
        .stage-mix-hero__stat-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #667eea;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.35rem;
        }
        .stage-mix-hero__stat-value {
            font-family: 'DM Sans', sans-serif;
            font-size: 3.5rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
            letter-spacing: -0.04em;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .stage-mix-hero__stat-sub {
            font-size: 0.85rem;
            color: #64748b;
            line-height: 1.4;
        }
        .stage-bubbles-hero {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
            margin-bottom: 2.5rem;
            position: relative;
            z-index: 1;
        }
        .stage-bubble-hero {
            flex: 0 1 220px;
            aspect-ratio: 1;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.75rem;
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 12px 45px rgba(0, 0, 0, 0.12);
        }
        .stage-bubble-hero:hover {
            transform: scale(1.06) translateY(-4px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
        }
        .stage-bubble-hero--seed {
            background: linear-gradient(135deg, #fef3c7 0%, #fde047 50%, #facc15 100%);
            border: 3px solid rgba(234, 179, 8, 0.4);
        }
        .stage-bubble-hero--early {
            background: linear-gradient(135deg, #dbeafe 0%, #93c5fd 50%, #60a5fa 100%);
            border: 3px solid rgba(59, 130, 246, 0.4);
        }
        .stage-bubble-hero--early.stage-bubble-hero--large {
            flex: 0 1 280px;
        }
        .stage-bubble-hero--growth {
            background: linear-gradient(135deg, #d1fae5 0%, #6ee7b7 50%, #34d399 100%);
            border: 3px solid rgba(16, 185, 129, 0.4);
        }
        .stage-bubble-hero__inner {
            text-align: center;
            width: 100%;
        }
        .stage-bubble-hero__label {
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #1e293b;
            margin-bottom: 0.75rem;
        }
        .stage-bubble-hero__percent {
            font-family: 'DM Sans', sans-serif;
            font-size: 3.2rem;
            font-weight: 800;
            line-height: 1;
            color: #0f172a;
            margin-bottom: 0.6rem;
            letter-spacing: -0.03em;
        }
        .stage-bubble-hero--large .stage-bubble-hero__percent {
            font-size: 4rem;
        }
        .stage-bubble-hero__detail {
            font-size: 0.85rem;
            color: #475569;
            margin-bottom: 0.85rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .stage-bubble-hero__gap {
            display: inline-block;
            padding: 0.45rem 1rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .stage-bubble-hero__gap--positive {
            background: rgba(16, 185, 129, 0.18);
            color: #047857;
            border: 2px solid #10b981;
        }
        .stage-bubble-hero__gap--negative {
            background: rgba(239, 68, 68, 0.18);
            color: #dc2626;
            border: 2px solid #ef4444;
        }
        .stage-mix-hero__insight {
            background: linear-gradient(135deg, rgba(249, 250, 251, 0.8), rgba(241, 245, 249, 0.9));
            border-left: 4px solid #667eea;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            font-size: 0.95rem;
            color: #334155;
            line-height: 1.7;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .stage-mix-hero__insight i {
            font-size: 1.1rem;
            color: #667eea;
            flex-shrink: 0;
        }
        .stage-mix-hero__insight strong {
            color: #0f172a;
            font-weight: 700;
        }
        @media (max-width: 900px) {
            .stage-mix-hero {
                padding: 1.75rem;
            }
            .stage-mix-hero__header {
                flex-direction: column;
                gap: 1.5rem;
            }
            .stage-mix-hero__main-stat {
                text-align: left;
                width: 100%;
                min-width: auto;
            }
            .stage-mix-hero__stat-label {
                justify-content: flex-start;
            }
            .stage-bubbles-hero {
                gap: 1.25rem;
            }
            .stage-bubble-hero {
                flex: 0 1 170px;
            }
            .stage-bubble-hero--early.stage-bubble-hero--large {
                flex: 0 1 210px;
            }
            .stage-bubble-hero__percent {
                font-size: 2.5rem;
            }
            .stage-bubble-hero--large .stage-bubble-hero__percent {
                font-size: 3rem;
            }
        }
        
        .intel-panel {
            background: linear-gradient(135deg, rgba(255,255,255,0.9), rgba(255,255,255,0.72));
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.2rem 1.3rem 1.35rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(14px);
        }
        .intel-panel h3 {
            margin: 0 0 0.35rem;
            font-size: 1rem;
            font-weight: 700;
            font-family: 'DM Sans', sans-serif;
            color: var(--text);
        }
        .intel-panel .intel-hint {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin: 0 0 1rem;
            line-height: 1.45;
        }
        .heat-legend {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-bottom: 0.65rem;
        }
        .heat-legend span { display: inline-flex; align-items: center; gap: 0.25rem; }
        .heat-legend i { width: 10px; height: 10px; border-radius: 2px; display: inline-block; }
        .heat-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
            align-items: flex-end;
        }
        .heat-cell {
            width: 10px;
            height: 28px;
            border-radius: 3px;
            background: #e2e8f0;
            flex-shrink: 0;
            transition: transform 0.15s ease;
        }
        .heat-cell:hover { transform: scaleY(1.08); outline: 1px solid #94a3b8; }
        .velocity-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #f1f5f9;
        }
        .velocity-pill {
            flex: 1 1 12rem;
            background: rgba(248, 250, 252, 0.82);
            border-radius: 16px;
            padding: 0.95rem 1rem;
            border: 1px solid rgba(255,255,255,0.82);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.75);
        }
        .velocity-pill strong { display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); margin-bottom: 0.25rem; }
        .velocity-pill .num { font-family: 'DM Sans', sans-serif; font-size: 1.35rem; font-weight: 700; color: var(--text); }
        .velocity-pill .meta { font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem; }
        
        /* Two column hero (welcome + applications / stage mix) */
        .hero-three-col {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.85rem;
            margin-bottom: 1.5rem;
            align-items: stretch;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        /* Staff hero-today pills + sparkline (shared pattern with state/hub) */
        .hero-today-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.45rem; margin-top: 0.9rem; }
        .hero-today { padding: 0.55rem 0.65rem; border-radius: 12px; background: rgba(255, 255, 255, 0.94); border: 1px solid rgba(226, 232, 240, 0.95); display: flex; flex-direction: column; gap: 0.15rem; position: relative; min-width: 0; transition: transform 200ms ease, box-shadow 200ms ease; }
        .hero-today:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08); }
        .hero-today__head { display: flex; align-items: center; gap: 0.35rem; font-size: 0.54rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; }
        .hero-today__head i { font-size: 0.7rem; }
        .hero-today__value { font-family: 'DM Sans', sans-serif; font-size: 1.2rem; font-weight: 800; color: #0f172a; line-height: 1; letter-spacing: -0.02em; }
        .hero-today__delta { font-size: 0.56rem; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 0.15rem; }
        .hero-today__delta.is-up { color: #16a34a; }
        .hero-today__delta.is-down { color: #dc2626; }
        .hero-today--cfa .hero-today__head { color: #4338ca; }
        .hero-today--mentor .hero-today__head { color: #be185d; }
        .hero-today--online .hero-today__head { color: #15803d; }
        .hero-today--online::after { content: ''; position: absolute; top: 0.55rem; right: 0.55rem; width: 7px; height: 7px; border-radius: 999px; background: #22c55e; box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25); animation: heroDotStaff 1.8s ease-in-out infinite; }
        @keyframes heroDotStaff { 0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.55); } 50% { box-shadow: 0 0 0 5px rgba(34, 197, 94, 0); } }

        .hero-spark { padding: 0.6rem 0.8rem; margin-top: 0.6rem; border-radius: 14px; background: linear-gradient(145deg, rgba(255, 255, 255, 0.94), rgba(236, 254, 255, 0.55)); border: 1px solid rgba(226, 232, 240, 0.95); display: flex; align-items: center; gap: 0.7rem; min-width: 0; }
        .hero-spark__left { min-width: 0; flex-shrink: 0; }
        .hero-spark__eyebrow { font-size: 0.52rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #0891b2; line-height: 1; }
        .hero-spark__value { font-family: 'DM Sans', sans-serif; font-size: 0.92rem; font-weight: 800; color: #0f172a; margin-top: 0.2rem; line-height: 1; }
        .hero-spark__value small { color: #64748b; font-weight: 600; font-size: 0.6rem; margin-left: 0.2rem; }
        .hero-spark__chart { flex: 1; min-width: 0; height: 34px; position: relative; }
        .hero-spark__chart svg { width: 100%; height: 100%; overflow: visible; }
        .hero-spark__chart .spark-fill { fill: url(#heroSparkGradStaff); opacity: 0.55; }
        .hero-spark__chart .spark-line { fill: none; stroke: #0891b2; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
        .hero-spark__chart .spark-dot { fill: #0891b2; stroke: #fff; stroke-width: 1.5; }

        .hub-insight-grid { margin-top: 0.7rem; display: grid; grid-template-columns: 1.1fr 1fr 1fr; gap: 0.65rem; }
        @media (max-width: 1100px) { .hub-insight-grid { grid-template-columns: 1fr; } }
        .hub-insight-card { background: rgba(255,255,255,.88); border: 1px solid rgba(226,232,240,.95); border-radius: 12px; padding: .62rem .72rem; }
        .hub-insight-title { font-size: .58rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: #6366f1; margin-bottom: .38rem; }
        .hub-insight-top { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; margin-bottom: .25rem; }
        .hub-insight-value { font-size: .95rem; font-weight: 800; color: #0f172a; }
        .hub-insight-meta { font-size: .67rem; color: #64748b; font-weight: 700; }
        .hub-insight-bar { height: 7px; border-radius: 999px; background: #eef2f7; border: 1px solid #dde5ef; overflow: hidden; }
        .hub-insight-fill { height: 100%; border-radius: inherit; background: linear-gradient(90deg, #4f46e5, #14b8a6); }
        .hub-insight-foot { margin-top: .34rem; font-size: .67rem; color: #475569; line-height: 1.4; }
        .hub-insight-list { display: grid; gap: .3rem; }
        .hub-insight-kpi { display: flex; justify-content: space-between; gap: .5rem; align-items: center; font-size: .7rem; padding: .24rem .3rem; background: rgba(248,250,252,.9); border:1px solid rgba(226,232,240,.95); border-radius:8px; }
        .hub-insight-kpi strong { color:#0f172a; font-weight:800; }
        .hub-insight-chip.up { color:#15803d; font-weight:800; }
        .hub-insight-chip.down { color:#b91c1c; font-weight:800; }
        .hub-insight-chip.flat { color:#475569; font-weight:800; }
        .hub-split-title { margin-top:.4rem; font-size:.56rem; font-weight:800; letter-spacing:.07em; text-transform:uppercase; color:#64748b; }
        .hub-split-list { margin-top:.3rem; display:grid; gap:.22rem; max-height:95px; overflow-y:auto; padding-right:.14rem; }
        .hub-split-row { display:flex; justify-content:space-between; gap:.45rem; font-size:.67rem; padding:.2rem .3rem; background:rgba(248,250,252,.92); border:1px solid rgba(226,232,240,.9); border-radius:7px; }

        @media (max-width: 1600px) {
            .hero-three-col {
                gap: 0.75rem;
            }
        }
        @media (max-width: 1300px) {
            .hero-three-col {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .hero-col {
                min-height: auto !important;
            }
        }
        .hero-col {
            border-radius: 16px;
            padding: 0.95rem 1rem;
            display: flex;
            flex-direction: column;
            align-self: stretch;
            min-height: 280px;
            min-width: 0;
            max-width: 100%;
        }
        .hero-col.glass-surface {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.42) 0%, rgba(255, 255, 255, 0.22) 100%);
        }
        .hero-col--welcome {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.42) 0%, rgba(245, 243, 255, 0.2) 100%);
        }
        .hero-col--metrics {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.42) 0%, rgba(240, 249, 255, 0.22) 100%);
        }
        .hero-col__title {
            font-size: 0.6rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #7c3aed;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .hero-col__title i {
            font-size: 0.65rem;
        }
        .hero-col__content {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }
        .hero-col--metrics .hero-col__content {
            gap: 0.35rem;
        }
        .hero-col--welcome .welcome-intro {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
        }
        /* Compact district analytics inside welcome column */
        .welcome-district-embed {
            margin-top: 0.75rem;
            padding: 0.75rem 0.65rem;
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(238, 242, 255, 0.35), rgba(224, 250, 248, 0.15));
        }
        .welcome-district-embed__head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 0.35rem;
            margin-bottom: 0.55rem;
        }
        .welcome-district-embed__eyebrow {
            font-size: 0.55rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #4f46e5;
        }
        .welcome-district-embed__where {
            font-size: 0.62rem;
            color: #64748b;
            font-weight: 600;
        }
        .welcome-district-embed__grid {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 0.65rem;
            align-items: stretch;
            min-height: 0;
        }
        @media (max-width: 520px) {
            .welcome-district-embed__grid {
                grid-template-columns: 1fr;
            }
        }
        .welcome-district-embed__ring {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
        }
        .welcome-district-embed__ring-meta {
            text-align: center;
            margin-top: 0.15rem;
        }
        .welcome-district-embed__pct {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.1rem;
            font-weight: 800;
            color: #0f172a;
            display: block;
            line-height: 1.1;
        }
        .welcome-district-embed__pct-label {
            font-size: 0.58rem;
            color: #64748b;
            display: block;
            margin-top: 0.1rem;
        }
        .welcome-district-embed__chart {
            display: flex;
            flex-direction: column;
            min-height: 0;
            min-width: 0;
        }
        .welcome-district-embed__chart-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 0.58rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #475569;
            margin-bottom: 0.35rem;
        }
        .welcome-district-embed__chart-hint {
            font-size: 0.55rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: none;
            letter-spacing: 0;
        }
        .welcome-district-chart-wrap {
            position: relative;
            flex: 1;
            min-height: 118px;
            max-height: 140px;
        }
        .welcome-district-chart-wrap canvas {
            position: absolute;
            inset: 0;
            width: 100% !important;
            height: 100% !important;
        }
        .welcome-district-embed__stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.4rem;
            margin-top: 0.55rem;
            padding-top: 0.55rem;
            border-top: 1px dashed rgba(148, 163, 184, 0.45);
        }
        @media (max-width: 520px) {
            .welcome-district-embed__stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        .welcome-d-stat {
            background: rgba(255, 255, 255, 0.75);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 10px;
            padding: 0.35rem 0.45rem;
            text-align: center;
        }
        .welcome-d-stat__l {
            display: block;
            font-size: 0.52rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
        }
        .welcome-d-stat__v {
            display: block;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 800;
            color: #0f172a;
            margin-top: 0.15rem;
        }
        .welcome-district-embed__referrers {
            margin-top: 0.55rem;
            padding-top: 0.55rem;
            border-top: 1px dashed rgba(148, 163, 184, 0.45);
            min-width: 0;
        }
        .welcome-district-embed__referrers-hint {
            margin: 0 0 0.4rem;
            font-size: 0.55rem;
            line-height: 1.35;
            color: #94a3b8;
        }
        .welcome-d-ref-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.28rem;
            max-height: 11rem;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        .welcome-d-ref-list__row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto auto;
            align-items: center;
            gap: 0.35rem 0.5rem;
            font-size: 0.62rem;
            padding: 0.28rem 0.4rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(226, 232, 240, 0.85);
        }
        .welcome-d-ref-list__row--you {
            border-color: rgba(99, 102, 241, 0.45);
            background: rgba(238, 242, 255, 0.85);
        }
        .welcome-d-ref-list__name {
            font-weight: 600;
            color: #0f172a;
            min-width: 0;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            flex-wrap: nowrap;
            overflow: hidden;
        }
        .welcome-d-ref-list__avatar {
            width: 1.05rem;
            height: 1.05rem;
            border-radius: 999px;
            flex-shrink: 0;
            object-fit: cover;
            border: 1px solid rgba(148, 163, 184, 0.4);
            background: #e2e8f0;
        }
        .welcome-d-ref-list__avatar-fallback {
            width: 1.05rem;
            height: 1.05rem;
            border-radius: 999px;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.5rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            color: #ffffff;
            background: linear-gradient(135deg, #6366f1, #14b8a6);
            border: 1px solid rgba(99, 102, 241, 0.35);
        }
        .welcome-d-ref-list__name-text {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .welcome-d-ref-list__you {
            flex-shrink: 0;
            font-size: 0.5rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #4f46e5;
            padding: 0.1rem 0.28rem;
            border-radius: 4px;
            background: rgba(99, 102, 241, 0.12);
        }
        .welcome-d-ref-list__pct {
            font-variant-numeric: tabular-nums;
            color: #64748b;
            font-weight: 600;
            text-align: right;
        }
        .welcome-d-ref-list__cnt {
            font-family: 'DM Sans', sans-serif;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #0f172a;
            text-align: right;
            min-width: 2ch;
        }
        .welcome-district-embed__mix {
            margin-top: 0.5rem;
        }
        .welcome-district-embed__mix-title {
            font-size: 0.52rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            display: block;
            margin-bottom: 0.35rem;
        }
        .welcome-d-stage-row {
            display: grid;
            grid-template-columns: 1.1rem 1fr 2rem;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.62rem;
            margin-bottom: 0.28rem;
        }
        .welcome-d-stage-row:last-child {
            margin-bottom: 0;
        }
        .welcome-d-stage-row__l {
            font-weight: 800;
            color: #94a3b8;
            text-align: center;
        }
        .welcome-d-stage-row__t {
            height: 8px;
            border-radius: 999px;
            background: rgba(241, 245, 249, 0.95);
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.85);
        }
        .welcome-d-stage-row__f {
            height: 100%;
            border-radius: inherit;
            min-width: 0;
        }
        .welcome-d-stage-row__f--seed {
            background: linear-gradient(90deg, #facc15, #ea580c);
        }
        .welcome-d-stage-row__f--early {
            background: linear-gradient(90deg, #60a5fa, #6366f1);
        }
        .welcome-d-stage-row__f--growth {
            background: linear-gradient(90deg, #34d399, #14b8a6);
        }
        .welcome-d-stage-row__p {
            font-weight: 800;
            color: #0f172a;
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-size: 0.62rem;
        }
        .welcome-district-embed__note {
            margin: 0.45rem 0 0;
            font-size: 0.55rem;
            line-height: 1.35;
            color: #94a3b8;
        }

        /* Bento quick insights + predictive + top category */
        .staff-bento {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.45rem;
            margin-top: 0.65rem;
        }
        .staff-bento__span2 {
            grid-column: 1 / -1;
        }
        .bento-tile {
            border-radius: 12px;
            padding: 0.45rem 0.5rem 0.5rem;
            min-height: 3.4rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.2rem;
            position: relative;
            overflow: hidden;
        }
        .bento-tile__top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.35rem;
        }
        .bento-tile__icon {
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            color: #4f46e5;
            background: rgba(99, 102, 241, 0.12);
        }
        .bento-tile__label {
            font-size: 0.52rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
        }
        .bento-tile__value-row {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 0.3rem;
        }
        .bento-tile__value {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.15rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }
        .metric-glow {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
            box-shadow: 0 0 10px currentColor;
        }
        .metric-glow--up { color: #22c55e; background: #22c55e; }
        .metric-glow--down { color: #f43f5e; background: #f43f5e; }
        .metric-glow--neutral { color: #94a3b8; background: #94a3b8; box-shadow: 0 0 8px rgba(148, 163, 184, 0.6); }
        .trend-pill {
            font-size: 0.52rem;
            font-weight: 800;
            padding: 0.12rem 0.38rem;
            border-radius: 999px;
            line-height: 1.2;
            letter-spacing: 0.02em;
        }
        .trend-pill--up {
            color: #15803d;
            background: rgba(34, 197, 94, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.35);
        }
        .trend-pill--down {
            color: #be123c;
            background: rgba(244, 63, 94, 0.16);
            border: 1px solid rgba(244, 63, 94, 0.35);
        }
        .trend-pill--flat {
            color: #64748b;
            background: rgba(148, 163, 184, 0.15);
            border: 1px solid rgba(148, 163, 184, 0.3);
        }
        .predictive-widget {
            border-radius: 14px;
            padding: 0.6rem 0.65rem;
            background: linear-gradient(120deg, rgba(99, 102, 241, 0.14), rgba(45, 212, 191, 0.1));
        }
        .predictive-widget__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.35rem;
        }
        .predictive-widget__title {
            font-size: 0.58rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #4338ca;
        }
        .predictive-widget__sub {
            font-size: 0.58rem;
            color: #64748b;
            line-height: 1.35;
            margin: 0 0 0.35rem;
        }
        .predictive-widget__nums {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            align-items: center;
        }
        .predictive-widget__big {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
        }
        .top-cat-card {
            border-radius: 14px;
            padding: 0.55rem 0.6rem;
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: background 0.3s ease;
        }
        .top-cat-card__row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .top-cat-card__name {
            font-size: 0.78rem;
            font-weight: 800;
            color: #0f172a;
        }
        .top-cat-card__meta {
            font-size: 0.58rem;
            color: rgba(15, 23, 42, 0.75);
            margin-top: 0.15rem;
        }
        
        /* Welcome Column Specific */
        .welcome-intro h2 {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.15rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 0.5rem;
            line-height: 1.2;
        }
        .welcome-intro p {
            font-size: 0.7rem;
            color: #64748b;
            line-height: 1.5;
            margin-bottom: 0.85rem;
        }
        .welcome-intro strong {
            color: #0f172a;
            font-weight: 700;
        }
        .welcome-meta-pills {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .welcome-meta-pill {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.65rem;
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(167, 139, 250, 0.2);
            border-radius: 8px;
            font-size: 0.65rem;
            color: #475569;
        }
        .welcome-meta-pill i {
            color: #7c3aed;
            font-size: 0.75rem;
        }
        
        /* Welcome Analytics */
        .welcome-analytics {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(167, 139, 250, 0.15);
        }
        .welcome-analytics__title {
            font-size: 0.6rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #7c3aed;
            margin-bottom: 0.65rem;
        }
        .welcome-stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
        }
        .welcome-stat-card {
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(167, 139, 250, 0.15);
            border-radius: 8px;
            padding: 0.6rem 0.75rem;
            transition: all 0.2s ease;
        }
        .welcome-stat-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.1);
            border-color: rgba(167, 139, 250, 0.3);
        }
        .welcome-stat-card__label {
            font-size: 0.58rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .welcome-stat-card__value {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        .welcome-stat-card__meta {
            font-size: 0.55rem;
            color: #94a3b8;
        }
        .welcome-stat-card--positive .welcome-stat-card__value {
            color: #059669;
        }
        .welcome-stat-card--negative .welcome-stat-card__value {
            color: #dc2626;
        }
        .welcome-stat-card--neutral .welcome-stat-card__value {
            color: #7c3aed;
        }
        
        /* District performance — curved glass panel */
        .district-curve-panel {
            position: relative;
            margin-bottom: 1.5rem;
            border-radius: 28px;
            overflow: hidden;
            background: linear-gradient(145deg,
                rgba(255, 255, 255, 0.95) 0%,
                rgba(224, 242, 254, 0.55) 38%,
                rgba(237, 233, 254, 0.65) 100%);
            border: 1px solid rgba(167, 139, 250, 0.22);
            box-shadow:
                0 18px 40px -18px rgba(15, 23, 42, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
        }
        .district-curve-panel__waves {
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 72px;
            pointer-events: none;
            opacity: 0.85;
        }
        .district-curve-panel__waves svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .district-curve-panel__body {
            position: relative;
            z-index: 1;
            padding: 1.15rem 1.35rem 1.35rem;
        }
        .district-curve-panel__head {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.1rem;
        }
        .district-curve-panel__eyebrow {
            font-size: 0.58rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #6366f1;
            margin: 0 0 0.35rem;
        }
        .district-curve-panel__title {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            line-height: 1.2;
        }
        .district-curve-panel__sub {
            margin: 0.35rem 0 0;
            font-size: 0.78rem;
            color: #64748b;
            max-width: 36rem;
            line-height: 1.45;
        }
        .district-curve-panel__badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.75rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            color: #3730a3;
            background: rgba(255, 255, 255, 0.82);
            border: 1px solid rgba(99, 102, 241, 0.28);
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.1);
        }
        .district-curve-panel__grid {
            display: grid;
            grid-template-columns: minmax(12rem, 1fr) minmax(14rem, 1.35fr) minmax(12rem, 1fr);
            gap: 1.1rem;
            align-items: stretch;
        }
        @media (max-width: 1200px) {
            .district-curve-panel__grid {
                grid-template-columns: 1fr 1fr;
            }
            .district-curve-panel__col--chart {
                grid-column: 1 / -1;
                min-height: 200px;
            }
        }
        @media (max-width: 700px) {
            .district-curve-panel__grid {
                grid-template-columns: 1fr;
            }
        }
        .district-curve-panel__col {
            background: rgba(255, 255, 255, 0.62);
            border-radius: 22px;
            border: 1px solid rgba(255, 255, 255, 0.9);
            padding: 1rem 1.05rem;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95);
        }
        .district-curve-panel__col--chart {
            min-height: 210px;
            display: flex;
            flex-direction: column;
        }
        .district-curve-panel__col--chart .district-chart-canvas-wrap {
            flex: 1;
            min-height: 170px;
            position: relative;
        }
        .district-ring-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            text-align: center;
            padding: 0.35rem 0;
        }
        .district-ring {
            width: 132px;
            height: 132px;
            transform: rotate(-90deg);
        }
        .district-ring__bg {
            fill: none;
            stroke: rgba(148, 163, 184, 0.25);
            stroke-width: 10;
        }
        .district-ring__progress {
            fill: none;
            stroke: url(#districtRingGrad);
            stroke-width: 10;
            stroke-linecap: round;
            stroke-dasharray: 339.292;
            transition: stroke-dashoffset 0.6s ease;
        }
        .district-ring--compact {
            width: 92px;
            height: 92px;
        }
        circle.district-ring__progress--welcome {
            stroke: url(#districtRingGradWelcome);
        }
        .district-ring-meta {
            margin-top: -0.25rem;
        }
        .district-ring-meta__big {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.65rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }
        .district-ring-meta__small {
            font-size: 0.68rem;
            color: #64748b;
            margin-top: 0.3rem;
        }
        .district-chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.65rem;
            justify-content: center;
        }
        .district-chip {
            border-radius: 999px;
            padding: 0.3rem 0.55rem;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.03em;
        }
        .district-chip--seed { background: rgba(250, 204, 21, 0.22); color: #a16207; }
        .district-chip--early { background: rgba(59, 130, 246, 0.18); color: #1d4ed8; }
        .district-chip--growth { background: rgba(16, 185, 129, 0.2); color: #047857; }
        .district-stage-bars {
            margin-top: 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .district-stage-bar {
            display: grid;
            grid-template-columns: 4.5rem 1fr 2.2rem;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.68rem;
        }
        .district-stage-bar__label {
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .district-stage-bar__track {
            height: 10px;
            border-radius: 999px;
            background: rgba(241, 245, 249, 0.95);
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.9);
        }
        .district-stage-bar__fill {
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #818cf8, #34d399);
            transition: width 0.5s ease;
        }
        .district-stage-bar__fill--seed {
            background: linear-gradient(90deg, #facc15, #f97316);
        }
        .district-stage-bar__fill--early {
            background: linear-gradient(90deg, #60a5fa, #6366f1);
        }
        .district-stage-bar__fill--growth {
            background: linear-gradient(90deg, #34d399, #14b8a6);
        }
        .district-stage-bar__pct {
            text-align: right;
            font-weight: 800;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .district-compare-card {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .district-compare-card__label {
            font-size: 0.58rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
        }
        .district-compare-card__row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: #334155;
        }
        .district-compare-card__row strong {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.05rem;
            color: #0f172a;
        }
        .district-footnote {
            font-size: 0.68rem;
            color: #64748b;
            line-height: 1.45;
            margin: 1rem 0 0;
            padding-top: 0.85rem;
            border-top: 1px dashed rgba(148, 163, 184, 0.45);
        }
        
        @media (max-width: 900px) {
            .dashboard-intro {
                padding: 1.35rem;
                border-radius: 26px;
            }
            .dashboard-highlight-card {
                width: 100%;
            }
        }

        /* =============================================
           COGNIFY DESIGN OVERRIDES — District Staff
           ============================================= */
        .admin-app-body--staff-premium { background: #eef0f5 !important; }
        .admin-app-body--staff-premium .admin-main { padding: 0.85rem clamp(0.75rem, 2vw, 1.5rem) 2rem !important; }

        /* Ticker strip */
        .admin-app-body--staff-premium .sad-unified-strip {
            background: linear-gradient(120deg, #00897b 0%, #26a69a 50%, #4db6ac 100%) !important;
            border-radius: 12px;
            margin-bottom: 1rem;
            box-shadow: 0 6px 20px rgba(38, 166, 154, 0.2);
        }

        /* Cards — Cognify card look */
        .admin-app-body--staff-premium .sad-card {
            background: #ffffff !important;
            border: none !important;
            border-radius: 20px !important;
            box-shadow: 0 2px 20px rgba(0,0,0,0.06), 0 1px 4px rgba(0,0,0,0.04) !important;
        }
        .admin-app-body--staff-premium .sad-card:hover {
            box-shadow: 0 8px 32px rgba(0,0,0,0.10) !important;
        }

        /* KPI strip */
        .admin-app-body--staff-premium .sad-kpi {
            background: #ffffff !important;
            border: none !important;
            border-radius: 16px !important;
            box-shadow: 0 2px 16px rgba(0,0,0,0.06) !important;
        }
        .admin-app-body--staff-premium .sad-kpi:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 28px rgba(0,0,0,0.10) !important;
        }

        /* Navigation tabs — pill style */
        .admin-app-body--staff-premium .sad-nav {
            background: #ffffff !important;
            border: none !important;
            border-radius: 999px !important;
            box-shadow: 0 2px 16px rgba(0,0,0,0.06) !important;
            padding: 0.3rem !important;
            width: fit-content;
        }
        .admin-app-body--staff-premium .sad-nav__btn.is-active {
            background: #1c1c1e !important;
            color: #ffffff !important;
            border-radius: 999px !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2) !important;
        }

        /* Progress bars */
        .admin-app-body--staff-premium .sad-progress-track { border-radius: 999px !important; background: #f2f2f7 !important; }
        .admin-app-body--staff-premium .sad-progress-fill { border-radius: 999px !important; }

        /* Dashboard intro card */
        .admin-app-body--staff-premium .dashboard-intro {
            background: #ffffff !important;
            border: none !important;
            border-radius: 20px !important;
            box-shadow: 0 2px 20px rgba(0,0,0,0.06) !important;
        }

        /* Quick dock */
        .admin-app-body--staff-premium .sad-dock {
            background: #ffffff !important;
            border: none !important;
            border-radius: 20px !important;
            box-shadow: 0 2px 20px rgba(0,0,0,0.06) !important;
        }
        .admin-app-body--staff-premium .sad-dock__link {
            border-radius: 12px !important;
        }
        .admin-app-body--staff-premium .sad-dock__link:hover {
            transform: translateY(-1px);
            background: #e0f2f1 !important;
            border-color: #80cbc4 !important;
        }

        /* Alerts */
        .admin-app-body--staff-premium .sad-alert { border-radius: 999px !important; }

        /* Masthead */
        .admin-app-body--staff-premium .sad-masthead {
            border: none !important;
            border-top: none !important;
            border-radius: 20px !important;
            box-shadow: 0 2px 20px rgba(0,0,0,0.06) !important;
        }
    </style>
</head>
<body class="admin-app-body admin-app-body--dashboard admin-app-body--dash-unified admin-app-body--staff-premium admin-app-body--state-theme-{{ $dashboardTheme ?? 'revamp' }}">
    @include('partials.admin-topbar')
    <main class="admin-main">
    @include('partials.flash-profile-photo-reminder')
    @include('partials.staff-daily-check-in-reminder')

    @unless (isset($cfaTotal))
        <div class="admin-page-head">
            <h1>Welcome, {{ auth()->user()->name }}</h1>
            <p class="admin-page-meta"><span class="pill">District staff</span></p>
        </div>
        <div class="staff-info-card">
            <p>Target and staff administration is handled by the state admin. Use the referral link from your administrator to share the CFA application form with applicants.</p>
            <p>If you need access to admin screens, contact your state admin.</p>
            <form method="post" action="{{ route('logout') }}" class="admin-topbar__logout">
                @csrf
                <button type="submit">Log out</button>
            </form>
        </div>
    @else
        @php
            $fyLabel = $activeFy?->name ?? 'FY';
            $phaseLabel = $phase3FloorDateLabel ?? '01 Apr 2026';
            $insightsScopeLabel = ($staff->district?->name ?? 'District').' district';
            $savingsTotalThisFy = (float) ($estimatedSavings['total_this_fy'] ?? 0);
        @endphp

        <header class="sad-unified-strip" aria-label="Dashboard context">
            <div class="sad-unified-strip__left">
                <h1 class="sad-unified-strip__title">Welcome, {{ $staff->name }}</h1>
                <p class="sad-unified-strip__sub">
                    {{ $staff->district?->name ?? 'District' }}
                    @if ($staff->hub?->name)
                        · {{ $staff->hub->name }}
                    @endif
                    @if ($staff->designationRecord?->name)
                        · {{ $staff->designationRecord->name }}
                    @endif
                    · from {{ $phaseLabel }}
                </p>
            </div>
            <div class="sad-unified-strip__meta">
                <a href="{{ \App\Support\StateAdminTheme::toggleUrl(request(), $dashboardTheme ?? 'revamp') }}" class="sad-theme-toggle" title="Switch colour theme">
                    <i class="fa-solid fa-palette" aria-hidden="true"></i>
                    {{ ($dashboardTheme ?? 'revamp') === 'legacy' ? 'New theme' : 'Classic theme' }}
                </a>
                <span class="sad-badge"><i class="fa-solid fa-calendar" aria-hidden="true"></i> {{ $fyLabel }}</span>
                @if ($districtCfaTarget !== null)
                    <span class="sad-badge"><i class="fa-solid fa-bullseye" aria-hidden="true"></i> Target {{ number_format((int) $districtCfaTarget) }}</span>
                @endif
                <span class="sad-badge sad-badge--live"><i class="fa-solid fa-signal" aria-hidden="true"></i> {{ number_format((int) ($heroDistrictOnlineNow ?? 0)) }} online</span>
            </div>
        </header>

        <div class="sad">
            <nav class="sad-nav" aria-label="Dashboard sections">
                <button type="button" class="sad-nav__btn is-active" data-sad-tab="overview">
                    <i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Overview
                </button>
                <button type="button" class="sad-nav__btn" data-sad-tab="insights">
                    <i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Insights
                </button>
                <button type="button" class="sad-nav__btn" data-sad-tab="activity">
                    <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Activity &amp; charts
                </button>
            </nav>

            <section class="sad-panel is-active" data-sad-panel="overview">
        <div class="dashboard-shell">
        
        @if ($staff->district_id && $activeFy)
            @php
                $dStageTotals = ['SEED' => 0, 'EARLY' => 0, 'GROWTH' => 0];
                foreach ($districtBusinessStageMix['labels'] ?? [] as $dIdx => $dLabel) {
                    $u = strtoupper(trim((string) $dLabel));
                    if (isset($dStageTotals[$u])) {
                        $dStageTotals[$u] = (int) ($districtBusinessStageMix['values'][$dIdx] ?? 0);
                    }
                }
                $dStageSum = array_sum($dStageTotals);
                $dStagePct = [
                    'SEED' => $dStageSum > 0 ? (int) round(($dStageTotals['SEED'] / $dStageSum) * 100) : 0,
                    'EARLY' => $dStageSum > 0 ? (int) round(($dStageTotals['EARLY'] / $dStageSum) * 100) : 0,
                    'GROWTH' => $dStageSum > 0 ? (int) round(($dStageTotals['GROWTH'] / $dStageSum) * 100) : 0,
                ];
                $ringCirc = 339.292;
                $ringPct = $districtProgressPct !== null ? (int) min(100, max(0, $districtProgressPct)) : null;
                $ringOffset = $ringPct !== null ? $ringCirc * (1 - $ringPct / 100) : $ringCirc;
            @endphp
        @endif

        {{-- Two column hero --}}
        <div class="hero-three-col">
            {{-- Column 1: Welcome Section --}}
            <div class="hero-col hero-col--welcome glass-surface">
                <div class="hero-col__title">
                    <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                    District Staff Cockpit
                </div>
                <div class="hero-col__content">
                    <div class="welcome-intro">
                        <h2>Welcome back, {{ $staff->name }}</h2>
                        <p>
                            Your CFA referral activity
                            @if ($staff->district?->name)
                                · <strong>{{ $staff->district->name }}</strong>
                            @endif
                            @if ($staff->hub?->name)
                                · {{ $staff->hub->name }}
                            @endif
                            @if ($staff->designationRecord?->name)
                                · {{ $staff->designationRecord->name }}
                            @endif
                        </p>
                        <div class="welcome-meta-pills">
                            <div class="welcome-meta-pill">
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                <span><strong>Fiscal year:</strong> {{ $activeFy?->name ?? '—' }}</span>
                            </div>
                            @if ($districtCfaTarget !== null)
                                <div class="welcome-meta-pill">
                                    <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                                    <span><strong>District CFA target:</strong> {{ number_format($districtCfaTarget) }}</span>
                                </div>
                            @endif
                            <div class="welcome-meta-pill">
                                <i class="fa-solid fa-link" aria-hidden="true"></i>
                                <span><strong>Referral activity</strong> dashboard</span>
                            </div>
                        </div>

                        @php
                            $stfTodayDelta = (int) ($heroCfaTodayDelta ?? 0);
                            $stfSparkVals = $heroSparkline30['values'] ?? [];
                            $stfSparkSum = (int) array_sum($stfSparkVals);
                            $stfSparkMax = ! empty($stfSparkVals) ? max(max($stfSparkVals), 1) : 1;
                            $stfSparkW = 160;
                            $stfSparkH = 34;
                            $stfSparkPts = [];
                            $stfSparkCount = count($stfSparkVals);
                            if ($stfSparkCount > 1) {
                                foreach ($stfSparkVals as $i => $v) {
                                    $sx = round(($i / ($stfSparkCount - 1)) * $stfSparkW, 2);
                                    $sy = round($stfSparkH - (($v / $stfSparkMax) * ($stfSparkH - 4)) - 2, 2);
                                    $stfSparkPts[] = $sx . ',' . $sy;
                                }
                            }
                            $stfSparkLine = implode(' ', $stfSparkPts);
                            $stfSparkFill = $stfSparkPts ? ('0,' . $stfSparkH . ' ' . $stfSparkLine . ' ' . $stfSparkW . ',' . $stfSparkH) : '';
                            $stfSparkLastX = $stfSparkPts ? (float) explode(',', end($stfSparkPts))[0] : 0;
                            $stfSparkLastY = $stfSparkPts ? (float) explode(',', end($stfSparkPts))[1] : 0;
                            $stfHalf = (int) floor($stfSparkCount / 2);
                            $stfFirstHalf = array_sum(array_slice($stfSparkVals, 0, $stfHalf));
                            $stfSecondHalf = array_sum(array_slice($stfSparkVals, $stfHalf));
                            $stfSparkTrend = $stfFirstHalf > 0 ? (int) round((($stfSecondHalf - $stfFirstHalf) / $stfFirstHalf) * 100) : 0;
                        @endphp

                        <div class="hero-today-row">
                            <div class="hero-today hero-today--cfa">
                                <div class="hero-today__head"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i> CFA today</div>
                                <div class="hero-today__value">{{ number_format((int) ($heroCfaToday ?? 0)) }}</div>
                                @if ($stfTodayDelta > 0)
                                    <span class="hero-today__delta is-up"><i class="fa-solid fa-caret-up"></i> {{ $stfTodayDelta }} vs yest.</span>
                                @elseif ($stfTodayDelta < 0)
                                    <span class="hero-today__delta is-down"><i class="fa-solid fa-caret-down"></i> {{ abs($stfTodayDelta) }} vs yest.</span>
                                @else
                                    <span class="hero-today__delta">— same as yest.</span>
                                @endif
                            </div>
                            <div class="hero-today hero-today--mentor">
                                <div class="hero-today__head"><i class="fa-solid fa-handshake" aria-hidden="true"></i> Mentorship</div>
                                <div class="hero-today__value">{{ number_format((int) ($heroMentorshipPending ?? 0)) }}</div>
                                <span class="hero-today__delta">pending in district</span>
                                <a href="{{ route('staff.mentorship-requests.dashboard', ['status' => 'pending']) }}" style="font-size:0.62rem;font-weight:700;color:#be185d;text-decoration:none;margin-top:0.2rem">Open requests</a>
                            </div>
                            <div class="hero-today hero-today--online">
                                <div class="hero-today__head"><i class="fa-solid fa-signal" aria-hidden="true"></i> Online now</div>
                                <div class="hero-today__value">{{ number_format((int) ($heroDistrictOnlineNow ?? 0)) }}</div>
                                <span class="hero-today__delta">in your district</span>
                            </div>
                        </div>

                        @if (! empty($stfSparkLine))
                        <div class="hero-spark" title="Your daily CFA referrals · last 30 days">
                            <div class="hero-spark__left">
                                <div class="hero-spark__eyebrow">YOUR 30-DAY PULSE</div>
                                <div class="hero-spark__value">{{ number_format($stfSparkSum) }} <small>CFAs referred</small></div>
                            </div>
                            <div class="hero-spark__chart" aria-hidden="true">
                                <svg viewBox="0 0 {{ $stfSparkW }} {{ $stfSparkH }}" preserveAspectRatio="none">
                                    <defs>
                                        <linearGradient id="heroSparkGradStaff" x1="0%" y1="0%" x2="0%" y2="100%">
                                            <stop offset="0%" stop-color="#0891b2" stop-opacity="0.45"/>
                                            <stop offset="100%" stop-color="#0891b2" stop-opacity="0"/>
                                        </linearGradient>
                                    </defs>
                                    <polygon class="spark-fill" points="{{ $stfSparkFill }}"/>
                                    <polyline class="spark-line" points="{{ $stfSparkLine }}"/>
                                    <circle class="spark-dot" cx="{{ $stfSparkLastX }}" cy="{{ $stfSparkLastY }}" r="2.4"/>
                                </svg>
                            </div>
                            <div style="text-align:right;flex-shrink:0;">
                                <span class="hero-today__delta @if ($stfSparkTrend > 0) is-up @elseif ($stfSparkTrend < 0) is-down @endif" style="font-size:0.62rem;">
                                    @if ($stfSparkTrend > 0)<i class="fa-solid fa-caret-up"></i> +{{ $stfSparkTrend }}%
                                    @elseif ($stfSparkTrend < 0)<i class="fa-solid fa-caret-down"></i> {{ $stfSparkTrend }}%
                                    @else — flat @endif
                                </span>
                                <div style="font-size:0.5rem;color:#94a3b8;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;margin-top:0.15rem;">vs prev 15d</div>
                            </div>
                        </div>
                        @endif

                        @if ($staff->district_id && $activeFy)
                        <div class="welcome-district-embed glass-surface">
                            <div class="welcome-district-embed__head">
                                <span class="welcome-district-embed__eyebrow"><i class="fa-solid fa-landmark" aria-hidden="true"></i> District pulse</span>
                                <span class="welcome-district-embed__where">{{ $staff->district?->name ?? 'District' }} · {{ $activeFy->name }}</span>
                            </div>
                            <div class="welcome-district-embed__grid">
                                <div class="welcome-district-embed__ring">
                                    <svg class="district-ring district-ring--compact" viewBox="0 0 120 120" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="districtRingGradWelcome" x1="0%" y1="0%" x2="100%" y2="100%">
                                                <stop offset="0%" style="stop-color:#6366f1"/>
                                                <stop offset="100%" style="stop-color:#2dd4bf"/>
                                            </linearGradient>
                                        </defs>
                                        <circle class="district-ring__bg" cx="60" cy="60" r="54"/>
                                        <circle class="district-ring__progress district-ring__progress--welcome" cx="60" cy="60" r="54"
                                            stroke="url(#districtRingGradWelcome)"
                                            stroke-dasharray="{{ $ringCirc }}"
                                            style="stroke-dashoffset: {{ $ringOffset }}"/>
                                    </svg>
                                    <div class="welcome-district-embed__ring-meta">
                                        @if ($districtProgressPct !== null)
                                            <span class="welcome-district-embed__pct">{{ $districtProgressPct }}%</span>
                                            <span class="welcome-district-embed__pct-label">vs district target</span>
                                        @else
                                            <span class="welcome-district-embed__pct">—</span>
                                            <span class="welcome-district-embed__pct-label">Set district target</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="welcome-district-embed__chart">
                                    <div class="welcome-district-embed__chart-head">
                                        <span>14-day district intake</span>
                                        <span class="welcome-district-embed__chart-hint">All channels</span>
                                    </div>
                                    <div class="welcome-district-chart-wrap">
                                        <canvas id="districtTrendCurveChart" aria-label="District CFA per day, last 14 days"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="welcome-district-embed__stats" role="group" aria-label="District comparison">
                                <div class="welcome-d-stat">
                                    <span class="welcome-d-stat__l">District total</span>
                                    <span class="welcome-d-stat__v">{{ number_format((int) ($districtCfaTotal ?? 0)) }}</span>
                                </div>
                                @if ($districtCfaTarget !== null)
                                <div class="welcome-d-stat">
                                    <span class="welcome-d-stat__l">Target</span>
                                    <span class="welcome-d-stat__v">{{ number_format((int) $districtCfaTarget) }}</span>
                                </div>
                                @endif
                                <div class="welcome-d-stat">
                                    <span class="welcome-d-stat__l">Yours (total)</span>
                                    <span class="welcome-d-stat__v">{{ number_format($cfaTotal) }}</span>
                                </div>
                                <div class="welcome-d-stat">
                                    <span class="welcome-d-stat__l">Your share</span>
                                    <span class="welcome-d-stat__v">
                                        @if ($staffShareOfDistrictPct !== null)
                                            {{ $staffShareOfDistrictPct }}%
                                        @else
                                            —
                                        @endif
                                    </span>
                                </div>
                            </div>
                            @if (! empty($districtCfaByReferrer['rows']))
                            <div class="welcome-district-embed__referrers" aria-label="District applications by referral staff">
                                <span class="welcome-district-embed__mix-title">FY applications by referrer</span>
                                <p class="welcome-district-embed__referrers-hint">Each CFA is counted under the staff link used. This sums to district total applications.</p>
                                <ul class="welcome-d-ref-list">
                                    @foreach ($districtCfaByReferrer['rows'] as $refRow)
                                    <li class="welcome-d-ref-list__row @if (! empty($refRow['is_you'])) welcome-d-ref-list__row--you @endif">
                                        <span class="welcome-d-ref-list__name" title="{{ $refRow['name'] }}">
                                            @if (!empty($refRow['avatar_url']))
                                                <img src="{{ $refRow['avatar_url'] }}" alt="" class="welcome-d-ref-list__avatar">
                                            @else
                                                <span class="welcome-d-ref-list__avatar-fallback">
                                                    {{ strtoupper(substr(trim((string) $refRow['name']), 0, 1)) ?: '?' }}
                                                </span>
                                            @endif
                                            <span class="welcome-d-ref-list__name-text">{{ $refRow['name'] }}</span>
                                            @if (! empty($refRow['is_you']))
                                                <span class="welcome-d-ref-list__you">You</span>
                                            @endif
                                        </span>
                                        <span class="welcome-d-ref-list__pct">{{ $refRow['share_pct'] }}%</span>
                                        <span class="welcome-d-ref-list__cnt">{{ number_format((int) $refRow['count']) }}</span>
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif
                            <div class="welcome-district-embed__mix">
                                <span class="welcome-district-embed__mix-title">District stage mix</span>
                                <div class="welcome-d-stage-row">
                                    <span class="welcome-d-stage-row__l">S</span>
                                    <div class="welcome-d-stage-row__t"><div class="welcome-d-stage-row__f welcome-d-stage-row__f--seed" style="width: {{ $dStagePct['SEED'] }}%;"></div></div>
                                    <span class="welcome-d-stage-row__p">{{ $dStagePct['SEED'] }}%</span>
                                </div>
                                <div class="welcome-d-stage-row">
                                    <span class="welcome-d-stage-row__l">E</span>
                                    <div class="welcome-d-stage-row__t"><div class="welcome-d-stage-row__f welcome-d-stage-row__f--early" style="width: {{ $dStagePct['EARLY'] }}%;"></div></div>
                                    <span class="welcome-d-stage-row__p">{{ $dStagePct['EARLY'] }}%</span>
                                </div>
                                <div class="welcome-d-stage-row">
                                    <span class="welcome-d-stage-row__l">G</span>
                                    <div class="welcome-d-stage-row__t"><div class="welcome-d-stage-row__f welcome-d-stage-row__f--growth" style="width: {{ $dStagePct['GROWTH'] }}%;"></div></div>
                                    <span class="welcome-d-stage-row__p">{{ $dStagePct['GROWTH'] }}%</span>
                                </div>
                            </div>
                            <p class="welcome-district-embed__note">District counts every CFA in this district for {{ $activeFy->name }}. Stage mix: sample of recent saved forms.</p>
                        </div>
                        @endif
                        
                        {{-- Bento: Quick Insights + Predictive + Top category --}}
                        <div class="welcome-analytics">
                            <div class="welcome-analytics__title">
                                <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Quick Insights
                            </div>
                            <div class="staff-bento">
                                <div class="bento-tile glass-surface">
                                    <div class="bento-tile__top">
                                        <span class="bento-tile__icon" title="Last 7 days"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
                                        @if ($velocityChangePct !== null)
                                            <span class="trend-pill {{ ($velocityChangePct ?? 0) > 0 ? 'trend-pill--up' : (($velocityChangePct ?? 0) < 0 ? 'trend-pill--down' : 'trend-pill--flat') }}">
                                                {{ ($velocityChangePct ?? 0) >= 0 ? '↑' : '↓' }} {{ abs((int) $velocityChangePct) }}%
                                            </span>
                                        @endif
                                    </div>
                                    <span class="bento-tile__label">Last 7 days</span>
                                    <div class="bento-tile__value-row">
                                        <span class="bento-tile__value">{{ number_format($recent7 ?? 0) }}</span>
                                    </div>
                                </div>
                                <div class="bento-tile glass-surface">
                                    <div class="bento-tile__top">
                                        <span class="bento-tile__icon" title="Velocity"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
                                        <span class="metric-glow {{ ($velocityChangePct ?? 0) >= 0 ? 'metric-glow--up' : 'metric-glow--down' }}" aria-hidden="true"></span>
                                    </div>
                                    <span class="bento-tile__label">Velocity</span>
                                    <div class="bento-tile__value-row">
                                        <span class="bento-tile__value">
                                            @if ($velocityChangePct !== null)
                                                {{ ($velocityChangePct ?? 0) >= 0 ? '+' : '' }}{{ $velocityChangePct }}%
                                            @else
                                                —
                                            @endif
                                        </span>
                                        @if ($velocityChangePct !== null)
                                            <span class="trend-pill {{ ($velocityChangePct ?? 0) >= 0 ? 'trend-pill--up' : 'trend-pill--down' }}">WoW</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="bento-tile glass-surface">
                                    <div class="bento-tile__top">
                                        <span class="bento-tile__icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span>
                                        @if ($monthOverMonthTrendPct !== null)
                                            <span class="trend-pill {{ $monthOverMonthTrendPct > 0 ? 'trend-pill--up' : ($monthOverMonthTrendPct < 0 ? 'trend-pill--down' : 'trend-pill--flat') }}">
                                                {{ $monthOverMonthTrendPct >= 0 ? '↑' : '↓' }} {{ abs((int) $monthOverMonthTrendPct) }}%
                                            </span>
                                        @endif
                                    </div>
                                    <span class="bento-tile__label">This month</span>
                                    <div class="bento-tile__value-row">
                                        <span class="bento-tile__value">{{ number_format($cfaThisMonth ?? 0) }}</span>
                                    </div>
                                </div>
                                <div class="bento-tile glass-surface">
                                    <div class="bento-tile__top">
                                        <span class="bento-tile__icon"><i class="fa-solid fa-fire-flame-curved" aria-hidden="true"></i></span>
                                        @if (($submissionStreakDays ?? 0) > 0)
                                            <span class="trend-pill trend-pill--up">On</span>
                                        @else
                                            <span class="metric-glow metric-glow--neutral" aria-hidden="true"></span>
                                        @endif
                                    </div>
                                    <span class="bento-tile__label">Active streak</span>
                                    <div class="bento-tile__value-row">
                                        <span class="bento-tile__value">{{ $submissionStreakDays ?? 0 }}</span>
                                        <span class="trend-pill trend-pill--flat">days</span>
                                    </div>
                                </div>

                                <div class="staff-bento__span2 predictive-widget glass-surface">
                                    <div class="predictive-widget__head">
                                        <span class="predictive-widget__title"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Predictive analysis</span>
                                        <span class="trend-pill trend-pill--up">Next 7 days</span>
                                    </div>
                                    <p class="predictive-widget__sub">
                                        Projected applications use your last 7-day pace, adjusted by current velocity. The main chart below shows this as a dashed continuation.
                                    </p>
                                    <div class="predictive-widget__nums">
                                        <span class="predictive-widget__big">{{ number_format((int) ($cfaTrendForecast['projection_sum'] ?? 0)) }}</span>
                                        <span class="trend-pill trend-pill--flat">est. total referrals</span>
                                    </div>
                                </div>

                                @if ($topBusinessCategory)
                                    <div class="staff-bento__span2 top-cat-card glass-surface" style="background: linear-gradient(125deg, hsla({{ $topBusinessCategory['hue'] }}, 85%, 92%, 0.85), hsla({{ ($topBusinessCategory['hue'] + 40) % 360 }}, 70%, 88%, 0.55));">
                                        <div class="top-cat-card__row">
                                            <div>
                                                <div class="bento-tile__label" style="margin-bottom:0.15rem;">Top business category</div>
                                                <div class="top-cat-card__name">{{ $topBusinessCategory['label'] }}</div>
                                                <div class="top-cat-card__meta">{{ number_format($topBusinessCategory['count']) }} apps · {{ $topBusinessCategory['share_pct'] }}% of your mix</div>
                                            </div>
                                            <span class="trend-pill trend-pill--up">#1</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Column 2: Total Applications + Stage Bifurcation --}}
            <div class="hero-col hero-col--metrics glass-surface">
                @php
                    $stageTotals = ['SEED' => 0, 'EARLY' => 0, 'GROWTH' => 0];
                    $stageTargets = ['SEED' => 30, 'EARLY' => 60, 'GROWTH' => 10];
                    
                    foreach ($businessStageMix['labels'] as $idx => $label) {
                        $upperLabel = strtoupper(trim($label));
                        if (isset($stageTotals[$upperLabel])) {
                            $stageTotals[$upperLabel] = $businessStageMix['values'][$idx] ?? 0;
                        }
                    }
                    
                    $totalApps = array_sum($stageTotals);
                    $stagePercentages = [];
                    $stageGaps = [];
                    
                    foreach ($stageTotals as $stage => $count) {
                        $stagePercentages[$stage] = $totalApps > 0 ? round(($count / $totalApps) * 100) : 0;
                        $stageGaps[$stage] = $stagePercentages[$stage] - $stageTargets[$stage];
                    }
                @endphp
                
                <div class="hero-col__title">
                    <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                    Applications & Stage Mix
                </div>
                <div class="hero-col__content">
                    <div class="highlight-card__header">
                        <div class="label">Applications this FY</div>
                        <div class="label-time"><i class="fa-regular fa-clock"></i> {{ now()->setTimezone('Asia/Kolkata')->format('d M, h:i A') }} IST</div>
                    </div>
                    
                    <div class="apps-highlight apps-highlight--with-stages">
                        <div class="apps-highlight__main">
                            <div class="apps-highlight__number">{{ number_format($cfaThisFy) }}</div>
                            <div class="apps-highlight__label">Total Applications</div>
                        </div>
                        @if ($staffAnnualTarget !== null && (int) $staffAnnualTarget > 0)
                            @php
                                $targetProgress = round(($cfaThisFy / $staffAnnualTarget) * 100);
                            @endphp
                            <div class="apps-highlight__progress">
                                <div class="progress-bar-wrapper">
                                    <div class="progress-bar-fill" style="width: {{ min($targetProgress, 100) }}%;">
                                        <span class="progress-bar-label">{{ $targetProgress }}%</span>
                                    </div>
                                </div>
                                <div class="progress-bar-meta">
                                    {{ number_format($cfaThisFy) }} of {{ number_format($staffAnnualTarget) }} target
                                </div>
                            </div>
                        @else
                            <div class="apps-highlight__sub">Keep sharing your form link this cycle.</div>
                        @endif

                        <div class="apps-stage-bridge" aria-hidden="true">
                            <span class="apps-stage-bridge__line"></span>
                            <span class="apps-stage-bridge__label">Bifurcation of these {{ number_format($cfaThisFy) }} applications</span>
                            <span class="apps-stage-bridge__line"></span>
                        </div>

                        <div class="stage-mix-compact stage-mix-compact--inline">
                            <div class="stage-mix-compact__title">
                                <span>STAGE MIX</span>
                                <span class="stage-mix-compact__target">Target {{ $stageTargets['EARLY'] }} / {{ $stageTargets['SEED'] }} / {{ $stageTargets['GROWTH'] }}</span>
                            </div>

                            <svg class="stage-arrows" viewBox="0 0 400 100" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="arrowGradient1" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" style="stop-color:#a78bfa;stop-opacity:0.6" />
                                        <stop offset="100%" style="stop-color:#fbbf24;stop-opacity:0.8" />
                                    </linearGradient>
                                    <linearGradient id="arrowGradient2" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" style="stop-color:#a78bfa;stop-opacity:0.6" />
                                        <stop offset="100%" style="stop-color:#60a5fa;stop-opacity:0.8" />
                                    </linearGradient>
                                    <linearGradient id="arrowGradient3" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" style="stop-color:#a78bfa;stop-opacity:0.6" />
                                        <stop offset="100%" style="stop-color:#34d399;stop-opacity:0.8" />
                                    </linearGradient>
                                </defs>
                                <path d="M 200 20 Q 100 40, 80 80" stroke="url(#arrowGradient1)" stroke-width="2.5" fill="none" stroke-dasharray="5,3" opacity="0.7"/>
                                <path d="M 200 20 L 200 80" stroke="url(#arrowGradient2)" stroke-width="3" fill="none" stroke-dasharray="5,3" opacity="0.7"/>
                                <path d="M 200 20 Q 300 40, 320 80" stroke="url(#arrowGradient3)" stroke-width="2.5" fill="none" stroke-dasharray="5,3" opacity="0.7"/>
                            </svg>

                            <div class="stage-pills-grid">
                                <div class="stage-pill-compact stage-pill-compact--seed">
                                    <div class="stage-pill-compact__label">SEED</div>
                                    <div class="stage-pill-compact__value">{{ $stagePercentages['SEED'] }}%</div>
                                    <div class="stage-pill-compact__meta">Target {{ $stageTargets['SEED'] }}% · {{ $stageTotals['SEED'] }}</div>
                                    <div class="stage-pill-compact__gap stage-pill-compact__gap--{{ $stageGaps['SEED'] >= 0 ? 'positive' : 'negative' }}">
                                        Gap {{ $stageGaps['SEED'] > 0 ? '+' : '' }}{{ $stageGaps['SEED'] }}%
                                    </div>
                                </div>

                                <div class="stage-pill-compact stage-pill-compact--early stage-pill-compact--large">
                                    <div class="stage-pill-compact__label">EARLY</div>
                                    <div class="stage-pill-compact__value">{{ $stagePercentages['EARLY'] }}%</div>
                                    <div class="stage-pill-compact__meta">Target {{ $stageTargets['EARLY'] }}% · {{ $stageTotals['EARLY'] }}</div>
                                    <div class="stage-pill-compact__gap stage-pill-compact__gap--{{ $stageGaps['EARLY'] >= 0 ? 'positive' : 'negative' }}">
                                        Gap {{ $stageGaps['EARLY'] > 0 ? '+' : '' }}{{ $stageGaps['EARLY'] }}%
                                    </div>
                                </div>

                                <div class="stage-pill-compact stage-pill-compact--growth">
                                    <div class="stage-pill-compact__label">GROWTH</div>
                                    <div class="stage-pill-compact__value">{{ $stagePercentages['GROWTH'] }}%</div>
                                    <div class="stage-pill-compact__meta">Target {{ $stageTargets['GROWTH'] }}% · {{ $stageTotals['GROWTH'] }}</div>
                                    <div class="stage-pill-compact__gap stage-pill-compact__gap--{{ $stageGaps['GROWTH'] >= 0 ? 'positive' : 'negative' }}">
                                        Gap {{ $stageGaps['GROWTH'] > 0 ? '+' : '' }}{{ $stageGaps['GROWTH'] }}%
                                    </div>
                                </div>
                            </div>

                            <div class="stage-insight-compact">
                                @php
                                    $mostDeficient = null;
                                    $maxDeficit = 0;
                                    foreach ($stageGaps as $stage => $gap) {
                                        if ($gap < $maxDeficit) {
                                            $maxDeficit = $gap;
                                            $mostDeficient = $stage;
                                        }
                                    }
                                @endphp
                                @if ($totalApps === 0)
                                    Start collecting applications to see stage distribution.
                                @elseif ($mostDeficient)
                                    <strong>{{ ucfirst(strtolower($mostDeficient)) }}</strong> is short by {{ abs($stageGaps[$mostDeficient]) }}%.
                                @endif
                                Maintain mix close to <strong>Early {{ $stageTargets['EARLY'] }}%</strong> · <strong>Seed {{ $stageTargets['SEED'] }}%</strong> · <strong>Growth {{ $stageTargets['GROWTH'] }}%</strong>.
                            </div>
                        </div>
                    </div>

                    {{-- Business categories: ranked leaderboard (bar width = share of your mix) --}}
                    <div class="business-mix-compact">
                        <div class="business-mix-compact__header">
                            <div class="business-mix-compact__title">Business categories</div>
                            <div class="business-mix-compact__meta">Ranked mix · share of your referral applications</div>
                        </div>
                        <div class="business-mix-compact__chart">
                            @if (count($businessMix['labels']) === 0)
                                <div class="no-data-message">
                                    <i class="fa-solid fa-layer-group"></i>
                                    <p>No category data yet</p>
                                </div>
                            @else
                                @php
                                    $bizMixTotal = (int) array_sum($businessMix['values']);
                                @endphp
                                <div class="biz-cat-lb" role="list" aria-label="Business category mix">
                                    @foreach ($businessMix['labels'] as $idx => $label)
                                        @php
                                            $bizV = (int) ($businessMix['values'][$idx] ?? 0);
                                            $bizPct = $bizMixTotal > 0 ? (int) round(100 * $bizV / $bizMixTotal) : 0;
                                            $bizCol = $businessMix['colors'][$idx] ?? '#6366f1';
                                        @endphp
                                        <div
                                            class="biz-cat-lb__row"
                                            role="listitem"
                                            style="--biz-color: {{ $bizCol }}; --biz-pct: {{ $bizPct }}%; --biz-delay: {{ $idx * 0.055 }}s;"
                                        >
                                            <div class="biz-cat-lb__rank" aria-hidden="true">#{{ $idx + 1 }}</div>
                                            <div class="biz-cat-lb__main">
                                                <div class="biz-cat-lb__label-row">
                                                    <span class="biz-cat-lb__name" title="{{ $label }}">{{ $label }}</span>
                                                    <span class="biz-cat-lb__nums">
                                                        <span class="biz-cat-lb__pct">{{ $bizPct }}%</span>
                                                        <span class="biz-cat-lb__count">{{ number_format($bizV) }}</span>
                                                    </span>
                                                </div>
                                                <div class="biz-cat-lb__track" aria-hidden="true">
                                                    <div class="biz-cat-lb__fill"></div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>

        <div class="dashboard-intro" style="display: none;">
            {{-- Old code hidden - keeping for reference --}}
            <div class="dashboard-intro__content">
                <div class="dashboard-intro__eyebrow">
                    <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                    District staff cockpit
                </div>
                <h2>Welcome back, {{ $staff->name }}</h2>
                <p>
                    Your CFA referral activity
                    @if ($staff->district?->name)
                        · <strong>{{ $staff->district->name }}</strong>
                    @endif
                    @if ($staff->hub?->name)
                        · {{ $staff->hub->name }}
                    @endif
                    @if ($staff->designationRecord?->name)
                        · {{ $staff->designationRecord->name }}
                    @endif
                    <br>
                    Fiscal year: <strong>{{ $activeFy?->name ?? '—' }}</strong>
                    @if ($districtCfaTarget !== null)
                        · District CFA target: <strong>{{ number_format($districtCfaTarget) }}</strong>
                    @endif
                </p>
                <div class="dashboard-meta-row">
                    <span class="dashboard-meta-pill">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        FY {{ $activeFy?->name ?? '—' }}
                    </span>
                    @if ($districtCfaTarget !== null)
                        <span class="dashboard-meta-pill">
                            <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                            District target {{ number_format($districtCfaTarget) }}
                        </span>
                    @endif
                    <span class="dashboard-meta-pill">
                        <i class="fa-solid fa-link" aria-hidden="true"></i>
                        Referral activity dashboard
                    </span>
                </div>
            </div>
            <aside class="dashboard-highlight-card" aria-label="Quick summary">
                @php
                    $stageTotals = ['SEED' => 0, 'EARLY' => 0, 'GROWTH' => 0];
                    $stageTargets = ['SEED' => 30, 'EARLY' => 60, 'GROWTH' => 10];
                    
                    foreach ($businessStageMix['labels'] as $idx => $label) {
                        $upperLabel = strtoupper(trim($label));
                        if (isset($stageTotals[$upperLabel])) {
                            $stageTotals[$upperLabel] = $businessStageMix['values'][$idx] ?? 0;
                        }
                    }
                    
                    $totalApps = array_sum($stageTotals);
                    $stagePercentages = [];
                    $stageGaps = [];
                    
                    foreach ($stageTotals as $stage => $count) {
                        $stagePercentages[$stage] = $totalApps > 0 ? round(($count / $totalApps) * 100) : 0;
                        $stageGaps[$stage] = $stagePercentages[$stage] - $stageTargets[$stage];
                    }
                @endphp
                
                <div class="highlight-card__header">
                    <div class="label">Applications this FY</div>
                    <div class="label-time"><i class="fa-regular fa-clock"></i> {{ now()->setTimezone('Asia/Kolkata')->format('d M, h:i A') }} IST</div>
                </div>
                
                <div class="value">{{ number_format($cfaThisFy) }}</div>
                <div class="sub">Keep sharing your form link this cycle.</div>
                
                {{-- Mini bar chart visualization --}}
                <div class="mini-chart">
                    @for($i = 0; $i < 7; $i++)
                        @php
                            $height = $totalApps > 0 ? rand(20, 60) : rand(10, 30);
                        @endphp
                        <div class="mini-bar" style="height: {{ $height }}px;"></div>
                    @endfor
                </div>
                
                <div class="stage-mix-compact">
                    <div class="stage-mix-compact__title">
                        <span>STAGE MIX</span>
                        <span class="stage-mix-compact__target">Target {{ $stageTargets['EARLY'] }} / {{ $stageTargets['SEED'] }} / {{ $stageTargets['GROWTH'] }}</span>
                    </div>
                    
                    {{-- SVG Connecting Arrows --}}
                    <svg class="stage-arrows" viewBox="0 0 400 100" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="arrowGradient1" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" style="stop-color:#a78bfa;stop-opacity:0.6" />
                                <stop offset="100%" style="stop-color:#fbbf24;stop-opacity:0.8" />
                            </linearGradient>
                            <linearGradient id="arrowGradient2" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" style="stop-color:#a78bfa;stop-opacity:0.6" />
                                <stop offset="100%" style="stop-color:#60a5fa;stop-opacity:0.8" />
                            </linearGradient>
                            <linearGradient id="arrowGradient3" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" style="stop-color:#a78bfa;stop-opacity:0.6" />
                                <stop offset="100%" style="stop-color:#34d399;stop-opacity:0.8" />
                            </linearGradient>
                        </defs>
                        
                        {{-- Arrow to SEED (left) --}}
                        <path d="M 200 20 Q 100 40, 80 80" 
                              stroke="url(#arrowGradient1)" 
                              stroke-width="2.5" 
                              fill="none" 
                              stroke-dasharray="5,3"
                              opacity="0.7"/>
                        
                        {{-- Arrow to EARLY (center) --}}
                        <path d="M 200 20 L 200 80" 
                              stroke="url(#arrowGradient2)" 
                              stroke-width="3" 
                              fill="none" 
                              stroke-dasharray="5,3"
                              opacity="0.7"/>
                        
                        {{-- Arrow to GROWTH (right) --}}
                        <path d="M 200 20 Q 300 40, 320 80" 
                              stroke="url(#arrowGradient3)" 
                              stroke-width="2.5" 
                              fill="none" 
                              stroke-dasharray="5,3"
                              opacity="0.7"/>
                    </svg>
                    
                    <div class="stage-pills-grid">
                        <div class="stage-pill-compact stage-pill-compact--seed">
                            <div class="stage-pill-compact__label">SEED</div>
                            <div class="stage-pill-compact__value">{{ $stagePercentages['SEED'] }}%</div>
                            <div class="stage-pill-compact__meta">Target {{ $stageTargets['SEED'] }}% · {{ $stageTotals['SEED'] }}</div>
                            <div class="stage-pill-compact__gap stage-pill-compact__gap--{{ $stageGaps['SEED'] >= 0 ? 'positive' : 'negative' }}">
                                Gap {{ $stageGaps['SEED'] > 0 ? '+' : '' }}{{ $stageGaps['SEED'] }}%
                            </div>
                        </div>
                        
                        <div class="stage-pill-compact stage-pill-compact--early stage-pill-compact--large">
                            <div class="stage-pill-compact__label">EARLY</div>
                            <div class="stage-pill-compact__value">{{ $stagePercentages['EARLY'] }}%</div>
                            <div class="stage-pill-compact__meta">Target {{ $stageTargets['EARLY'] }}% · {{ $stageTotals['EARLY'] }}</div>
                            <div class="stage-pill-compact__gap stage-pill-compact__gap--{{ $stageGaps['EARLY'] >= 0 ? 'positive' : 'negative' }}">
                                Gap {{ $stageGaps['EARLY'] > 0 ? '+' : '' }}{{ $stageGaps['EARLY'] }}%
                            </div>
                        </div>
                        
                        <div class="stage-pill-compact stage-pill-compact--growth">
                            <div class="stage-pill-compact__label">GROWTH</div>
                            <div class="stage-pill-compact__value">{{ $stagePercentages['GROWTH'] }}%</div>
                            <div class="stage-pill-compact__meta">Target {{ $stageTargets['GROWTH'] }}% · {{ $stageTotals['GROWTH'] }}</div>
                            <div class="stage-pill-compact__gap stage-pill-compact__gap--{{ $stageGaps['GROWTH'] >= 0 ? 'positive' : 'negative' }}">
                                Gap {{ $stageGaps['GROWTH'] > 0 ? '+' : '' }}{{ $stageGaps['GROWTH'] }}%
                            </div>
                        </div>
                    </div>
                    
                    <div class="stage-insight-compact">
                        @php
                            $mostDeficient = null;
                            $maxDeficit = 0;
                            foreach ($stageGaps as $stage => $gap) {
                                if ($gap < $maxDeficit) {
                                    $maxDeficit = $gap;
                                    $mostDeficient = $stage;
                                }
                            }
                        @endphp
                        @if ($totalApps === 0)
                            Start collecting applications to see stage distribution.
                        @elseif ($mostDeficient)
                            <strong>{{ ucfirst(strtolower($mostDeficient)) }}</strong> is short by {{ abs($stageGaps[$mostDeficient]) }}%.
                        @endif
                        Maintain mix close to <strong>Early {{ $stageTargets['EARLY'] }}%</strong> · <strong>Seed {{ $stageTargets['SEED'] }}%</strong> · <strong>Growth {{ $stageTargets['GROWTH'] }}%</strong>.
                    </div>
                </div>
            </aside>
        </div>

        @php
            $districtTargetVal = (int) ($districtCfaTarget ?? 0);
            $districtActualVal = (int) ($districtCfaTotal ?? 0);
            $districtProgressVal = $districtTargetVal > 0 ? (int) round(($districtActualVal / $districtTargetVal) * 100) : null;
            $districtGapVal = max(0, $districtTargetVal - $districtActualVal);
            $districtOnbTargetVal = (int) ($districtOnboardingTarget ?? 0);
            $districtOnbAchievedVal = (int) ($districtOnboardingAchieved ?? 0);
            $districtOnbProgressVal = $districtOnbTargetVal > 0 ? (int) ($districtOnboardingProgressPct ?? 0) : 0;
            $districtOnbGapVal = max(0, $districtOnbTargetVal - $districtOnbAchievedVal);
            $districtOnbSplitRows = collect($districtOnboardingByBatch ?? [])->take(8);
        @endphp
        <div class="hub-insight-grid" style="margin:0 0 1rem;">
            <div class="hub-insight-card">
                <div class="hub-insight-title">CFA Target Insight</div>
                @if ($districtTargetVal > 0)
                    <div class="hub-insight-top">
                        <div class="hub-insight-value">{{ number_format($districtActualVal) }} / {{ number_format($districtTargetVal) }}</div>
                        <div class="hub-insight-meta">{{ (int) ($districtProgressVal ?? 0) }}% achieved</div>
                    </div>
                    <div class="hub-insight-bar"><div class="hub-insight-fill" style="width: {{ min(100, max(0, (int) ($districtProgressVal ?? 0))) }}%;"></div></div>
                    <div class="hub-insight-foot">Remaining to district target: <strong>{{ number_format($districtGapVal) }}</strong>.</div>
                @else
                    <div class="hub-insight-foot">District CFA target is not configured yet.</div>
                @endif
            </div>

            <div class="hub-insight-card">
                <div class="hub-insight-title">Smart Signals</div>
                <div class="hub-insight-list">
                    <div class="hub-insight-kpi"><span>Your last 7 days CFA</span><strong>{{ number_format((int) ($recent7 ?? 0)) }}</strong></div>
                    <div class="hub-insight-kpi"><span>Week-over-week</span><span class="hub-insight-chip {{ ($velocityChangePct ?? 0) > 0 ? 'up' : (($velocityChangePct ?? 0) < 0 ? 'down' : 'flat') }}">{{ ($velocityChangePct ?? 0) > 0 ? '+' : '' }}{{ (int) ($velocityChangePct ?? 0) }}%</span></div>
                    <div class="hub-insight-kpi"><span>District CFA today</span><strong>{{ number_format((int) ($districtCfaTrend['values'][13] ?? 0)) }}</strong></div>
                    <div class="hub-insight-kpi"><span>Your CFA today</span><strong>{{ number_format((int) ($heroCfaToday ?? 0)) }}</strong></div>
                </div>
            </div>

            <div class="hub-insight-card">
                <div class="hub-insight-title">Onboarding Insight</div>
                @if ($districtOnbTargetVal > 0)
                    <div class="hub-insight-top">
                        <div class="hub-insight-value">{{ number_format($districtOnbAchievedVal) }} / {{ number_format($districtOnbTargetVal) }}</div>
                        <div class="hub-insight-meta">{{ $districtOnbProgressVal }}% achieved</div>
                    </div>
                    <div class="hub-insight-bar"><div class="hub-insight-fill" style="width: {{ min(100, max(0, $districtOnbProgressVal)) }}%;background:linear-gradient(90deg,#0ea5e9,#10b981);"></div></div>
                    <div class="hub-insight-foot">Remaining onboarding gap: <strong>{{ number_format($districtOnbGapVal) }}</strong>.</div>
                    <div class="hub-split-title">Batch-wise bifurcation ({{ number_format($districtOnbAchievedVal) }})</div>
                    <div class="hub-split-list">
                        @forelse ($districtOnbSplitRows as $row)
                            <div class="hub-split-row"><span>{{ $row['batch'] }}</span><strong>{{ number_format((int) ($row['count'] ?? 0)) }}</strong></div>
                        @empty
                            <div class="hub-insight-foot" style="margin-top:0;">No onboarding split yet.</div>
                        @endforelse
                    </div>
                @else
                    <div class="hub-insight-foot">Onboarding target is not configured for this district yet.</div>
                @endif
            </div>
        </div>

            </section>

            <section class="sad-panel" data-sad-panel="insights">
                @include('dashboards.state-admin._insights-panel', [
                    'insightsScopeLabel' => $insightsScopeLabel,
                    'districtsCount' => 1,
                    'insightsDistrictTotal' => 1,
                ])
            </section>

            <section class="sad-panel" data-sad-panel="activity">
        <div class="dashboard-shell">

        {{-- Old sections - hidden for now --}}
        <div style="display: none;">
        {{-- Insight Cards Grid - Moved up for better visual flow --}}
        <div class="insight-grid" aria-label="District insights">
            <div class="insight-card insight-card--indigo">
                <div class="insight-label"><i class="fa-solid fa-bullseye" aria-hidden="true"></i> Target progress</div>
                @if ($overallTargetPct !== null)
                    <div class="insight-val">{{ $overallTargetPct }}%</div>
                    <div class="insight-sub">CFA this FY vs your annual allocation</div>
                @else
                    <div class="insight-val">—</div>
                    <div class="insight-sub">Set monthly targets to track %</div>
                @endif
            </div>
            <div class="insight-card insight-card--teal">
                <div class="insight-label"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Performance score</div>
                @if ($performanceScore !== null)
                    <div class="insight-val">{{ $performanceScore }}</div>
                    <div class="insight-sub">Blend of target pace, registration &amp; training (sample)</div>
                @else
                    <div class="insight-val">—</div>
                    <div class="insight-sub">Needs annual CFA target</div>
                @endif
            </div>
            <div class="insight-card insight-card--amber">
                <div class="insight-label"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Registered (sample)</div>
                @if ($registrationRate !== null)
                    <div class="insight-val">{{ (int) $registrationRate }}%</div>
                    <div class="insight-sub">Yes among Yes/No answers in recent forms</div>
                @else
                    <div class="insight-val">—</div>
                    <div class="insight-sub">No registration data yet</div>
                @endif
            </div>
            <div class="insight-card insight-card--rose">
                <div class="insight-label"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Training (sample)</div>
                @if ($trainingRate !== null)
                    <div class="insight-val">{{ (int) $trainingRate }}%</div>
                    <div class="insight-sub">Yes among Yes/No answers in recent forms</div>
                @else
                    <div class="insight-val">—</div>
                    <div class="insight-sub">No Yes/No training data in sample yet</div>
                @endif
            </div>
        </div>
        </div>

        <nav class="staff-portal-links" aria-label="Quick pages">
            <a href="{{ route('staff.monthly-targets') }}" class="staff-portal-link">
                <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                Monthly targets
            </a>
            <a href="{{ route('staff.attendance.index') }}" class="staff-portal-link">
                <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
                Field report
            </a>
            <a href="{{ route('staff.applications') }}" class="staff-portal-link">
                <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                Application list
            </a>
        </nav>

        @php
            $heatMax = max(1, collect($heatmap30 ?? [])->max('count') ?: 0);
        @endphp

        <div class="intel-panel">
            <h3><i class="fa-solid fa-fire-flame-curved" style="color:#ea580c;margin-right:0.35rem;" aria-hidden="true"></i> Activity &amp; pace</h3>
            <p class="intel-hint">Last 30 days: one block per day (darker = more applications). Velocity compares the last 7 days to the previous 7.</p>
            <div class="heat-legend" aria-hidden="true">
                <span><i style="background:#e2e8f0;"></i> 0</span>
                <span><i style="background:#c7d2fe;"></i> Low</span>
                <span><i style="background:#6366f1;"></i> Mid</span>
                <span><i style="background:#312e81;"></i> High</span>
            </div>
            <div class="heat-strip" role="img" aria-label="30 day submission heatmap">
                @foreach ($heatmap30 ?? [] as $cell)
                    @php
                        $c = (int) ($cell['count'] ?? 0);
                        $intensity = $heatMax > 0 ? $c / $heatMax : 0;
                        if ($c === 0) {
                            $bg = '#e2e8f0';
                        } elseif ($intensity < 0.34) {
                            $bg = '#c7d2fe';
                        } elseif ($intensity < 0.67) {
                            $bg = '#6366f1';
                        } else {
                            $bg = '#312e81';
                        }
                    @endphp
                    <span class="heat-cell" style="background: {{ $bg }};" title="{{ ($cell['date'] ?? '') }}: {{ $c }} application(s)"></span>
                @endforeach
            </div>
            <div class="velocity-row">
                <div class="velocity-pill">
                    <strong>Last 7 days</strong>
                    <div class="num">{{ number_format($recent7 ?? 0) }}</div>
                    <div class="meta">Applications via your link</div>
                </div>
                <div class="velocity-pill">
                    <strong>Previous 7 days</strong>
                    <div class="num">{{ number_format($recent7Prev ?? 0) }}</div>
                    <div class="meta">Baseline for comparison</div>
                </div>
                <div class="velocity-pill">
                    <strong>Velocity change</strong>
                    @if ($velocityChangePct !== null)
                        <div class="num" style="color: {{ ($velocityChangePct ?? 0) >= 0 ? '#059669' : '#dc2626' }};">
                            {{ ($velocityChangePct ?? 0) >= 0 ? '+' : '' }}{{ $velocityChangePct }}%
                        </div>
                    @else
                        <div class="num">—</div>
                    @endif
                    <div class="meta">Week over week (same referral scope)</div>
                </div>
                <div class="velocity-pill">
                    <strong>Active days streak</strong>
                    <div class="num">{{ number_format($submissionStreakDays ?? 0) }}</div>
                    <div class="meta">Consecutive days (to today) with ≥1 application</div>
                </div>
                @if (($daysToTargetAtPace ?? null) !== null && $staffAnnualTarget !== null && (int) $staffAnnualTarget > 0)
                    <div class="velocity-pill">
                        <strong>ETA at current pace</strong>
                        <div class="num">@if ((int) $daysToTargetAtPace === 0) Done @else ~{{ number_format((int) $daysToTargetAtPace) }}d @endif</div>
                        <div class="meta">Days to hit annual target if daily average holds (FY to date)</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi">
                <div class="label">Via your referral link</div>
                <div class="val">{{ number_format($cfaTotal) }}</div>
                <div class="sub">All time CFA applications</div>
            </div>
            <div class="kpi">
                <div class="label">This month</div>
                <div class="val">{{ number_format($cfaThisMonth) }}</div>
                <div class="sub">Applications submitted</div>
            </div>
            <div class="kpi">
                <div class="label">Last 30 days</div>
                <div class="val">{{ number_format($cfaLast30) }}</div>
                <div class="sub">Rolling window</div>
            </div>
            <div class="kpi">
                <div class="label">This fiscal year</div>
                <div class="val">{{ number_format($cfaThisFy) }}</div>
                <div class="sub">Against your annual CFA allocation</div>
            </div>
        </div>

        @if ($referralUrl)
            <div class="referral-card">
                <h3>Share the application form</h3>
                <p>Applicants open this link to fill the Call For Application. Only submissions through your link are counted on your dashboard.</p>
                <div class="referral-row">
                    <input type="text" readonly value="{{ $referralUrl }}" id="staffReferralUrl" aria-label="Referral URL">
                    <button type="button" id="staffCopyReferral">Copy link</button>
                </div>
            </div>
        @else
            <div class="warn-banner">
                <strong>No referral link on your account.</strong> Ask your state admin to save your staff profile so a referral token is generated, then refresh this page.
            </div>
        @endif

        <div class="target-banner">
            <div>
                <h3>Your CFA progress (this fiscal year)</h3>
                @if ($staffAnnualTarget !== null && $activeFy)
                    @if ((int) $staffAnnualTarget > 0)
                        <p class="big">{{ number_format($cfaThisFy) }} / {{ number_format($staffAnnualTarget) }}</p>
                        <p class="meta">Applications received via your referral vs your annual CFA allocation (sum of M1–M12). State admin sets monthly targets under Staff → CFA targets.</p>
                    @else
                        <p class="big">{{ number_format($cfaThisFy) }}</p>
                        <p class="meta">Your monthly CFA targets are not set yet (annual total is 0). {{ number_format($cfaThisFy) }} application(s) recorded this year via your link.</p>
                    @endif
                @elseif ($activeFy)
                    <p class="big">{{ number_format($cfaThisFy) }}</p>
                    <p class="meta">CFA deliverable or targets could not be loaded. Contact state admin if this persists.</p>
                @else
                    <p class="big">—</p>
                    <p class="meta">No active fiscal year — progress cannot be compared to targets yet.</p>
                @endif
            </div>
            @if ($staffAnnualTarget !== null && (int) $staffAnnualTarget > 0)
                @php $pct = min(100, round(($cfaThisFy / (int) $staffAnnualTarget) * 100)); @endphp
                <div class="progress-wrap">
                    <div style="display:flex;justify-content:space-between;font-size:0.85rem;opacity:0.9;">
                        <span>Received vs your target</span>
                        <span>{{ $pct }}%</span>
                    </div>
                    <div class="bar"><div class="fill" style="width: {{ $pct }}%"></div></div>
                </div>
            @endif
        </div>

        @if ($monthlyTargetsByMonth !== [])
            <div class="referral-card" style="background:linear-gradient(135deg, rgba(255,255,255,0.92), rgba(248,250,252,0.84));">
                <h3 style="margin-bottom:0.35rem;">Your monthly CFA allocation (M1–M12)</h3>
                <p style="margin-bottom:0;">Set by state admin. Sum should match your share of the district CFA target.</p>
                <div class="month-strip">
                    @foreach ($monthlyTargetsByMonth as $m => $n)
                        <div>
                            <span>M{{ $m }}</span>
                            <div class="cell">{{ number_format($n) }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="charts-grid">
            <div class="chart-card tall">
                <h4>Applications — 14-day actual + 7-day projection</h4>
                <p class="hint">Solid gradient area = your referrals by day · dashed line = projected next week from velocity</p>
                <div class="canvas-wrap"><canvas id="staffChartTrend"></canvas></div>
            </div>
            <div class="chart-card tall">
                <h4>Key Insights</h4>
                <p class="hint">Performance highlights from your referrals</p>
                <div class="insights-container">
                    {{-- Top Insight Cards --}}
                    <div class="insight-cards-compact">
                        <div class="insight-card-mini insight-card-mini--primary">
                            <div class="insight-card-mini__icon">
                                <i class="fa-solid fa-bullseye"></i>
                            </div>
                            <div class="insight-card-mini__content">
                                <div class="insight-card-mini__value">
                                    @if ($overallTargetPct !== null)
                                        {{ $overallTargetPct }}%
                                    @else
                                        —
                                    @endif
                                </div>
                                <div class="insight-card-mini__label">Target Progress</div>
                                <div class="insight-card-mini__meta">
                                    @if ($overallTargetPct !== null)
                                        vs annual allocation
                                    @else
                                        Set targets to track
                                    @endif
                                </div>
                            </div>
                        </div>
                        
                        <div class="insight-card-mini insight-card-mini--success">
                            <div class="insight-card-mini__icon">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                            <div class="insight-card-mini__content">
                                <div class="insight-card-mini__value">
                                    @if ($velocityChangePct !== null)
                                        {{ ($velocityChangePct ?? 0) >= 0 ? '+' : '' }}{{ $velocityChangePct }}%
                                    @else
                                        —
                                    @endif
                                </div>
                                <div class="insight-card-mini__label">Velocity Change</div>
                                <div class="insight-card-mini__meta">Week over week growth</div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Stats Grid --}}
                    <div class="insight-stats-grid">
                        <div class="insight-stat-item">
                            <div class="insight-stat-item__icon" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                                <i class="fa-solid fa-id-card"></i>
                            </div>
                            <div class="insight-stat-item__content">
                                <div class="insight-stat-item__value">
                                    @if ($registrationRate !== null)
                                        {{ (int) $registrationRate }}%
                                    @else
                                        —
                                    @endif
                                </div>
                                <div class="insight-stat-item__label">Registered</div>
                                <div class="insight-stat-item__meta">Udyam registered</div>
                            </div>
                        </div>
                        
                        <div class="insight-stat-item">
                            <div class="insight-stat-item__icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                                <i class="fa-solid fa-graduation-cap"></i>
                            </div>
                            <div class="insight-stat-item__content">
                                <div class="insight-stat-item__value">
                                    @if ($trainingRate !== null)
                                        {{ (int) $trainingRate }}%
                                    @else
                                        —
                                    @endif
                                </div>
                                <div class="insight-stat-item__label">Trained</div>
                                <div class="insight-stat-item__meta">Received training</div>
                            </div>
                        </div>
                        
                        <div class="insight-stat-item">
                            <div class="insight-stat-item__icon" style="background: linear-gradient(135deg, #14b8a6, #0d9488);">
                                <i class="fa-solid fa-fire-flame-curved"></i>
                            </div>
                            <div class="insight-stat-item__content">
                                <div class="insight-stat-item__value">{{ $submissionStreakDays ?? 0 }}</div>
                                <div class="insight-stat-item__label">Day Streak</div>
                                <div class="insight-stat-item__meta">Active days in row</div>
                            </div>
                        </div>
                        
                        <div class="insight-stat-item">
                            <div class="insight-stat-item__icon" style="background: linear-gradient(135deg, #ec4899, #be185d);">
                                <i class="fa-solid fa-calendar-check"></i>
                            </div>
                            <div class="insight-stat-item__content">
                                <div class="insight-stat-item__value">{{ number_format($cfaThisMonth ?? 0) }}</div>
                                <div class="insight-stat-item__label">This Month</div>
                                <div class="insight-stat-item__meta">Applications</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <p class="analytics-section-title">Analytics — your referrals</p>
        <p style="font-size:0.82rem;color:var(--text-muted);margin:-0.35rem 0 1rem;line-height:1.45;">Based on recent applications submitted through your link (same sample as category mix).</p>

        <div class="charts-grid charts-grid--3">
            <div class="chart-card tall">
                <h4>Applicant category</h4>
                <p class="hint">Individual / SHG / CBO</p>
                <div class="canvas-wrap">
                    @if (count($applicantCategoryMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No category data yet.</p>
                    @else
                        <canvas id="staffChartApplicantCategory"></canvas>
                    @endif
                </div>
            </div>
            <div class="chart-card tall">
                <h4>Gender</h4>
                <p class="hint">As declared on the form</p>
                <div class="canvas-wrap">
                    @if (count($genderMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No gender data yet.</p>
                    @else
                        <canvas id="staffChartGender"></canvas>
                    @endif
                </div>
            </div>
            <div class="chart-card tall">
                <h4>Business stage</h4>
                <p class="hint">Auto-computed (Seed / Early / Growth)</p>
                <div class="canvas-wrap">
                    @if (count($businessStageMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No stage data yet.</p>
                    @else
                        <canvas id="staffChartBusinessStage"></canvas>
                    @endif
                </div>
            </div>
        </div>

        <div class="charts-grid charts-grid--3" style="margin-top:0.35rem;">
            <div class="chart-card tall">
                <h4>Social category (caste)</h4>
                <p class="hint">GEN / EWS / OBC / SC / ST / …</p>
                <div class="canvas-wrap">
                    @if (count($casteMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No data yet.</p>
                    @else
                        <canvas id="staffChartCaste"></canvas>
                    @endif
                </div>
            </div>
            <div class="chart-card tall">
                <h4>Block</h4>
                <p class="hint">Vikas khand (top blocks + Other)</p>
                <div class="canvas-wrap">
                    @if (count($blockMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No data yet.</p>
                    @else
                        <canvas id="staffChartBlock"></canvas>
                    @endif
                </div>
            </div>
            <div class="chart-card tall">
                <h4>Training received</h4>
                <p class="hint">Entrepreneurship / self-employment training</p>
                <div class="canvas-wrap">
                    @if (count($trainingMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No data yet.</p>
                    @else
                        <canvas id="staffChartTraining"></canvas>
                    @endif
                </div>
            </div>
        </div>

        <div class="charts-grid charts-grid--2" style="margin-top:0;">
            <div class="chart-card tall">
                <h4>Education</h4>
                <p class="hint">Declared qualification (top groups)</p>
                <div class="canvas-wrap">
                    @if (count($educationMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No data yet.</p>
                    @else
                        <canvas id="staffChartEducation"></canvas>
                    @endif
                </div>
            </div>
            <div class="chart-card tall">
                <h4>Enterprise registered</h4>
                <p class="hint">Udyam registered (Yes / No)</p>
                <div class="canvas-wrap">
                    @if (count($registeredMix['labels']) === 0)
                        <p style="display:flex;align-items:center;justify-content:center;height:100%;margin:0;color:var(--text-muted);font-size:0.9rem;text-align:center;padding:1rem;">No data yet.</p>
                    @else
                        <canvas id="staffChartRegistered"></canvas>
                    @endif
                </div>
            </div>
        </div>

        <div class="recent-table-wrap">
            <h4>Recent applications</h4>
            <table>
                <thead>
                    <tr>
                        <th>App. no.</th>
                        <th>Date (IST)</th>
                        <th>Applicant</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentSubmissions as $row)
                        <tr>
                            <td style="font-weight:600;">{{ $row->application_no ?? '—' }}</td>
                            <td style="color:#64748b;white-space:nowrap;">{{ $row->created_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ $row->applicant_name }}</td>
                            <td style="color:#64748b;">{{ $row->phone }}</td>
                            <td style="white-space:nowrap;">
                                <a href="{{ route('staff.applications.show', $row) }}" style="display:inline-block;padding:0.25rem 0.5rem;background:#18181b;color:#fff;border-radius:6px;font-size:0.75rem;font-weight:600;text-decoration:none;margin-right:0.25rem;">View</a>
                                <button type="button" disabled aria-disabled="true" title="CFA editing is disabled for staff. Contact your State Admin for corrections." style="display:inline-block;padding:0.25rem 0.5rem;background:#e2e8f0;color:#64748b;border:0;border-radius:6px;font-size:0.75rem;font-weight:600;cursor:not-allowed;">Edit</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:1.25rem;color:#64748b;">No applications via your link yet. Share your referral URL with applicants.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="staff-note">To correct a submitted CFA or change CFA monthly targets, designation, or account status, contact your <strong>state admin</strong>. Open <strong>Applications</strong> in the top bar to view or print submissions from your referral link.</p>
        </div>
            </section>
        </div>

        @include('dashboards.state-admin._chart-scripts')

        @php
            $chartColors = ['#4f46e5', '#0d9488', '#ea580c', '#7c3aed', '#0891b2', '#db2777', '#ca8a04', '#16a34a'];
            $barColors = ['#4f46e5', '#0d9488', '#ea580c', '#7c3aed', '#0891b2', '#db2777'];
        @endphp
        <script>
        (function () {
            const btn = document.getElementById('staffCopyReferral');
            const input = document.getElementById('staffReferralUrl');
            if (btn && input) {
                btn.addEventListener('click', function () {
                    const t = input.value;
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(t).then(function () {
                            btn.textContent = 'Copied!';
                            btn.classList.add('copied');
                            setTimeout(function () { btn.textContent = 'Copy link'; btn.classList.remove('copied'); }, 2000);
                        });
                    } else {
                        input.select();
                        document.execCommand('copy');
                        btn.textContent = 'Copied!';
                        setTimeout(function () { btn.textContent = 'Copy link'; }, 2000);
                    }
                });
            }

            const accent = '#4f46e5';
            const grid = { color: 'rgba(148, 163, 184, 0.25)' };
            const barPal = @json($barColors);
            const fcLabels = @json($cfaTrendForecast['labels'] ?? []);
            const fcHist = @json($cfaTrendForecast['historical'] ?? []);
            const fcProj = @json($cfaTrendForecast['projected'] ?? []);
            const trendCanvas = document.getElementById('staffChartTrend');
            if (trendCanvas && fcLabels.length) {
                const ctxT = trendCanvas.getContext('2d');
                const h = trendCanvas.parentElement?.clientHeight || 260;
                const gArea = ctxT.createLinearGradient(0, 0, 0, h);
                gArea.addColorStop(0, 'rgba(79, 70, 229, 0.38)');
                gArea.addColorStop(0.5, 'rgba(45, 212, 191, 0.14)');
                gArea.addColorStop(1, 'rgba(255, 255, 255, 0)');
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels: fcLabels,
                        datasets: [
                            {
                                label: 'Actual',
                                data: fcHist,
                                borderColor: 'rgba(79, 70, 229, 0.95)',
                                backgroundColor: gArea,
                                fill: true,
                                tension: 0.4,
                                borderWidth: 2.5,
                                pointRadius: 2,
                                pointHoverRadius: 5,
                                spanGaps: false
                            },
                            {
                                label: 'Projected',
                                data: fcProj,
                                borderColor: 'rgba(14, 165, 233, 0.95)',
                                backgroundColor: 'transparent',
                                borderDash: [7, 5],
                                fill: false,
                                tension: 0.38,
                                borderWidth: 2,
                                pointRadius: 3,
                                pointBackgroundColor: 'rgba(14, 165, 233, 1)',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 1,
                                spanGaps: false
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { intersect: false, mode: 'index' },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: { boxWidth: 12, font: { size: 10 } }
                            },
                            tooltip: {
                                filter: function (item) {
                                    return item.parsed.y !== null && item.parsed.y !== undefined;
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { maxRotation: 45, minRotation: 0, font: { size: 9 }, color: '#64748b' }
                            },
                            y: { beginAtZero: true, grid: { color: grid.color }, ticks: { stepSize: 1 } }
                        }
                    }
                });
            }

            @if ($staff->district_id)
            const dTrendLabels = @json($districtCfaTrend['labels'] ?? []);
            const dTrendVals = @json($districtCfaTrend['values'] ?? []);
            const dChartEl = document.getElementById('districtTrendCurveChart');
            if (dChartEl && dTrendLabels.length) {
                const dx = dChartEl.getContext('2d');
                const dh = dChartEl.parentElement?.clientHeight || 130;
                const dFill = dx.createLinearGradient(0, 0, 0, dh);
                dFill.addColorStop(0, 'rgba(13, 148, 136, 0.32)');
                dFill.addColorStop(1, 'rgba(45, 212, 191, 0.02)');
                new Chart(dChartEl, {
                    type: 'line',
                    data: {
                        labels: dTrendLabels,
                        datasets: [{
                            label: 'District CFA',
                            data: dTrendVals,
                            borderColor: 'rgba(13, 148, 136, 0.95)',
                            backgroundColor: dFill,
                            fill: true,
                            tension: 0.5,
                            borderWidth: 2.5,
                            pointRadius: 0,
                            pointHoverRadius: 5,
                            pointHoverBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { intersect: false, mode: 'index' },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.92)',
                                padding: 10,
                                cornerRadius: 10
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false, drawBorder: false },
                                ticks: { maxRotation: 0, font: { size: 9 }, color: '#64748b' }
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: grid.color },
                                ticks: { stepSize: 1, font: { size: 10 } }
                            }
                        }
                    }
                });
            }
            @endif

            @if (count($businessMix['labels']) > 0)
            const mixLabels = @json($businessMix['labels']);
            const mixValues = @json($businessMix['values']);
            const mixColors = @json($businessMix['colors'] ?? $chartColors);
            
            if (document.getElementById('staffChartDoughnut')) {
            new Chart(document.getElementById('staffChartDoughnut'), {
                type: 'doughnut',
                data: {
                    labels: mixLabels,
                    datasets: [{
                        data: mixValues,
                        backgroundColor: mixLabels.map((_, i) => mixColors[i % mixColors.length]),
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
                    }
                }
            });
            }
            @endif

            @if (count($applicantCategoryMix['labels']) > 0)
            const appCatLabels = @json($applicantCategoryMix['labels']);
            const appCatValues = @json($applicantCategoryMix['values']);
            new Chart(document.getElementById('staffChartApplicantCategory'), {
                type: 'bar',
                data: {
                    labels: appCatLabels,
                    datasets: [{
                        label: 'Applications',
                        data: appCatValues,
                        backgroundColor: appCatLabels.map((_, i) => barPal[i % barPal.length]),
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: grid.color } },
                        y: { grid: { display: false }, ticks: { font: { size: 11 } } }
                    }
                }
            });
            @endif

            @if (count($genderMix['labels']) > 0)
            const gLabels = @json($genderMix['labels']);
            const gValues = @json($genderMix['values']);
            const gColors = @json($chartColors);
            new Chart(document.getElementById('staffChartGender'), {
                type: 'doughnut',
                data: {
                    labels: gLabels,
                    datasets: [{
                        data: gValues,
                        backgroundColor: gLabels.map((_, i) => gColors[i % gColors.length]),
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
                    }
                }
            });
            @endif

            @if (count($businessStageMix['labels']) > 0)
            const stLabels = @json($businessStageMix['labels']);
            const stValues = @json($businessStageMix['values']);
            new Chart(document.getElementById('staffChartBusinessStage'), {
                type: 'bar',
                data: {
                    labels: stLabels,
                    datasets: [{
                        label: 'Applications',
                        data: stValues,
                        backgroundColor: stLabels.map((label, i) => {
                            const s = String(label).toLowerCase();
                            if (s.includes('seed')) return 'rgba(234, 179, 8, 0.85)';
                            if (s.includes('early')) return 'rgba(59, 130, 246, 0.85)';
                            if (s.includes('growth')) return 'rgba(16, 185, 129, 0.85)';
                            return barPal[i % barPal.length];
                        }),
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: grid.color } },
                        y: { grid: { display: false }, ticks: { font: { size: 11 } } }
                    }
                }
            });
            @endif

            @if (count($casteMix['labels']) > 0)
            const casteLabels = @json($casteMix['labels']);
            const casteValues = @json($casteMix['values']);
            new Chart(document.getElementById('staffChartCaste'), {
                type: 'bar',
                data: {
                    labels: casteLabels,
                    datasets: [{
                        label: 'Applications',
                        data: casteValues,
                        backgroundColor: casteLabels.map((_, i) => barPal[i % barPal.length]),
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: grid.color } },
                        y: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
            @endif

            @if (count($blockMix['labels']) > 0)
            const blockLabels = @json($blockMix['labels']);
            const blockValues = @json($blockMix['values']);
            new Chart(document.getElementById('staffChartBlock'), {
                type: 'bar',
                data: {
                    labels: blockLabels,
                    datasets: [{
                        label: 'Applications',
                        data: blockValues,
                        backgroundColor: blockLabels.map((_, i) => 'rgba(79, 70, 229, ' + (0.35 + (i % 6) * 0.1) + ')'),
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: grid.color } },
                        y: { grid: { display: false }, ticks: { font: { size: 9 }, maxRotation: 0 } }
                    }
                }
            });
            @endif

            @if (count($trainingMix['labels']) > 0)
            const trLabels = @json($trainingMix['labels']);
            const trValues = @json($trainingMix['values']);
            const trColors = @json($chartColors);
            new Chart(document.getElementById('staffChartTraining'), {
                type: 'doughnut',
                data: {
                    labels: trLabels,
                    datasets: [{
                        data: trValues,
                        backgroundColor: trLabels.map((_, i) => trColors[i % trColors.length]),
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
                    }
                }
            });
            @endif

            @if (count($educationMix['labels']) > 0)
            const eduLabels = @json($educationMix['labels']);
            const eduValues = @json($educationMix['values']);
            new Chart(document.getElementById('staffChartEducation'), {
                type: 'bar',
                data: {
                    labels: eduLabels,
                    datasets: [{
                        label: 'Applications',
                        data: eduValues,
                        backgroundColor: eduLabels.map((_, i) => barPal[(i + 2) % barPal.length]),
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: grid.color } },
                        y: { grid: { display: false }, ticks: { font: { size: 9 }, maxRotation: 0 } }
                    }
                }
            });
            @endif

            @if (count($registeredMix['labels']) > 0)
            const regLabels = @json($registeredMix['labels']);
            const regValues = @json($registeredMix['values']);
            const regColors = @json($chartColors);
            new Chart(document.getElementById('staffChartRegistered'), {
                type: 'doughnut',
                data: {
                    labels: regLabels,
                    datasets: [{
                        data: regValues,
                        backgroundColor: regLabels.map((label, i) => {
                            const s = String(label).toLowerCase();
                            if (s === 'yes') return 'rgba(16, 185, 129, 0.9)';
                            if (s === 'no') return 'rgba(148, 163, 184, 0.85)';
                            return regColors[i % regColors.length];
                        }),
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
                    }
                }
            });
            @endif
        })();
        </script>
    @endunless

    <section style="margin:1rem 0 1.2rem;padding:1rem 1.1rem;border-radius:14px;background:#fff;border:1px solid #e2e8f0;box-shadow:0 4px 18px rgba(15,23,42,0.05);">
        <h3 style="margin:0 0 0.35rem;font-size:0.95rem;color:#0f172a;">Documents</h3>
        <p style="margin:0 0 0.65rem;font-size:0.84rem;color:#64748b;">View all repository documents that are authorized for your role.</p>
        <a href="{{ route('library.documents.index') }}" style="display:inline-flex;align-items:center;gap:0.35rem;padding:0.44rem 0.78rem;border-radius:8px;background:#eef2ff;border:1px solid #c7d2fe;color:#3730a3;text-decoration:none;font-size:0.8rem;font-weight:700;">
            Open document repository
        </a>
    </section>

    </main>
    @include('partials.app-footer')
</body>
</html>
