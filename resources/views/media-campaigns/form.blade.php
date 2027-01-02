@extends('layouts.admin')

@section('title', \App\Models\MediaCampaignEntry::MODULE_LABEL)
@section('heading', \App\Models\MediaCampaignEntry::MODULE_LABEL)

@push('styles')
@include('branding-communication.partials.form-styles')
@endpush

@section('content')
<div class="bc-shell">
    @if (!empty($migrationMissing))<div class="bc-alert bc-alert--warning">Run <code>php artisan migrate</code>.</div>@endif
    @if (session('status'))<div class="bc-alert bc-alert--success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="bc-alert bc-alert--error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="bc-card">
        <h3 class="bc-card__title">New IEC &amp; Promotional Activities for MUY</h3>
        <form method="post" action="{{ route($storeRoute) }}" enctype="multipart/form-data" id="mcForm">
            @csrf
            <div class="bc-grid">
                <div class="bc-field bc-field--full">
                    <label for="campaign_title">Activity name <span class="bc-req">*</span></label>
                    <input type="text" id="campaign_title" name="campaign_title" maxlength="255" value="{{ old('campaign_title') }}" required>
                </div>
                <div class="bc-field">
                    <label for="campaign_date">Date <span class="bc-req">*</span></label>
                    <x-activity-date-input name="campaign_date" id="campaign_date" />
                </div>
                <div class="bc-field">
                    <label for="venue">Venue <span class="bc-req">*</span></label>
                    <input type="text" id="venue" name="venue" maxlength="255" value="{{ old('venue') }}" required>
                </div>
                <div class="bc-field">
                    <label for="media_type">Mode <span class="bc-req">*</span></label>
                    <select id="media_type" name="media_type" required>
                        <option value="">— Select —</option>
                        @foreach ($mediaTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('media_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bc-field">
                    <label for="channel_name">Publication / channel</label>
                    <input type="text" id="channel_name" name="channel_name" maxlength="255" value="{{ old('channel_name') }}">
                </div>
                <div class="bc-field">
                    <label for="coverage_area">District / coverage</label>
                    <input type="text" id="coverage_area" name="coverage_area" maxlength="191" value="{{ old('coverage_area') }}">
                </div>
                <div class="bc-field bc-field--full" id="mcModeFields" @if (! old('media_type')) hidden @endif>
                    <label for="mcMultimediaInput">Photos <span class="bc-req">*</span></label>
                    <input id="mcMultimediaInput" type="file" name="multimedia[]"
                        accept=".jpg,.jpeg,.png,.webp,image/*"
                        capture="environment" multiple @if (old('media_type')) required @endif>
                    <p class="bc-hint">Upload multiple photos (min 1, max {{ $maxAttachments }}). Live preview appears below before submit.</p>
                    <div id="mcMultimediaPreview" class="bc-media-preview"></div>
                </div>
                <div class="bc-field bc-field--full" id="mcNoteFields" @if (! old('media_type')) hidden @endif>
                    <label for="remarks">Short note</label>
                    <textarea id="remarks" name="remarks" maxlength="5000">{{ old('remarks') }}</textarea>
                </div>
            </div>
            <div class="bc-actions">
                <button type="submit" class="bc-submit">Save entry</button>
                <a href="{{ route($dashboardRoute) }}" class="bc-link">View dashboard</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const mode = document.getElementById('media_type');
    const photoWrap = document.getElementById('mcModeFields');
    const noteWrap = document.getElementById('mcNoteFields');
    const input = document.getElementById('mcMultimediaInput');
    const preview = document.getElementById('mcMultimediaPreview');
    const maxFiles = {{ (int) $maxAttachments }};
    let selectedFiles = [];

    function toggleModeFields() {
        const selected = !!(mode && mode.value);
        if (photoWrap) photoWrap.hidden = !selected;
        if (noteWrap) noteWrap.hidden = !selected;
        if (input) input.required = selected;
    }

    function renderPreview() {
        if (!preview) return;
        preview.innerHTML = '';
        selectedFiles.forEach(function (file, idx) {
            const wrap = document.createElement('div');
            wrap.style.cssText = 'position:relative;';
            const img = document.createElement('img');
            img.className = 'bc-media-thumb';
            img.src = URL.createObjectURL(file);
            img.alt = file.name || 'Photo';
            wrap.appendChild(img);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.style.cssText = 'position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:999px;border:none;background:#b91c1c;color:#fff;font-weight:700;cursor:pointer;';
            remove.addEventListener('click', function () {
                selectedFiles.splice(idx, 1);
                syncInput();
                renderPreview();
            });
            wrap.appendChild(remove);
            preview.appendChild(wrap);
        });
    }

    function syncInput() {
        if (!input || typeof DataTransfer === 'undefined') return;
        const dt = new DataTransfer();
        selectedFiles.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
    }

    mode?.addEventListener('change', toggleModeFields);
    toggleModeFields();

    input?.addEventListener('change', function () {
        const incoming = Array.from(input.files || []).filter(function (file) {
            return file.type.startsWith('image/') || /\.(jpe?g|png|webp)$/i.test(file.name || '');
        });
        selectedFiles = incoming.slice(0, maxFiles);
        if (incoming.length > maxFiles) {
            alert('Maximum ' + maxFiles + ' photos allowed.');
        }
        syncInput();
        renderPreview();
    });
})();
</script>
@endpush
