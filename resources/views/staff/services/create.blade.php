@extends('layouts.admin')

@section('title', 'New service submission')
@section('heading', 'New service submission')

@section('content')
    <style>
        .svc-create-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: 1rem;
            align-items: start;
        }
        .svc-create-side {
            border: 1px solid #c7d2fe;
            border-radius: 10px;
            background: linear-gradient(180deg, #eef2ff 0%, #f8fafc 100%);
            padding: 0.85rem;
            position: sticky;
            top: 1rem;
            box-shadow: 0 10px 24px rgba(79, 70, 229, 0.12);
        }
        .svc-create-side h4 {
            margin: 0 0 0.5rem;
            font-size: 0.9rem;
            color: #312e81;
        }
        .svc-create-side ul {
            margin: 0;
            padding-left: 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
        }
        .svc-create-side li {
            font-size: 0.81rem;
            color: #1f2937;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.45rem 0.5rem;
        }
        .svc-create-side .meta {
            display: block;
            margin-top: 0.12rem;
            font-size: 0.76rem;
            color: #475569;
        }
        .svc-create-side .empty {
            margin: 0;
            font-size: 0.81rem;
            color: #475569;
        }
        .svc-create-side__divider {
            margin: 0.85rem 0;
            border: none;
            border-top: 1px solid #c7d2fe;
        }
        .svc-create-side .ml-prior-block {
            list-style: none;
            padding-left: 0;
        }
        .svc-create-side .ml-prior-entry {
            background: #fff;
            border: 1px solid #ddd6fe;
            border-radius: 8px;
            padding: 0.5rem 0.55rem;
            margin-bottom: 0.45rem;
        }
        .svc-create-side .ml-prior-partners {
            margin: 0.35rem 0 0;
            padding-left: 1rem;
            font-size: 0.76rem;
            color: #475569;
        }
        .svc-create-side .ml-prior-add {
            display: inline-block;
            margin-top: 0.35rem;
            font-size: 0.78rem;
            font-weight: 700;
            color: #4f46e5;
            text-decoration: none;
        }
        @media (max-width: 1040px) {
            .svc-create-grid {
                grid-template-columns: 1fr;
            }
            .svc-create-side {
                position: static;
            }
        }
    </style>

    <p style="margin:0 0 1rem;"><a href="{{ route('staff.services.index') }}">← Service cases</a></p>

    @if ($submissions->isEmpty() && ($legacyRows ?? collect())->isEmpty())
        <p style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:0.75rem 1rem;border-radius:8px;font-size:0.88rem;">
            No eligible incubatees found for your district with the current eligibility rules.
            @if (app(\App\Services\AppSettingsService::class)->get('service_module.eligibility') === 'onboarded_only')
                Only incubatees who are in an onboarding batch are listed for Phase 3. Phase 2 legacy list requires the legacy database connection.
            @endif
        </p>
    @else
        @if ($errors->any())
            <ul style="color:#b91c1c;margin:0 0 0.75rem;padding-left:1.2rem;font-size:0.88rem;">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        @endif

        @if (! empty($reapTargetsProgress))
            <div id="reap-targets-panel-template" hidden aria-hidden="true">
                @include('partials.reap-incubatee-targets-panel', [
                    'reapTargetsProgress' => $reapTargetsProgress,
                    'reapTargetsInteractive' => true,
                ])
            </div>
        @endif

        <div class="svc-create-grid">
            <form id="serviceSubmitForm" method="post" action="{{ route('staff.services.store') }}" enctype="multipart/form-data" style="max-width:56rem;">
                @csrf

            <p style="margin:0 0 0.65rem;font-size:0.82rem;color:#52525b;">Choose <strong>one</strong> incubatee source: Phase 3 CFA (this MIS) <em>or</em> Phase 2 legacy application (rbiphase2, onboarded).</p>

            @if ($submissions->isNotEmpty())
            <div style="margin-bottom:0.85rem;">
                <label for="cfa_submission_id" style="display:block;font-weight:600;margin-bottom:0.25rem;font-size:0.9rem;">Incubatee — Phase 3 CFA</label>
                <select id="cfa_submission_id" name="cfa_submission_id" style="width:100%;padding:0.45rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;">
                    <option value="">— Not using Phase 3 CFA —</option>
                    @foreach ($submissions as $sub)
                        <option value="{{ $sub->id }}" @selected((int) old('cfa_submission_id', (int) ($defaultCfaSubmissionId ?? 0)) === (int) $sub->id)>
                            {{ $sub->applicant_name }}
                            @if ($sub->application_no) · {{ $sub->application_no }} @endif
                            · Mobile: {{ trim((string) $sub->phone) !== '' ? $sub->phone : '—' }}
                            · Village: {{ trim((string) (data_get($sub->payload, 'village') ?? data_get($sub->payload, 'village_name') ?? '')) !== '' ? (data_get($sub->payload, 'village') ?? data_get($sub->payload, 'village_name')) : '—' }}
                        </option>
                    @endforeach
                </select>
            </div>
            @else
                <input type="hidden" name="cfa_submission_id" id="cfa_submission_id" value="">
            @endif

            @if (($legacyRows ?? collect())->isNotEmpty())
            <div style="margin-bottom:0.85rem;">
                <label for="legacy_application_id" style="display:block;font-weight:600;margin-bottom:0.25rem;font-size:0.9rem;">Incubatee — Phase 2 legacy (rbiphase2)</label>
                <select id="legacy_application_id" name="legacy_application_id" style="width:100%;padding:0.45rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;">
                    <option value="">— Not using legacy application —</option>
                    @foreach ($legacyRows as $lr)
                        <option value="{{ $lr->id }}" @selected((int) old('legacy_application_id', (int) ($defaultLegacyApplicationId ?? 0)) === (int) $lr->id)>
                            {{ $lr->applicant_name }}
                            @if ($lr->application_no) · {{ $lr->application_no }} @endif
                            · Mobile: {{ trim((string) ($lr->phone ?? '')) !== '' ? $lr->phone : '—' }}
                            · Village: {{ trim((string) ($lr->village ?? '')) !== '' ? $lr->village : '—' }}
                            · Legacy #{{ $lr->id }}
                        </option>
                    @endforeach
                </select>
                <div id="legacy_prior_wrap" style="display:none;margin-top:0.45rem;padding:0.55rem 0.65rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:0.8rem;color:#334155;">
                    <strong style="display:block;margin-bottom:0.25rem;">Services already recorded in Phase 2 (legacy)</strong>
                    <ul id="legacy_prior_list" style="margin:0;padding-left:1.1rem;"></ul>
                </div>
            </div>
            @else
                <input type="hidden" name="legacy_application_id" id="legacy_application_id" value="">
            @endif

            <div style="margin-bottom:0.85rem;">
                <label for="service_id" style="display:block;font-weight:600;margin-bottom:0.25rem;font-size:0.9rem;">Service</label>
                <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                    <select id="service_id" name="service_id" required style="flex:1 1 32rem;min-width:28rem;padding:0.45rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;">
                        <option value="">— Select —</option>
                        @foreach ($services as $svc)
                            <option value="{{ $svc->id }}" @selected((int) old('service_id') === (int) $svc->id)>
                                {{ $svc->category?->name ?? '?' }} — {{ $svc->name }}
                            </option>
                        @endforeach
                    </select>
                    <a id="svc_inline_market_linkage_btn"
                       href="{{ route('staff.market-linkages.create', array_filter([
                        'cfa_submission_id' => (int) old('cfa_submission_id', (int) ($defaultCfaSubmissionId ?? 0)) ?: null,
                        'legacy_application_id' => (int) old('legacy_application_id', (int) ($defaultLegacyApplicationId ?? 0)) ?: null,
                    ])) }}"
                       style="text-decoration:none;white-space:nowrap;background:#4f46e5;color:#fff;padding:0.48rem 0.85rem;border-radius:8px;font-size:0.82rem;font-weight:700;">
                        + Add market linkage
                    </a>
                </div>
            </div>

            <p id="svc_meta" style="font-size:0.8rem;color:#52525b;margin:0 0 0.75rem;"></p>

            <div id="wrap_delivered" style="margin-bottom:0.85rem;display:none;">
                <label for="delivered_on" style="display:block;font-weight:600;margin-bottom:0.25rem;font-size:0.9rem;">Delivered on</label>
                <x-activity-date-input name="delivered_on" id="delivered_on" :required="false" style="padding:0.45rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;" />
                <p style="font-size:0.75rem;color:#71717a;margin:0.25rem 0 0;">Shown for services that <strong>auto-approve</strong> (no SPOC). Defaults to today if left blank.</p>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label for="reference_number" style="display:block;font-weight:600;margin-bottom:0.25rem;font-size:0.9rem;">Reference / certificate no. <span style="font-weight:400;color:#71717a;">(optional)</span></label>
                <input type="text" id="reference_number" name="reference_number" value="{{ old('reference_number') }}" maxlength="191" style="width:100%;padding:0.45rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;">
            </div>

            <fieldset style="margin:0 0 1rem;padding:0.75rem 0.9rem;border:1px solid #e4e4e7;border-radius:8px;">
                <legend style="font-size:0.85rem;font-weight:600;">Service details</legend>
                <div id="schema_fields" style="display:flex;flex-direction:column;gap:0.65rem;">
                    <p style="margin:0;font-size:0.82rem;color:#71717a;">Select a service to load its form fields.</p>
                </div>
                <div id="wrap_attach" style="margin-top:0.65rem;display:none;">
                    <label style="display:block;font-weight:600;margin-bottom:0.25rem;font-size:0.9rem;">Documents <span style="font-weight:400;color:#71717a;">(max 3, PDF or image, 5 MB each)</span></label>
                    <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,image/*,application/pdf" style="font-size:0.85rem;">
                </div>
            </fieldset>

                <button type="submit" style="background:#18181b;color:#fff;border:none;padding:0.55rem 1.1rem;border-radius:8px;font-weight:600;cursor:pointer;">Submit</button>
            </form>

            <aside class="svc-create-side">
                <h4>Already given services</h4>
                <p id="prior_services_empty" class="empty">Select an incubatee to see service history and staff details.</p>
                <ul id="prior_services_list" style="display:none;"></ul>

                <hr class="svc-create-side__divider">

                <h4>Market linkage</h4>
                <p id="prior_market_linkage_empty" class="empty">Select an incubatee to see previous market linkage entries.</p>
                <div id="prior_market_linkage_list" style="display:none;"></div>
                <a id="prior_market_linkage_add" class="ml-prior-add" href="{{ $marketLinkageCreateUrl ?? route('staff.market-linkages.create') }}" style="display:none;">+ Add market linkage for this incubatee</a>
            </aside>
        </div>

        <div id="submitProgressOverlay" style="display:none;position:fixed;inset:0;background:rgba(9,12,22,0.62);z-index:9999;align-items:center;justify-content:center;padding:1.2rem;">
            <div style="width:min(760px,97vw);min-height:280px;background:#ffffff;border-radius:18px;padding:1.6rem 1.45rem 1.65rem;border:1px solid #e4e4e7;box-shadow:0 24px 60px rgba(0,0,0,0.28);position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:center;">
                <p style="margin:0 0 0.7rem;font-size:0.8rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.08em;">Submitting intervention</p>
                <p id="submitProgressText" style="margin:0 0 1rem;font-size:1.4rem;line-height:1.25;font-weight:800;color:#0f172a;">Checking your data…</p>
                <div style="height:14px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                    <div id="submitProgressBar" style="width:8%;height:100%;background:linear-gradient(90deg,#4338ca,#0ea5e9,#10b981);border-radius:999px;transition:width .45s ease;"></div>
                </div>
                <div id="submitFireworksLayer" style="pointer-events:none;position:absolute;inset:0;overflow:hidden;"></div>
            </div>
        </div>

        @include('partials.rupee-amount-words-script')
        <script>
            (function () {
                const SERVICES = @json($servicesJson);
                const OLD_PAYLOAD = @json(old('payload', []));
                const EXISTING_NON_MULTIPLE = new Set(@json($existingNonMultiplePairs ?? []));
                const LEGACY_PRIOR = @json($legacyPriorJson ?? []);
                const PRIOR_CASES = @json($priorCasesJson ?? ['cfa' => [], 'legacy' => []]);
                const PRIOR_MARKET_LINKAGE = @json($priorMarketLinkageJson ?? ['cfa' => [], 'legacy' => []]);
                const ML_CREATE_BASE = @json($marketLinkageCreateUrl ?? route('staff.market-linkages.create'));

                const selSvc = document.getElementById('service_id');
                const selSub = document.getElementById('cfa_submission_id');
                const selLegacy = document.getElementById('legacy_application_id');
                const legacyPriorWrap = document.getElementById('legacy_prior_wrap');
                const legacyPriorList = document.getElementById('legacy_prior_list');
                const priorServicesList = document.getElementById('prior_services_list');
                const priorServicesEmpty = document.getElementById('prior_services_empty');
                const priorMarketLinkageList = document.getElementById('prior_market_linkage_list');
                const priorMarketLinkageEmpty = document.getElementById('prior_market_linkage_empty');
                const priorMarketLinkageAdd = document.getElementById('prior_market_linkage_add');
                const inlineMarketLinkageBtn = document.getElementById('svc_inline_market_linkage_btn');
                const meta = document.getElementById('svc_meta');
                const wrapDel = document.getElementById('wrap_delivered');
                const wrapAtt = document.getElementById('wrap_attach');
                const box = document.getElementById('schema_fields');
                const serviceById = new Map(SERVICES.map(function (s) { return [parseInt(s.id, 10), s]; }));

                function incubateePrefix() {
                    const leg = selLegacy ? parseInt(selLegacy.value || '0', 10) : 0;
                    if (leg > 0) return 'l:' + leg;
                    const cfa = selSub ? parseInt(selSub.value || '0', 10) : 0;
                    if (cfa > 0) return 'c:' + cfa;
                    return '';
                }

                function updateLegacyPrior() {
                    if (!legacyPriorWrap || !legacyPriorList || !selLegacy || selLegacy.tagName !== 'SELECT') return;
                    const leg = parseInt(selLegacy.value || '0', 10);
                    if (!leg || !LEGACY_PRIOR[leg] || !Array.isArray(LEGACY_PRIOR[leg].prior) || LEGACY_PRIOR[leg].prior.length === 0) {
                        legacyPriorWrap.style.display = 'none';
                        legacyPriorList.innerHTML = '';
                        return;
                    }
                    legacyPriorWrap.style.display = 'block';
                    legacyPriorList.innerHTML = '';
                    LEGACY_PRIOR[leg].prior.forEach(function (row) {
                        const li = document.createElement('li');
                        const parts = [row.service_name || '—', row.category ? '(' + row.category + ')' : ''].filter(Boolean);
                        li.textContent = parts.join(' ');
                        legacyPriorList.appendChild(li);
                    });
                }

                function renderPriorServices() {
                    if (!priorServicesList || !priorServicesEmpty) return;
                    let rows = [];
                    const leg = selLegacy ? parseInt(selLegacy.value || '0', 10) : 0;
                    const cfa = selSub ? parseInt(selSub.value || '0', 10) : 0;
                    if (leg > 0) rows = (PRIOR_CASES.legacy && PRIOR_CASES.legacy[leg]) ? PRIOR_CASES.legacy[leg] : [];
                    else if (cfa > 0) rows = (PRIOR_CASES.cfa && PRIOR_CASES.cfa[cfa]) ? PRIOR_CASES.cfa[cfa] : [];

                    priorServicesList.innerHTML = '';
                    if (!Array.isArray(rows) || rows.length === 0) {
                        priorServicesEmpty.textContent = (leg > 0 || cfa > 0)
                            ? 'No earlier services found for this incubatee.'
                            : 'Select an incubatee to see service history and staff details.';
                        priorServicesEmpty.style.display = 'block';
                        priorServicesList.style.display = 'none';
                        return;
                    }

                    rows.forEach(function (row) {
                        const li = document.createElement('li');
                        const status = row.status ? String(row.status).replace(/_/g, ' ') : 'unknown';
                        li.innerHTML =
                            '<strong>' + esc(row.service_name || 'Service') + '</strong>' +
                            '<span class="meta">By ' + esc(row.staff_name || 'Unknown') +
                            ' · ' + esc(status) +
                            (row.created_at ? ' · ' + esc(row.created_at) : '') +
                            '</span>';
                        priorServicesList.appendChild(li);
                    });

                    priorServicesEmpty.style.display = 'none';
                    priorServicesList.style.display = 'flex';
                }

                function marketLinkageCreateUrl(cfaId, legacyId) {
                    const params = new URLSearchParams();
                    if (cfaId > 0) params.set('cfa_submission_id', String(cfaId));
                    if (legacyId > 0) params.set('legacy_application_id', String(legacyId));
                    const qs = params.toString();
                    return ML_CREATE_BASE + (qs ? ('?' + qs) : '');
                }

                function renderPriorMarketLinkage() {
                    if (!priorMarketLinkageList || !priorMarketLinkageEmpty) return;
                    const leg = selLegacy ? parseInt(selLegacy.value || '0', 10) : 0;
                    const cfa = selSub ? parseInt(selSub.value || '0', 10) : 0;
                    let entries = [];
                    if (leg > 0) entries = (PRIOR_MARKET_LINKAGE.legacy && PRIOR_MARKET_LINKAGE.legacy[leg]) ? PRIOR_MARKET_LINKAGE.legacy[leg] : [];
                    else if (cfa > 0) entries = (PRIOR_MARKET_LINKAGE.cfa && PRIOR_MARKET_LINKAGE.cfa[cfa]) ? PRIOR_MARKET_LINKAGE.cfa[cfa] : [];

                    priorMarketLinkageList.innerHTML = '';
                    const mlUrl = marketLinkageCreateUrl(cfa, leg);
                    if (priorMarketLinkageAdd) {
                        priorMarketLinkageAdd.style.display = (leg > 0 || cfa > 0) ? 'inline-block' : 'none';
                        priorMarketLinkageAdd.href = mlUrl;
                    }
                    if (inlineMarketLinkageBtn) {
                        inlineMarketLinkageBtn.href = mlUrl;
                    }

                    if (!Array.isArray(entries) || entries.length === 0) {
                        priorMarketLinkageEmpty.textContent = (leg > 0 || cfa > 0)
                            ? 'No market linkage recorded for this incubatee yet.'
                            : 'Select an incubatee to see previous market linkage entries.';
                        priorMarketLinkageEmpty.style.display = 'block';
                        priorMarketLinkageList.style.display = 'none';
                        return;
                    }

                    priorMarketLinkageEmpty.style.display = 'none';
                    priorMarketLinkageList.style.display = 'block';

                    entries.forEach(function (entry) {
                        const block = document.createElement('div');
                        block.className = 'ml-prior-entry';
                        const partners = Array.isArray(entry.partners) ? entry.partners : [];
                        let partnersHtml = '<ul class="ml-prior-partners">';
                        partners.forEach(function (p) {
                            const doc = p.has_document ? ' · bill attached' : '';
                            const link = p.link_url
                                ? ' · <a href="' + esc(p.link_url) + '" target="_blank" rel="noopener noreferrer">link</a>'
                                : '';
                            partnersHtml += '<li>' + esc(p.partner_name || '—') +
                                ' · ' + esc(p.linkage_mode || '') +
                                ' · ' + esc(p.linkage_date || p.linkage_date_display || '') + link + doc + '</li>';
                        });
                        partnersHtml += '</ul>';
                        const viewLink = entry.show_url
                            ? ' <a href="' + esc(entry.show_url) + '" style="font-size:0.76rem;font-weight:600;">View</a>'
                            : '';
                        block.innerHTML =
                            '<strong>Submission · ' + esc(entry.created_at || '') + '</strong>' + viewLink +
                            '<span class="meta">By ' + esc(entry.staff_name || 'Unknown') +
                            ' · ' + partners.length + ' partner' + (partners.length === 1 ? '' : 's') + '</span>' +
                            partnersHtml;
                        priorMarketLinkageList.appendChild(block);
                    });
                }

                function esc(s) {
                    const d = document.createElement('div');
                    d.textContent = s;
                    return d.innerHTML;
                }

                const REAP_DETAIL_SCHEMA = @json(\App\Support\ConvergenceReapSupport::reapDetailSchema());

                function prependReapTargetsPanel(container) {
                    if (!container || container.querySelector('[data-reap-targets-panel]')) return;
                    const src = document.getElementById('reap-targets-panel-template');
                    if (!src) return;
                    const clone = src.cloneNode(true);
                    clone.removeAttribute('id');
                    clone.hidden = false;
                    clone.removeAttribute('aria-hidden');
                    container.insertBefore(clone, container.firstChild);
                    if (typeof window.bindReapTargetPanels === 'function') {
                        window.bindReapTargetPanels(container);
                    }
                }

                function reapPayloadValue(key) {
                    const els = box.querySelectorAll('[name="payload[' + key + ']"], [name="payload[' + key + '][]"]');
                    if (!els.length) return '';
                    const checkbox = Array.from(els).find(function (el) { return el.type === 'checkbox'; });
                    if (checkbox) return checkbox.checked ? '1' : '0';
                    const first = els[0];
                    if (first.type === 'radio') {
                        const checked = Array.from(els).find(function (el) { return el.checked; });
                        return checked ? checked.value : '';
                    }
                    if (first.tagName === 'SELECT' && first.multiple) {
                        return Array.from(first.selectedOptions).map(function (o) { return o.value; });
                    }
                    return first.value || '';
                }

                function populateReapDetailsWrap(detailsWrap, alwaysVisible) {
                    prependReapTargetsPanel(detailsWrap);
                    REAP_DETAIL_SCHEMA.forEach(function (field) {
                        if ((field.type || '') === 'file') {
                            const fileWrap = document.createElement('div');
                            const fileLabel = document.createElement('label');
                            fileLabel.style.cssText = 'display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.2rem;';
                            fileLabel.innerHTML = esc(field.label || field.key) + ' <span style="color:#b91c1c">*</span>';
                            fileWrap.appendChild(fileLabel);
                            const fileInput = document.createElement('input');
                            fileInput.type = 'file';
                            fileInput.name = 'payload_files[' + field.key + ']';
                            fileInput.dataset.reapRequired = '1';
                            fileInput.style.cssText = 'width:100%;padding:0.35rem 0.45rem;border:1px solid #d4d4d8;border-radius:6px;background:#fff;font-size:0.82rem;';
                            fileWrap.appendChild(fileInput);
                            const fileHint = document.createElement('p');
                            fileHint.style.cssText = 'margin:0.2rem 0 0;font-size:0.75rem;color:#71717a;';
                            fileHint.textContent = 'Any document type, max 5 MB.';
                            fileWrap.appendChild(fileHint);
                            detailsWrap.appendChild(fileWrap);
                            return;
                        }

                        const fieldWrap = document.createElement('div');
                        const lb = document.createElement('label');
                        lb.style.cssText = 'display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.2rem;';
                        lb.innerHTML = esc(field.label || field.key) + (field.required ? ' <span style="color:#b91c1c">*</span>' : '');
                        fieldWrap.appendChild(lb);
                        if (field.help) {
                            const hint = document.createElement('p');
                            hint.style.cssText = 'margin:0 0 0.2rem;font-size:0.75rem;color:#71717a;';
                            hint.textContent = field.help;
                            fieldWrap.appendChild(hint);
                        }

                        let input;
                        const fieldType = field.type || '';
                        if (fieldType === 'textarea') {
                            input = document.createElement('textarea');
                            input.name = 'payload[' + field.key + ']';
                            input.rows = 3;
                            if (field.required) input.dataset.reapRequired = '1';
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;font-size:0.85rem;';
                        } else if (fieldType === 'select') {
                            input = document.createElement('select');
                            input.name = 'payload[' + field.key + ']';
                            if (field.required) input.dataset.reapRequired = '1';
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;';
                            const o0 = document.createElement('option');
                            o0.value = '';
                            o0.textContent = '—';
                            input.appendChild(o0);
                            (field.options || []).forEach(function (o) {
                                const opt = document.createElement('option');
                                opt.value = o.value;
                                opt.textContent = o.label || o.value;
                                input.appendChild(opt);
                            });
                        } else if (fieldType === 'amount' || fieldType === 'number') {
                            input = document.createElement('input');
                            input.type = 'number';
                            input.name = 'payload[' + field.key + ']';
                            input.min = '0';
                            input.step = field.integer ? '1' : 'any';
                            input.inputMode = 'numeric';
                            input.placeholder = '0';
                            if (field.required) input.dataset.reapRequired = '1';
                            input.setAttribute('data-amount-words-for', 'reap_words_' + field.key);
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;font-size:0.85rem;';
                        }

                        if (input) {
                            const oldVal = OLD_PAYLOAD && OLD_PAYLOAD[field.key] !== undefined ? OLD_PAYLOAD[field.key] : '';
                            if (input.tagName === 'SELECT') input.value = String(oldVal || '');
                            else input.value = oldVal === null || oldVal === undefined ? '' : String(oldVal);
                            fieldWrap.appendChild(input);
                            if (fieldType === 'amount' || fieldType === 'number') {
                                const words = document.createElement('p');
                                words.id = 'reap_words_' + field.key;
                                words.hidden = true;
                                words.setAttribute('aria-live', 'polite');
                                words.style.cssText = 'margin:0.35rem 0 0;font-size:0.78rem;font-weight:600;color:#9a3412;line-height:1.35;';
                                fieldWrap.appendChild(words);
                            }
                            detailsWrap.appendChild(fieldWrap);
                        }
                    });
                    if (typeof window.muyBindAmountWords === 'function') {
                        window.muyBindAmountWords(detailsWrap);
                    }

                    detailsWrap.querySelectorAll('input,select,textarea').forEach(function (el) {
                        if (alwaysVisible) {
                            el.disabled = false;
                            if (el.dataset.reapRequired === '1') {
                                el.required = true;
                            }
                        }
                    });
                    detailsWrap.style.display = alwaysVisible ? 'flex' : 'none';
                }

                function reapFlagOn(value) {
                    if (value === true || value === 1) return true;
                    const text = String(value == null ? '' : value).trim().toLowerCase();
                    return text === '1' || text === 'true' || text === 'yes' || text === 'on';
                }

                function syncThroughReapDetails(wrap, checkbox) {
                    const details = wrap.querySelector('#reap_details_wrap');
                    if (!details || !checkbox) return;
                    const on = checkbox.checked;
                    details.style.display = on ? 'flex' : 'none';
                    details.querySelectorAll('input,select,textarea').forEach(function (el) {
                        el.disabled = !on;
                        if (el.dataset.reapRequired === '1') {
                            el.required = on;
                        }
                        if (!on && el.type !== 'file') {
                            if (el.tagName === 'SELECT') el.selectedIndex = 0;
                            else el.value = '';
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                }

                function appendThroughReapField(container) {
                    const wrap = document.createElement('div');
                    wrap.style.cssText = 'margin-top:0.85rem;padding:0.65rem 0.75rem;border:1px solid #fed7aa;border-radius:8px;background:#fff7ed;';
                    const checked = reapFlagOn(OLD_PAYLOAD && OLD_PAYLOAD.through_reap);
                    wrap.innerHTML =
                        '<input type="hidden" name="payload[through_reap]" value="0">' +
                        '<label style="display:flex;align-items:flex-start;gap:0.45rem;cursor:pointer;margin:0;">' +
                        '<input type="checkbox" name="payload[through_reap]" value="1"' + (checked ? ' checked' : '') + ' style="margin-top:0.15rem;width:1rem;height:1rem;accent-color:#ea580c;">' +
                        '<span><strong style="font-size:0.84rem;color:#7c2d12;">Through REAP</strong>' +
                        '<span style="display:block;font-size:0.76rem;color:#9a3412;margin-top:0.12rem;">Tick for MIS <strong>8.2</strong> (Support through Reap). Counts after approval.</span>' +
                        '</span></label>';
                    container.appendChild(wrap);

                    const detailsWrap = document.createElement('div');
                    detailsWrap.id = 'reap_details_wrap';
                    detailsWrap.style.cssText = 'display:none;margin-top:0.75rem;flex-direction:column;gap:0.65rem;padding-top:0.65rem;border-top:1px solid #fed7aa;';
                    wrap.appendChild(detailsWrap);
                    populateReapDetailsWrap(detailsWrap, false);
                    const checkbox = wrap.querySelector('input[type="checkbox"]');
                    if (checkbox) {
                        checkbox.addEventListener('change', function () {
                            syncThroughReapDetails(wrap, checkbox);
                        });
                        syncThroughReapDetails(wrap, checkbox);
                    }
                }

                function appendReapDedicatedField(container) {
                    const wrap = document.createElement('div');
                    wrap.style.cssText = 'margin-top:0.85rem;padding:0.65rem 0.75rem;border:1px solid #fed7aa;border-radius:8px;background:#fff7ed;';
                    wrap.innerHTML =
                        '<input type="hidden" name="payload[through_reap]" value="1">' +
                        '<p style="margin:0 0 0.65rem;font-size:0.84rem;color:#7c2d12;">' +
                        '<strong>REAP support (MIS 8.2)</strong>' +
                        '<span style="display:block;font-size:0.76rem;color:#9a3412;margin-top:0.12rem;">Complete the REAP details below. Counts toward MIS 8.2 after SPOC approval.</span>' +
                        '</p>';
                    container.appendChild(wrap);

                    const detailsWrap = document.createElement('div');
                    detailsWrap.id = 'reap_details_wrap';
                    detailsWrap.style.cssText = 'display:flex;margin-top:0;flex-direction:column;gap:0.65rem;';
                    wrap.appendChild(detailsWrap);
                    populateReapDetailsWrap(detailsWrap, true);
                }

                function render() {
                    const id = parseInt(selSvc.value || '0', 10);
                    const subId = parseInt(selSub ? (selSub.value || '0') : '0', 10);
                    const legId = selLegacy ? parseInt(selLegacy.value || '0', 10) : 0;
                    const svc = SERVICES.find(function (x) { return parseInt(x.id, 10) === id; });
                    const fieldset = box.closest('fieldset');
                    if (fieldset && wrapAtt.parentElement === box) {
                        fieldset.appendChild(wrapAtt);
                    }
                    box.innerHTML = '';
                    meta.textContent = '';
                    wrapDel.style.display = 'none';
                    wrapAtt.style.display = 'none';

                    if (!svc) {
                        const p = document.createElement('p');
                        p.style.cssText = 'margin:0;font-size:0.82rem;color:#71717a;';
                        p.textContent = 'Select a service to load its form fields.';
                        box.appendChild(p);
                        if (fieldset && wrapAtt.parentElement !== fieldset) {
                            fieldset.appendChild(wrapAtt);
                        }
                        return;
                    }

                    if (svc.requires_approval) {
                        meta.textContent = 'This service requires SPOC approval — it will go to pending after submit.';
                    } else {
                        meta.textContent = 'This service auto-approves on submit.';
                        wrapDel.style.display = 'block';
                    }

                    const pfx = incubateePrefix();
                    const extraBlocked = (legId > 0 && LEGACY_PRIOR[legId] && Array.isArray(LEGACY_PRIOR[legId].blocked_service_ids))
                        ? new Set(LEGACY_PRIOR[legId].blocked_service_ids.map(function (x) { return parseInt(x, 10); }))
                        : new Set();
                    const isDuplicateNotAllowed = pfx && !svc.allows_multiple && (
                        EXISTING_NON_MULTIPLE.has(pfx + ':' + id) || extraBlocked.has(id)
                    );
                    if (isDuplicateNotAllowed) {
                        meta.textContent = 'This incubatee already has this service. Multiple cases are disabled for this service.';
                        const p = document.createElement('p');
                        p.style.cssText = 'margin:0;font-size:0.84rem;color:#b91c1c;font-weight:600;';
                        p.textContent = 'Pick a different service or incubatee.';
                        box.appendChild(p);
                        return;
                    }

                    if (svc.requires_document) {
                        wrapAtt.style.display = 'block';
                    } else {
                        wrapAtt.style.display = 'none';
                    }

                    const schema = svc.schema || [];
                    if (schema.length === 0) {
                        if (!svc.is_convergence && !svc.counts_toward_reap_support) {
                            const p = document.createElement('p');
                            p.style.cssText = 'margin:0;font-size:0.82rem;color:#71717a;';
                            p.textContent = 'No extra fields configured for this service.';
                            box.appendChild(p);
                        }
                    } else {
                    const fieldRows = {};
                    function getPayloadValue(key) {
                        const els = box.querySelectorAll('[name="payload[' + key + ']"], [name="payload[' + key + '][]"]');
                        if (!els.length) return '';
                        const first = els[0];
                        if (first.type === 'checkbox') return first.checked ? '1' : '0';
                        if (first.tagName === 'SELECT' && first.multiple) return Array.from(first.selectedOptions).map(o => o.value);
                        if (first.type === 'radio') {
                            const checked = Array.from(els).find(el => el.checked);
                            return checked ? checked.value : '';
                        }
                        return first.value || '';
                    }

                    function syncVisibility() {
                        schema.forEach(function (field) {
                            const row = fieldRows[field.key];
                            if (!row) return;
                            const cond = field.visible_if || null;
                            let show = true;
                            if (cond && cond.field && cond.value !== undefined) {
                                const depVal = getPayloadValue(cond.field);
                                show = Array.isArray(depVal) ? depVal.indexOf(String(cond.value)) >= 0 : String(depVal) === String(cond.value);
                            }
                            row.style.display = show ? '' : 'none';
                            row.querySelectorAll('input,select,textarea').forEach(function (el) {
                                if (!show) {
                                    el.dataset.wasRequired = el.required ? '1' : '0';
                                    el.required = false;
                                    el.disabled = true;
                                } else {
                                    el.disabled = false;
                                    if (el.dataset.wasRequired === '1') el.required = true;
                                }
                            });
                        });
                    }

                    schema.forEach(function (field) {
                        const key = field.key;
                        const label = field.label || key;
                        const type = field.type || 'text';
                        const wrap = document.createElement('div');
                        fieldRows[key] = wrap;

                        const lb = document.createElement('label');
                        lb.style.cssText = 'display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.2rem;';
                        lb.innerHTML = esc(label) + (field.required ? ' <span style="color:#b91c1c">*</span>' : '');
                        wrap.appendChild(lb);

                        if (field.help) {
                            const h = document.createElement('p');
                            h.style.cssText = 'margin:0 0 0.2rem;font-size:0.75rem;color:#71717a;';
                            h.textContent = field.help;
                            wrap.appendChild(h);
                        }

                        let input;
                        if (type === 'textarea') {
                            input = document.createElement('textarea');
                            input.name = 'payload[' + key + ']';
                            input.rows = 3;
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;font-size:0.85rem;';
                        } else if (type === 'select') {
                            input = document.createElement('select');
                            input.name = 'payload[' + key + ']';
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;';
                            const o0 = document.createElement('option');
                            o0.value = '';
                            o0.textContent = '—';
                            input.appendChild(o0);
                            (field.options || []).forEach(function (o) {
                                const opt = document.createElement('option');
                                opt.value = o.value;
                                opt.textContent = o.label || o.value;
                                input.appendChild(opt);
                            });
                        } else if (type === 'multiselect') {
                            input = document.createElement('select');
                            input.name = 'payload[' + key + '][]';
                            input.multiple = true;
                            input.size = Math.min(6, Math.max(3, (field.options || []).length));
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;';
                            (field.options || []).forEach(function (o) {
                                const opt = document.createElement('option');
                                opt.value = o.value;
                                opt.textContent = o.label || o.value;
                                input.appendChild(opt);
                            });
                        } else if (type === 'checkbox') {
                            const cb = document.createElement('input');
                            cb.type = 'checkbox';
                            cb.name = 'payload[' + key + ']';
                            cb.value = '1';
                            if (field.required) cb.required = true;
                            cb.style.marginRight = '0.35rem';
                            const span = document.createElement('span');
                            span.style.display = 'flex';
                            span.style.alignItems = 'center';
                            span.appendChild(cb);
                            span.appendChild(document.createTextNode(' Yes'));
                            wrap.appendChild(span);
                            box.appendChild(wrap);
                            return;
                        } else if (type === 'file') {
                            input = document.createElement('input');
                            input.type = 'file';
                            input.name = 'payload_files[' + key + ']';
                            input.accept = '.pdf,.jpg,.jpeg,.png,.webp,image/*,application/pdf';
                            input.style.cssText = 'width:100%;padding:0.35rem 0.45rem;border:1px solid #d4d4d8;border-radius:6px;background:#fff;font-size:0.82rem;';
                        } else if (type === 'radio') {
                            const optionsWrap = document.createElement('div');
                            optionsWrap.style.cssText = 'display:flex;flex-wrap:wrap;gap:0.8rem;';
                            (field.options || []).forEach(function (o, idx) {
                                const optLabel = document.createElement('label');
                                optLabel.style.cssText = 'display:inline-flex;align-items:center;gap:0.3rem;font-size:0.84rem;';
                                const radio = document.createElement('input');
                                radio.type = 'radio';
                                radio.name = 'payload[' + key + ']';
                                radio.value = o.value;
                                if (idx === 0 && field.required) radio.required = true;
                                optLabel.appendChild(radio);
                                optLabel.appendChild(document.createTextNode(o.label || o.value));
                                optionsWrap.appendChild(optLabel);
                            });
                            wrap.appendChild(optionsWrap);
                            box.appendChild(wrap);
                            return;
                        } else {
                            input = document.createElement('input');
                            input.type = type === 'amount' || type === 'number' ? 'number' : (type === 'date' ? 'date' : (type === 'email' ? 'email' : (type === 'url' ? 'url' : (type === 'phone' ? 'tel' : 'text'))));
                            input.name = 'payload[' + key + ']';
                            input.style.cssText = 'width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;font-size:0.85rem;';
                        }

                        if (field.required && input.type !== 'hidden') input.required = true;
                        if (key === 'scheme_name' && svc.name && (input.tagName === 'INPUT' || input.tagName === 'TEXTAREA')) {
                            input.value = svc.name;
                        }
                        wrap.appendChild(input);
                        box.appendChild(wrap);
                    });

                    box.addEventListener('input', syncVisibility);
                    box.addEventListener('change', syncVisibility);
                    syncVisibility();
                    }

                    if (svc.requires_document) {
                        wrapAtt.style.display = 'block';
                        box.appendChild(wrapAtt);
                    } else {
                        wrapAtt.style.display = 'none';
                        const fieldset = box.closest('fieldset');
                        if (fieldset && wrapAtt.parentElement === box) {
                            fieldset.appendChild(wrapAtt);
                        }
                    }

                    if (svc.counts_toward_reap_support) {
                        appendReapDedicatedField(box);
                    } else if (svc.is_convergence) {
                        appendThroughReapField(box);
                    }
                }

                function refreshServiceOptionLocks() {
                    const pfx = incubateePrefix();
                    const legId = selLegacy ? parseInt(selLegacy.value || '0', 10) : 0;
                    const extraBlocked = (legId > 0 && LEGACY_PRIOR[legId] && Array.isArray(LEGACY_PRIOR[legId].blocked_service_ids))
                        ? new Set(LEGACY_PRIOR[legId].blocked_service_ids.map(function (x) { return parseInt(x, 10); }))
                        : new Set();
                    const opts = Array.from(selSvc.options || []);
                    opts.forEach(function (opt) {
                        const serviceId = parseInt(opt.value || '0', 10);
                        if (!serviceId) return;
                        const svc = serviceById.get(serviceId);
                        if (!svc) return;
                        if (!opt.dataset.baseLabel) opt.dataset.baseLabel = opt.textContent;
                        const blocked = pfx && !svc.allows_multiple && (
                            EXISTING_NON_MULTIPLE.has(pfx + ':' + serviceId) || extraBlocked.has(serviceId)
                        );
                        opt.disabled = blocked;
                        opt.textContent = blocked ? (opt.dataset.baseLabel + ' (Already assigned)') : opt.dataset.baseLabel;
                    });

                    const currentServiceId = parseInt(selSvc.value || '0', 10);
                    if (currentServiceId > 0) {
                        const currentOpt = selSvc.querySelector('option[value="' + currentServiceId + '"]');
                        if (currentOpt && currentOpt.disabled) selSvc.value = '';
                    }
                }

                selSvc.addEventListener('change', render);
                if (selSub && selSub.tagName === 'SELECT') {
                    selSub.addEventListener('change', function () {
                        if (parseInt(selSub.value || '0', 10) > 0 && selLegacy) selLegacy.value = '';
                        updateLegacyPrior();
                        renderPriorServices();
                        renderPriorMarketLinkage();
                        refreshServiceOptionLocks();
                        render();
                    });
                }
                if (selLegacy && selLegacy.tagName === 'SELECT') {
                    selLegacy.addEventListener('change', function () {
                        if (parseInt(selLegacy.value || '0', 10) > 0 && selSub && selSub.tagName === 'SELECT') selSub.value = '';
                        updateLegacyPrior();
                        renderPriorServices();
                        renderPriorMarketLinkage();
                        refreshServiceOptionLocks();
                        render();
                    });
                }
                updateLegacyPrior();
                renderPriorServices();
                renderPriorMarketLinkage();
                refreshServiceOptionLocks();
                render();
            })();

            (function () {
                const form = document.getElementById('serviceSubmitForm');
                if (!form) return;
                const SERVICES = @json($servicesJson);
                const EXISTING_NON_MULTIPLE = new Set(@json($existingNonMultiplePairs ?? []));

                const overlay = document.getElementById('submitProgressOverlay');
                const textEl = document.getElementById('submitProgressText');
                const barEl = document.getElementById('submitProgressBar');
                const fxLayer = document.getElementById('submitFireworksLayer');
                let inFlight = false;
                const STEP_PLAN = [
                    { text: 'Checking your data...', pct: 22, ms: 2200 },
                    { text: 'Reading your document...', pct: 52, ms: 2400 },
                    { text: 'Assigning to SPOC for approval...', pct: 82, ms: 2600 },
                ];

                function burstFireworks() {
                    if (!fxLayer) return;
                    const colors = ['#22c55e', '#0ea5e9', '#f97316', '#a855f7', '#ef4444', '#eab308'];
                    for (let i = 0; i < 56; i++) {
                        const dot = document.createElement('span');
                        const size = Math.floor(Math.random() * 7) + 5;
                        const angle = Math.random() * Math.PI * 2;
                        const distance = 90 + Math.random() * 190;
                        const dx = Math.cos(angle) * distance;
                        const dy = Math.sin(angle) * distance;
                        dot.style.position = 'absolute';
                        dot.style.left = (44 + Math.random() * 12) + '%';
                        dot.style.top = (32 + Math.random() * 24) + '%';
                        dot.style.width = size + 'px';
                        dot.style.height = size + 'px';
                        dot.style.borderRadius = '999px';
                        dot.style.background = colors[Math.floor(Math.random() * colors.length)];
                        dot.style.opacity = '1';
                        dot.style.transform = 'translate(-50%, -50%)';
                        dot.style.transition = 'transform 3000ms cubic-bezier(.2,.75,.2,1), opacity 3000ms ease';
                        fxLayer.appendChild(dot);
                        requestAnimationFrame(() => {
                            dot.style.transform = 'translate(calc(-50% + ' + dx + 'px), calc(-50% + ' + dy + 'px))';
                            dot.style.opacity = '0';
                        });
                        setTimeout(() => dot.remove(), 3100);
                    }
                }

                function setProgress(pct) {
                    const safePct = Math.max(3, Math.min(100, Math.round(pct)));
                    if (barEl) barEl.style.width = safePct + '%';
                    if (!textEl) return;
                    if (safePct < 20) textEl.textContent = 'Checking your data...';
                    else if (safePct < 60) textEl.textContent = 'Reading your document...';
                    else if (safePct < 95) textEl.textContent = 'Assigning to SPOC for approval...';
                    else if (safePct < 100) textEl.textContent = 'Finalizing submission...';
                }

                function resetSubmitButton() {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '';
                        submitBtn.style.cursor = '';
                    }
                }

                function duplicateBlockedSelection() {
                    const serviceEl = document.getElementById('service_id');
                    const submissionEl = document.getElementById('cfa_submission_id');
                    const legacyEl = document.getElementById('legacy_application_id');
                    if (!serviceEl) return false;
                    const serviceId = parseInt(serviceEl.value || '0', 10);
                    if (!serviceId) return false;
                    const svc = SERVICES.find(function (x) { return parseInt(x.id, 10) === serviceId; });
                    if (!svc || svc.allows_multiple) return false;
                    let pfx = '';
                    const leg = legacyEl ? parseInt(legacyEl.value || '0', 10) : 0;
                    if (leg > 0) pfx = 'l:' + leg;
                    else if (submissionEl) {
                        const cfa = parseInt(submissionEl.value || '0', 10);
                        if (cfa > 0) pfx = 'c:' + cfa;
                    }
                    if (!pfx) return false;
                    if (EXISTING_NON_MULTIPLE.has(pfx + ':' + serviceId)) return true;
                    const LEGACY_PRIOR2 = @json($legacyPriorJson ?? []);
                    if (leg > 0 && LEGACY_PRIOR2[leg] && Array.isArray(LEGACY_PRIOR2[leg].blocked_service_ids)) {
                        return LEGACY_PRIOR2[leg].blocked_service_ids.map(function (x) { return parseInt(x, 10); }).indexOf(serviceId) >= 0;
                    }
                    return false;
                }

                function runStepPlan() {
                    return new Promise(function (resolve) {
                        let idx = 0;
                        function nextStep() {
                            if (idx >= STEP_PLAN.length) return resolve();
                            const step = STEP_PLAN[idx++];
                            if (textEl) textEl.textContent = step.text;
                            if (barEl) barEl.style.width = step.pct + '%';
                            setTimeout(nextStep, step.ms);
                        }
                        nextStep();
                    });
                }

                form.addEventListener('submit', async function (e) {
                    if (inFlight) return;
                    e.preventDefault();
                    if (!form.reportValidity()) return;
                    const selectedServiceId = parseInt((document.getElementById('service_id')?.value || '0'), 10);
                    if (!selectedServiceId) {
                        alert('Please select a service before submitting.');
                        return;
                    }
                    if (duplicateBlockedSelection()) {
                        alert('This incubatee already has this service. Multiple cases are disabled for this service.');
                        return;
                    }
                    inFlight = true;

                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.style.opacity = '0.72';
                        submitBtn.style.cursor = 'not-allowed';
                    }
                    if (overlay) overlay.style.display = 'flex';
                    setProgress(8);

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', form.action, true);
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                    xhr.upload.onprogress = function (ev) {
                        if (ev.lengthComputable && ev.total > 0) setProgress((ev.loaded / ev.total) * 92);
                        else setProgress(55);
                    };
                    xhr.onerror = function () {
                        if (textEl) textEl.textContent = 'Upload failed. Please try again.';
                        if (barEl) barEl.style.width = '100%';
                        if (overlay) overlay.style.display = 'none';
                        resetSubmitButton();
                        inFlight = false;
                    };
                    xhr.onload = function () {
                        const ok = xhr.status >= 200 && xhr.status < 400;
                        stepPlanDone.then(function () {
                            if (ok) {
                                setProgress(100);
                                if (textEl) textEl.textContent = 'Submitted successfully!';
                                burstFireworks();
                                const nextUrl = xhr.responseURL || @json(route('staff.services.index'));
                                setTimeout(function () {
                                    window.location.assign(nextUrl);
                                }, 3000);
                            } else {
                                let message = 'Could not submit. Please check the form and retry.';
                                if (xhr.status === 422) {
                                    try {
                                        const body = JSON.parse(xhr.responseText || '{}');
                                        const errors = body.errors || {};
                                        const lines = Object.keys(errors).map(function (key) {
                                            const msgs = errors[key];
                                            return Array.isArray(msgs) ? msgs.join(' ') : String(msgs);
                                        }).filter(Boolean);
                                        if (lines.length) {
                                            message = lines.join('\n');
                                        }
                                    } catch (parseErr) { /* keep default message */ }
                                }
                                if (overlay) overlay.style.display = 'none';
                                resetSubmitButton();
                                inFlight = false;
                                alert(message);
                            }
                        });
                    };

                    const stepPlanDone = runStepPlan();

                    const throughReapCb = form.querySelector('input[name="payload[through_reap]"][type="checkbox"]');
                    const dedicatedReap = !throughReapCb && !!form.querySelector('input[name="payload[through_reap]"][value="1"]');
                    const reapWrap = form.querySelector('#reap_details_wrap');
                    if (reapWrap && (dedicatedReap || (throughReapCb && throughReapCb.checked))) {
                        reapWrap.querySelectorAll('input,select,textarea').forEach(function (el) {
                            el.disabled = false;
                        });
                    }

                    xhr.send(new FormData(form));
                });
            })();
        </script>
    @endif

    @push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css">
    <style>
        .ts-wrapper.single .ts-control,
        .ts-wrapper.multi .ts-control {
            padding: 0.4rem 0.55rem;
            border: 1px solid #d4d4d8;
            border-radius: 6px;
            min-height: 38px;
            background: #fff;
        }
        .ts-wrapper.focus .ts-control { border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15); }
        .ts-dropdown { border-radius: 8px; border: 1px solid #c7d2fe; box-shadow: 0 10px 24px rgba(79, 70, 229, 0.12); font-size: 0.88rem; }
        .ts-dropdown .active { background: #eef2ff; color: #1e1b4b; }
        /* Make the Service picker visually longer */
        #service_id + .ts-wrapper { flex: 1 1 32rem; min-width: 28rem; }
        #service_id + .ts-wrapper .ts-control { min-height: 42px; }
        #service_id + .ts-wrapper .ts-dropdown { min-width: 32rem; }
    </style>
    @endpush

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof TomSelect === 'undefined') return;
            ['cfa_submission_id', 'legacy_application_id', 'service_id'].forEach(function (id) {
                const el = document.getElementById(id);
                if (!el || el.tagName !== 'SELECT' || el.tomselect) return;
                const placeholder = (el.options[0] && !el.options[0].value)
                    ? el.options[0].text
                    : 'Search…';
                try {
                    new TomSelect(el, {
                        create: false,
                        allowEmptyOption: true,
                        maxOptions: 1000,
                        placeholder: placeholder,
                    });
                } catch (e) { /* leave native select as-is on failure */ }
            });
        });
    </script>
    @if (! empty($reapTargetsProgress))
        @include('partials.reap-incubatee-targets-panel-script')
    @endif
    @endpush
@endsection
