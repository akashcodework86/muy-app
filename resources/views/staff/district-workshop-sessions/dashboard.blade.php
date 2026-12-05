@extends('layouts.admin')

@section('title', 'District level workshop dashboard')
@section('heading', 'District level workshop')

@push('styles')
<style>
    .tp-shell { display:flex; flex-direction:column; gap:1.25rem; }
    .tp-alert { border-radius:12px; padding:0.85rem 1rem; font-size:0.88rem; }
    .tp-alert--warning { background:#fffbeb; border:1px solid #fde68a; color:#92400e; }
    .tp-alert--success { background:#f0fdf4; border:1px solid #86efac; color:#166534; }
    .tp-stat-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:0.85rem; }
    .tp-stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:0.9rem 1rem; }
    .tp-stat-card__label { font-size:0.74rem; color:#64748b; text-transform:uppercase; letter-spacing:0.06em; font-weight:700; }
    .tp-stat-card__value { margin-top:0.3rem; font-size:1.25rem; font-weight:800; color:#0f172a; }
    .tp-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:1.25rem 1.35rem; }
    .tp-filters { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:0.85rem; align-items:end; }
    .tp-filter-field { display:flex; flex-direction:column; gap:0.35rem; min-width:0; }
    .tp-filter-field label { font-size:0.78rem; font-weight:700; color:#0f172a; }
    .tp-filter-field input,
    .tp-filter-field select { width:100%; box-sizing:border-box; border:1px solid #cbd5e1; border-radius:8px; padding:0.55rem 0.65rem; font-size:0.88rem; }
    .tp-filter-actions { display:flex; flex-wrap:wrap; gap:0.55rem; align-items:center; }
    .tp-btn { border:none; border-radius:8px; background:#4f46e5; color:#fff; padding:0.58rem 0.9rem; font-weight:700; cursor:pointer; font-size:0.88rem; }
    .tp-btn--secondary { display:inline-flex; align-items:center; padding:0.58rem 0.9rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff; color:#334155; text-decoration:none; font-size:0.88rem; font-weight:600; }
    .tp-table-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; overflow:auto; }
    .tp-table { width:100%; border-collapse:collapse; font-size:0.84rem; }
    .tp-table thead tr { background:#f8fafc; }
    .tp-table th,
    .tp-table td { text-align:left; padding:0.7rem 0.75rem; border-bottom:1px solid #e2e8f0; vertical-align:top; }
    .tp-table tbody tr:last-child td { border-bottom:none; }
    .tp-row-actions { display:flex; gap:0.55rem; align-items:center; flex-wrap:wrap; }
    .tp-btn--view {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0.42rem 0.8rem;
        border-radius:8px;
        border:1px solid #c7d2fe;
        background:#eef2ff;
        color:#3730a3;
        text-decoration:none;
        font-size:0.8rem;
        font-weight:800;
        box-shadow:0 4px 12px rgba(79,70,229,0.12);
    }
    .tp-btn--view:hover { background:#e0e7ff; color:#312e81; }
    .tp-btn--edit {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0.42rem 0.8rem;
        border-radius:8px;
        border:1px solid #cbd5e1;
        background:#fff;
        color:#334155;
        text-decoration:none;
        font-size:0.8rem;
        font-weight:700;
    }
    .tp-btn--edit:hover { background:#f8fafc; }
    .tp-btn--delete {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:0.42rem 0.8rem;
        border-radius:8px;
        border:1px solid #fecaca;
        background:#fff;
        color:#b91c1c;
        font-size:0.8rem;
        font-weight:700;
        cursor:pointer;
        font-family:inherit;
    }
    .tp-btn--delete:hover { background:#fef2f2; }
    .tp-delete-inline { display:inline; margin:0; }
    .tp-admin-delete-setting { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; }
    .tp-admin-delete-setting p { margin:.25rem 0 0; color:#64748b; font-size:.82rem; }
    .tp-empty { padding:1rem; color:#64748b; }
    .tp-brief { color:#64748b; font-size:0.8rem; line-height:1.4; margin-top:0.2rem; max-width:24rem; }
    .ees-ws-pill {
        display:inline-flex;
        align-items:center;
        padding:0.2rem 0.55rem;
        border-radius:999px;
        font-size:0.74rem;
        font-weight:800;
        white-space:nowrap;
    }
    .ees-ws-pill--virtual { background:#e0f2fe; color:#0369a1; border:1px solid #7dd3fc; }
    .ees-ws-pill--physical { background:#ecfdf5; color:#047857; border:1px solid #6ee7b7; }
    .ees-dash-att { display:flex; flex-direction:column; gap:0.55rem; align-items:flex-start; min-width:0; }
    .ees-dash-att__doc-btn {
        display:inline-flex; align-items:center; gap:0.35rem;
        padding:0.38rem 0.65rem; border-radius:8px; border:1px solid #c7d2fe;
        background:#eef2ff; color:#3730a3; font-size:0.78rem; font-weight:800;
        cursor:pointer; font-family:inherit;
        box-shadow:0 2px 8px rgba(79,70,229,0.1);
    }
    .ees-dash-att__doc-btn:hover { background:#e0e7ff; color:#312e81; }
    .ees-dash-att__doc-icon { display:inline-flex; flex-shrink:0; }
    .ees-dash-att__no-doc { font-size:0.76rem; color:#94a3b8; font-weight:600; }
    .ees-dash-photos { display:flex; flex-wrap:wrap; gap:0.35rem; align-items:center; max-width:220px; }
    .ees-dash-photo {
        width:40px; height:40px; object-fit:cover;
        border-radius:6px; border:1px solid #e2e8f0; cursor:pointer; background:#f8fafc;
    }
    .ees-dash-photo-more {
        display:inline-flex; align-items:center; justify-content:center;
        min-width:40px; height:40px; padding:0 0.35rem; border-radius:6px;
        background:#f1f5f9; border:1px solid #e2e8f0;
        font-size:0.72rem; font-weight:800; color:#475569;
    }
    .ees-dash-photos-empty { font-size:0.76rem; color:#94a3b8; }
    .tp-table tfoot tr { background:#f8fafc; }
    .tp-table tfoot td { font-weight:800; color:#0f172a; border-top:2px solid #cbd5e1; }
</style>
@endpush

@section('content')
<div class="tp-shell">
    @if (!empty($migrationMissing))
        <div class="tp-alert tp-alert--warning">
            <strong>District workshop sessions table not found.</strong> Run <code>php artisan migrate</code> first.
        </div>
    @endif

    @if (session('status'))
        <div class="tp-alert tp-alert--success">
            {{ session('status') }}
        </div>
    @endif

    @if (($currentRole ?? auth()->user()->role) === 'state_admin' && empty($migrationMissing))
        <div class="tp-card tp-admin-delete-setting">
            <div>
                <strong>State Admin deletion: {{ !empty($stateAdminDeleteEnabled) ? 'Enabled' : 'Disabled' }}</strong>
                <p>When enabled, State Admin can permanently delete workshop entries and their uploaded files. District staff and State Staff cannot use this control.</p>
            </div>
            <form method="post" action="{{ route('admin.district-workshop-sessions.delete-setting', request()->query()) }}">
                @csrf
                <input type="hidden" name="enabled" value="{{ !empty($stateAdminDeleteEnabled) ? '0' : '1' }}">
                <button type="submit" class="{{ !empty($stateAdminDeleteEnabled) ? 'tp-btn--secondary' : 'tp-btn' }}">
                    {{ !empty($stateAdminDeleteEnabled) ? 'Disable deletion' : 'Enable deletion' }}
                </button>
            </form>
        </div>
    @endif

    @php
        $totalBatches = (!empty($isPaginated) && $rows instanceof \Illuminate\Contracts\Pagination\Paginator)
            ? (int) (($rows instanceof \Illuminate\Pagination\LengthAwarePaginator) ? $rows->total() : $rows->count())
            : (int) (is_countable($rows) ? count($rows) : 0);
    @endphp

    <div class="tp-stat-grid">
        <div class="tp-stat-card">
            <div class="tp-stat-card__label">Total Sessions</div>
            <div class="tp-stat-card__value">{{ number_format($totalBatches) }}</div>
        </div>
        <div class="tp-stat-card">
            <div class="tp-stat-card__label">Total Male</div>
            <div class="tp-stat-card__value">{{ number_format((int) ($totals['male'] ?? 0)) }}</div>
        </div>
        <div class="tp-stat-card">
            <div class="tp-stat-card__label">Total Female</div>
            <div class="tp-stat-card__value">{{ number_format((int) ($totals['female'] ?? 0)) }}</div>
        </div>
        <div class="tp-stat-card">
            <div class="tp-stat-card__label">Total Participants</div>
            <div class="tp-stat-card__value">{{ number_format((int) ($totals['participants'] ?? 0)) }}</div>
        </div>
    </div>

    <div class="tp-card">
        <form method="get" class="tp-filters">
            <div class="tp-filter-field">
                <label>Search</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="tp-filter-field">
                <label>Year</label>
                <select name="event_year">
                    <option value="">All</option>
                    @foreach (($yearOptions ?? []) as $yearOption)
                        <option value="{{ $yearOption }}" @selected((string) ($filters['event_year'] ?? '') === (string) $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tp-filter-field">
                <label>Month</label>
                <select name="event_month">
                    <option value="">All</option>
                    @foreach (($monthOptions ?? []) as $monthValue => $monthLabel)
                        <option value="{{ $monthValue }}" @selected((string) ($filters['event_month'] ?? '') === (string) $monthValue)>{{ $monthLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tp-filter-field">
                <label>From</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="tp-filter-field">
                <label>To</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="tp-filter-actions">
                <button type="submit" class="tp-btn">Filter</button>
                @if (!empty($exportRoute))
                    <a href="{{ route($exportRoute, request()->query()) }}" class="tp-btn--secondary">Excel Export</a>
                @endif
                @if (auth()->user()->role === 'district_staff')
                    <a href="{{ route('staff.district-workshop-sessions.create') }}" class="tp-btn--secondary">New entry</a>
                @endif
            </div>
        </form>
    </div>

    @php
        $dwsAttachmentRoute = match ($currentRole ?? auth()->user()->role) {
            'state_admin' => 'admin.district-workshop-sessions.attachment',
            'state_staff' => 'spoc.district-workshop-sessions.attachment',
            default => 'staff.district-workshop-sessions.attachment',
        };
    @endphp

    <div class="tp-table-card">
        <table class="tp-table">
            <thead>
            <tr>
                <th>Sr. No.</th>
                <th>Date of Session</th>
                <th>Session Taken By</th>
                <th>District</th>
                <th>Block</th>
                <th>Gram panchayat</th>
                <th>Workshop</th>
                <th>Venue</th>
                <th>Notes</th>
                <th>Male</th>
                <th>Female</th>
                <th>Total</th>
                <th>Participant rows</th>
                <th>Attendance sheet</th>
                <th>Images</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                @php
                    $rowNumber = (!empty($isPaginated) && $rows instanceof \Illuminate\Contracts\Pagination\Paginator)
                        ? ((int) ($rows->firstItem() ?? 1) + $loop->index)
                        : ($loop->iteration);
                @endphp
                <tr>
                    <td>{{ $rowNumber }}</td>
                    <td>{{ $row->event_date?->format('d M Y') ?: 'NA' }}</td>
                    <td>{{ $row->submitted_by_name }}</td>
                    <td>{{ $row->district_name ?: ($row->district?->name ?? 'NA') }}</td>
                    <td>@include('staff.partials.workshop-participants.dashboard-block-cell', ['row' => $row])</td>
                    <td>@include('staff.partials.workshop-participants.dashboard-gp-cell', ['row' => $row])</td>
                    <td>
                        <span class="ees-ws-pill {{ ($row->workshop_mode ?? '') === 'virtual' ? 'ees-ws-pill--virtual' : 'ees-ws-pill--physical' }}">
                            {{ $row->formatted_workshop_mode }}
                        </span>
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($row->display_venue, 80) ?: '—' }}</td>
                    <td>
                        @if ($row->notes)
                            <div class="tp-brief">{{ \Illuminate\Support\Str::limit($row->notes, 120) }}</div>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ number_format((int) ($row->male_participants ?? 0)) }}</td>
                    <td>{{ number_format((int) ($row->female_participants ?? 0)) }}</td>
                    <td>{{ number_format($row->totalParticipantCount()) }}</td>
                    <td>@include('staff.partials.workshop-participants.dashboard-rows-cell', ['row' => $row])</td>
                    <td>
                        @include('staff.district-workshop-sessions.partials.dashboard-attendance-cell', [
                            'row' => $row,
                            'attachmentRouteName' => $dwsAttachmentRoute,
                            'countsOnly' => true,
                        ])
                    </td>
                    <td>
                        @include('staff.district-workshop-sessions.partials.dashboard-photos-cell', [
                            'row' => $row,
                            'attachmentRouteName' => $dwsAttachmentRoute,
                        ])
                    </td>
                    <td>
                        <div class="tp-row-actions">
                            <a class="tp-btn--view" href="{{ match ($currentRole ?? auth()->user()->role) {
                                'state_admin' => route('admin.district-workshop-sessions.show', $row),
                                'state_staff' => route('spoc.district-workshop-sessions.show', $row),
                                default => route('staff.district-workshop-sessions.show', $row),
                            } }}">View</a>
                            @if (($currentRole ?? auth()->user()->role) === 'state_admin' && !empty($stateAdminDeleteEnabled))
                                <form
                                    class="tp-delete-inline"
                                    method="post"
                                    action="{{ route('admin.district-workshop-sessions.destroy', array_merge(['districtWorkshopSession' => $row], request()->query())) }}"
                                    onsubmit="return confirm('Permanently delete this workshop entry and its uploaded files? This cannot be undone.');"
                                >
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="tp-btn--delete">Delete</button>
                                </form>
                            @endif
                            @if (auth()->user()->role === 'district_staff' && (int) $row->submitted_by_user_id === (int) auth()->id())
                                <a class="tp-btn--edit" href="{{ route('staff.district-workshop-sessions.edit', $row) }}">Edit</a>
                                <form
                                    class="tp-delete-inline"
                                    method="post"
                                    action="{{ route('staff.district-workshop-sessions.destroy', $row) }}"
                                    onsubmit="return confirm('Delete this district workshop entry permanently?');"
                                >
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="tp-btn--delete">Delete</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="16" class="tp-empty">No entries found.</td>
                </tr>
            @endforelse
            </tbody>
            @if (($rows instanceof \Countable ? count($rows) : 0) > 0)
            <tfoot>
            <tr>
                <td colspan="9"><strong>Total (all filtered entries)</strong></td>
                <td>{{ number_format((int) ($totals['male'] ?? 0)) }}</td>
                <td>{{ number_format((int) ($totals['female'] ?? 0)) }}</td>
                <td>{{ number_format((int) ($totals['participants'] ?? 0)) }}</td>
                <td colspan="4"></td>
            </tr>
            </tfoot>
            @endif
        </table>
    </div>

    @if (!empty($isPaginated) && $rows instanceof \Illuminate\Contracts\Pagination\Paginator && $rows->hasPages())
        <div>{{ $rows->links() }}</div>
    @endif

    @include('staff.technical-trainings.partials.attendance-media-preview', [
        'mediaItems' => [],
        'attachmentRoute' => $dwsAttachmentRoute,
        'record' => \App\Models\DistrictWorkshopSession::make(),
        'showEmptyMessage' => false,
    ])
</div>
@endsection
