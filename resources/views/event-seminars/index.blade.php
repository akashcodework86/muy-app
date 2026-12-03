@extends('layouts.admin')

@section('title', 'Events / Seminars / Workshops — 10.6')
@section('heading', 'Events / Seminars / Workshops (10.6)')

@section('content')
<div style="display:grid;gap:1rem;">
    @if (session('status'))
        <div style="padding:0.9rem 1rem;border-radius:10px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;">{{ session('status') }}</div>
    @endif
    <section style="background:#fff;border:1px solid #dbe3ee;border-radius:14px;padding:1rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
        <div><strong>Indicator 10.6 event register</strong><div style="color:#64748b;margin-top:0.25rem;">Entries are statewide, count on save, and can be viewed by all staff roles.</div></div>
        @if ($canCreate)
            <a href="{{ route('spoc.event-seminars.create') }}" style="display:inline-block;padding:0.65rem 0.9rem;border-radius:8px;background:#4f46e5;color:#fff;font-weight:700;text-decoration:none;">+ Add event entry</a>
        @endif
    </section>
    <form method="get" action="{{ route('event-seminars.index') }}" style="background:#fff;border:1px solid #dbe3ee;border-radius:14px;padding:1rem;display:flex;gap:0.75rem;align-items:end;flex-wrap:wrap;">
        <label style="display:grid;gap:0.3rem;">Search
            <input name="q" value="{{ $filters['q'] }}" placeholder="Event, venue, brief, submitter" style="padding:0.6rem;border:1px solid #cbd5e1;border-radius:8px;min-width:250px;">
        </label>
        <label style="display:grid;gap:0.3rem;">From date <input type="date" name="from" value="{{ $filters['from'] }}" style="padding:0.55rem;border:1px solid #cbd5e1;border-radius:8px;"></label>
        <label style="display:grid;gap:0.3rem;">To date <input type="date" name="to" value="{{ $filters['to'] }}" style="padding:0.55rem;border:1px solid #cbd5e1;border-radius:8px;"></label>
        <button type="submit" style="padding:0.62rem 0.9rem;border:0;border-radius:8px;background:#0f172a;color:#fff;font-weight:700;cursor:pointer;">Filter</button>
        <a href="{{ route('event-seminars.index') }}" style="padding:0.62rem 0.9rem;border:1px solid #cbd5e1;border-radius:8px;color:#334155;text-decoration:none;">Clear</a>
    </form>
    <section style="background:#fff;border:1px solid #dbe3ee;border-radius:14px;overflow:hidden;">
        <div style="padding:0.9rem 1rem;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-weight:700;">{{ $rows->total() }} event entr{{ $rows->total() === 1 ? 'y' : 'ies' }}</div>
        @forelse ($rows as $row)
            <article style="padding:1rem;border-bottom:1px solid #e2e8f0;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:0.8rem;">
                <div>
                    <h2 style="font-size:1.05rem;margin:0 0 0.3rem;color:#0f172a;">{{ $row->event_name }}</h2>
                    <div style="color:#475569;font-size:0.9rem;">{{ $row->event_date?->format('d M Y') }} · {{ $row->venue }}</div>
                    <p style="white-space:pre-line;margin:0.65rem 0;color:#334155;">{{ $row->brief }}</p>
                    <small style="color:#64748b;">Entered by {{ $row->submitted_by_name }}</small>
                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.65rem;">
                        @foreach ((array) $row->photos_json as $index => $photo)
                            <a href="{{ route('event-seminars.photo', [$row, $index]) }}" target="_blank" rel="noopener" aria-label="Open event photo {{ $index + 1 }}">
                                <img src="{{ route('event-seminars.photo', [$row, $index]) }}" alt="Event photograph {{ $index + 1 }}" loading="lazy" style="width:96px;height:72px;object-fit:cover;border-radius:7px;border:1px solid #cbd5e1;">
                            </a>
                        @endforeach
                    </div>
                </div>
                <span style="white-space:nowrap;font-size:0.8rem;font-weight:700;color:#047857;background:#dcfce7;border-radius:999px;padding:0.3rem 0.6rem;height:max-content;">Counted in 10.6</span>
            </article>
        @empty
            <p style="padding:1rem;color:#64748b;">No event entries yet.</p>
        @endforelse
        @if ($rows->hasPages())
            <div style="padding:1rem;">{{ $rows->links() }}</div>
        @endif
    </section>
</div>
@endsection
