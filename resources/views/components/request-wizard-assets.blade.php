@once
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/identity-card-wizard.css') }}?v={{ filemtime(public_path('css/identity-card-wizard.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/request-wizard.css') }}?v={{ filemtime(public_path('css/request-wizard.css')) }}">
  @endpush
  @push('scripts')
    <script src="{{ asset('js/request-wizard.js') }}?v={{ filemtime(public_path('js/request-wizard.js')) }}" defer></script>
  @endpush
@endonce
