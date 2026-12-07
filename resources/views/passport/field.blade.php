<div class="ops-field" @if ($key === 'issuance_reason_other' && !empty($toggleReasonOther)) id="passport-reason-other-wrap" hidden @endif>
    <label for="{{ ($idPrefix ?? 'passport-field-') . $key }}">{{ $label }}</label>
    @if ($key === 'issuance_reason')
        <select class="form-control" id="{{ ($idPrefix ?? 'passport-field-') . $key }}" name="{{ $key }}" @required($required)>
            <option value="">اختر السبب</option>
            @foreach (\App\Models\PassportApplication::ISSUANCE_REASONS as $option => $text)
                <option value="{{ $option }}" @selected($value === $option)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <input class="form-control" id="{{ ($idPrefix ?? 'passport-field-') . $key }}" name="{{ $key }}" value="{{ $value }}" @required($required)>
    @endif
</div>
