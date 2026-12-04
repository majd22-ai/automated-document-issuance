<label>{{ $label }}
    @if ($key === 'issuance_reason')
        <select name="{{ $key }}" @required($required)>
            <option value="">اختر السبب</option>
            @foreach (\App\Models\PassportApplication::ISSUANCE_REASONS as $option => $text)
                <option value="{{ $option }}" @selected($value === $option)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <input name="{{ $key }}" value="{{ $value }}" @required($required)>
    @endif
</label>
