@foreach($fields as $field)
  @php
    $fieldValue = old('data.'.$field['key'], $draftData[$field['key']] ?? ($prefillMap[$field['key']] ?? null));
    $fieldValue = is_scalar($fieldValue) ? $fieldValue : '';
  @endphp
  <div class="form-group"><label class="form-label" for="request-{{ $field['key'] }}">{{ $field['label'] }} {{ $field['required'] ? '(مطلوب)' : '(اختياري)' }}</label>
    @if($field['type'] === 'textarea')
      <textarea class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" maxlength="{{ $field['max_length'] ?? 1000 }}" @required($field['required'])>{{ $fieldValue }}</textarea>
    @elseif($field['type'] === 'select')
      <select class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" @required($field['required'])>
        <option value="">-- اختر --</option>
        @foreach($field['options'] ?? [] as $option)
          <option value="{{ $option }}" @selected($fieldValue === $option)>{{ $option }}</option>
        @endforeach
      </select>
    @else
      <input class="form-control" id="request-{{ $field['key'] }}" name="data[{{ $field['key'] }}]" type="{{ ['text' => 'text', 'integer' => 'number', 'date' => 'date'][$field['type']] }}" value="{{ $fieldValue }}" @if($field['type'] === 'text') maxlength="{{ $field['max_length'] ?? 1000 }}" @endif @required($field['required'])>
    @endif
  </div>
@endforeach
