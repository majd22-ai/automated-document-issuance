@extends('layouts.public')
@section('title', 'تفعيل حسابي إلكترونيًا')
@push('scripts')<script src="{{ asset('js/remote-activation.js') }}?v={{ filemtime(public_path('js/remote-activation.js')) }}" defer></script>@endpush
@section('content')
<section class="section"><div class="container"><article class="card" style="padding:clamp(18px,4vw,36px);max-width:900px;margin:auto">@include('citizen.partials.account-status-body', ['citizen' => $citizen, 'activationRequest' => $activationRequest, 'inModal' => false])</article></div></section>
@endsection
