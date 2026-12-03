@extends('layouts.admin')

@section('title', 'New event entry — 10.6')
@section('heading', 'Events / Seminars / Workshops (10.6)')

@section('content')
<div style="max-width:980px;margin:0 auto;display:grid;gap:1rem;">
    @if (session('status'))
        <div style="padding:0.9rem 1rem;border-radius:10px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" style="padding:0.9rem 1rem;border-radius:10px;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;">
            <strong>Please check the form:</strong>
            <ul style="margin:0.4rem 0 0 1.2rem;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <section style="background:#fff;border:1px solid #dbe3ee;border-radius:16px;padding:1.3rem;">
        <p style="margin:0 0 1rem;color:#64748b;">Saved entries count immediately toward indicator 10.6 and are visible to State Admin, State Staff, Hub Admin, and District Staff.</p>
        <form method="post" action="{{ route('spoc.event-seminars.store') }}" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;">
            @csrf
            <label style="display:grid;gap:0.4rem;font-weight:700;">Name of event *
                <input name="event_name" value="{{ old('event_name') }}" required maxlength="255" style="padding:0.7rem;border:1px solid #cbd5e1;border-radius:8px;">
            </label>
            <label style="display:grid;gap:0.4rem;font-weight:700;">Date of event *
                <input type="date" name="event_date" value="{{ old('event_date') }}" required max="{{ now()->toDateString() }}" style="padding:0.7rem;border:1px solid #cbd5e1;border-radius:8px;">
            </label>
            <label style="display:grid;gap:0.4rem;font-weight:700;grid-column:1/-1;">Venue *
                <input name="venue" value="{{ old('venue') }}" required maxlength="255" style="padding:0.7rem;border:1px solid #cbd5e1;border-radius:8px;">
            </label>
            <label style="display:grid;gap:0.4rem;font-weight:700;grid-column:1/-1;">Brief about the event *
                <textarea name="brief" rows="5" required maxlength="5000" style="padding:0.7rem;border:1px solid #cbd5e1;border-radius:8px;resize:vertical;">{{ old('brief') }}</textarea>
            </label>
            <label style="display:grid;gap:0.4rem;font-weight:700;grid-column:1/-1;">Photographs *
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
                <small style="font-weight:400;color:#64748b;">Upload 1–10 JPG, PNG, or WebP photos; maximum 5 MB each.</small>
            </label>
            <div style="grid-column:1/-1;display:flex;gap:0.7rem;align-items:center;">
                <button type="submit" style="border:0;border-radius:8px;background:#4f46e5;color:#fff;padding:0.7rem 1rem;font-weight:700;cursor:pointer;">Save event entry</button>
                <a href="{{ route('event-seminars.index') }}" style="color:#4f46e5;font-weight:700;text-decoration:none;">View all entries</a>
            </div>
        </form>
    </section>
</div>
@endsection
