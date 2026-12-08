@php
    use App\Support\ConvergenceReapSupport;
    $throughReapValue = old('payload.through_reap', $payload[ConvergenceReapSupport::PAYLOAD_KEY] ?? null);
    $throughReapChecked = $throughReapChecked ?? ConvergenceReapSupport::payloadValueIsThroughReap($throughReapValue);
    $reapSchema = ConvergenceReapSupport::reapDetailSchema();
@endphp
<div id="reap_details_wrap" style="display:{{ $throughReapChecked ? 'flex' : 'none' }};flex-direction:column;gap:0.65rem;margin-top:0.75rem;padding-top:0.65rem;border-top:1px solid #fed7aa;">
    @include('partials.reap-incubatee-targets-panel', [
        'reapTargetsProgress' => $reapTargetsProgress ?? null,
        'reapTargetsInteractive' => true,
    ])
    @foreach ($reapSchema as $field)
        @php
            $key = $field['key'];
            $type = $field['type'] ?? 'text';
            $oldValue = old("payload.$key");
            $currentValue = is_array($oldValue) ? $oldValue : ($oldValue ?? ($payload[$key] ?? null));
        @endphp
        <div class="reap-detail-row">
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:0.2rem;">
                {{ $field['label'] }}
                @if (!empty($field['required']))
                    <span style="color:#b91c1c">*</span>
                @endif
            </label>
            @if (!empty($field['help']))
                <p style="margin:0 0 0.2rem;font-size:0.75rem;color:#71717a;">{{ $field['help'] }}</p>
            @endif

            @if ($type === 'textarea')
                <textarea
                    name="payload[{{ $key }}]"
                    rows="3"
                    data-reap-required="1"
                    style="width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;font-size:0.85rem;"
                    @if ($throughReapChecked) required @endif
                    @if (! $throughReapChecked) disabled @endif
                >{{ is_scalar($currentValue) ? (string) $currentValue : '' }}</textarea>
            @elseif ($type === 'select')
                <select
                    name="payload[{{ $key }}]"
                    data-reap-required="1"
                    style="width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;"
                    @if ($throughReapChecked) required @endif
                    @if (! $throughReapChecked) disabled @endif
                >
                    <option value="">—</option>
                    @foreach (($field['options'] ?? []) as $opt)
                        @php
                            $ov = (string) ($opt['value'] ?? '');
                            $ol = (string) ($opt['label'] ?? $ov);
                        @endphp
                        <option value="{{ $ov }}" @selected((string) $currentValue === $ov)>{{ $ol }}</option>
                    @endforeach
                </select>
            @elseif ($type === 'file')
                @php
                    $reapMatchingAttachment = null;
                    if (! empty($payload[$key]) && isset($case) && $case && $case->relationLoaded('attachments')) {
                        $reapMatchingAttachment = $case->attachments->first(
                            fn ($att) => strcasecmp((string) $att->original_name, (string) $payload[$key]) === 0
                        );
                    }
                @endphp
                <input
                    type="file"
                    name="payload_files[{{ $key }}]"
                    data-reap-required="1"
                    style="width:100%;padding:0.35rem 0.45rem;border:1px solid #d4d4d8;border-radius:6px;background:#fff;font-size:0.82rem;"
                    @if ($throughReapChecked && empty($payload[$key])) required @endif
                    @if (! $throughReapChecked) disabled @endif
                >
                @if (!empty($payload[$key]))
                    <p style="margin:0.35rem 0 0;font-size:0.74rem;color:#71717a;display:flex;flex-wrap:wrap;align-items:center;gap:0.45rem;">
                        <span>Current: {{ (string) $payload[$key] }}</span>
                        @if ($reapMatchingAttachment)
                            <button
                                type="button"
                                class="svc-doc-btn js-doc-open"
                                data-doc-url="{{ route('staff.services.attachments.download', [$case, $reapMatchingAttachment]) }}"
                                data-doc-name="{{ $reapMatchingAttachment->original_name }}"
                            >View</button>
                        @endif
                    </p>
                @endif
                <p style="margin:0.2rem 0 0;font-size:0.75rem;color:#71717a;">Any document type, max 5 MB. Leave empty to keep the current file.</p>
            @elseif (in_array($type, ['amount', 'number'], true))
                @php
                    $wordsId = 'reap_words_'.$key;
                    $amountValue = is_numeric($currentValue) ? (string) (0 + $currentValue) : '';
                @endphp
                <input
                    type="number"
                    name="payload[{{ $key }}]"
                    value="{{ $amountValue }}"
                    min="0"
                    step="{{ !empty($field['integer']) ? '1' : 'any' }}"
                    inputmode="numeric"
                    placeholder="0"
                    data-amount-words-for="{{ $wordsId }}"
                    @if (!empty($field['required'])) data-reap-required="1" @endif
                    style="width:100%;padding:0.4rem 0.5rem;border:1px solid #d4d4d8;border-radius:6px;font-size:0.85rem;"
                    @if ($throughReapChecked && !empty($field['required'])) required @endif
                    @if (! $throughReapChecked) disabled @endif
                >
                <p id="{{ $wordsId }}" hidden style="margin:0.35rem 0 0;font-size:0.78rem;font-weight:600;color:#9a3412;line-height:1.35;" aria-live="polite"></p>
            @endif
        </div>
    @endforeach
</div>
@include('partials.rupee-amount-words-script')
<script>
    if (typeof window.muyBindAmountWords === 'function') {
        window.muyBindAmountWords(document.getElementById('reap_details_wrap'));
    }
</script>
