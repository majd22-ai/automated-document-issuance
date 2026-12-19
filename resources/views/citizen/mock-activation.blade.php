@extends('layouts.public')
@section('title','استكمال تفعيل حسابي')
@push('styles')<link rel="stylesheet" href="{{ asset('css/account-activation.css') }}?v={{ filemtime(public_path('css/account-activation.css')) }}">@endpush
@push('scripts')<script src="{{ asset('js/linked-registration.js') }}?v={{ filemtime(public_path('js/linked-registration.js')) }}" defer></script>@endpush
@section('content')
<section class="section account-activation" dir="rtl"><div class="container"><article class="card activation-card">@include('citizen.partials.mock-activation-body', ['citizen' => $citizen, 'activationRequest' => $activationRequest, 'inModal' => false])</article></div></section>
@endsection
