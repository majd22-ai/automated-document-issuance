@extends('layouts.public')
@section('title', 'طلبات إصدار الجوازات')
@section('content')
<main class="container" dir="rtl">
    <h1>طلبات إصدار الجوازات</h1>
    @if (auth()->user()->role === 'admin')
        <a class="btn btn-secondary" href="{{ route('admin.passport.manage') }}">إدارة مكاتب الجوازات</a>
    @endif
    <table>
        <thead><tr><th>رقم الطلب</th><th>صاحب الجواز</th><th>المكتب</th><th>الحالة</th></tr></thead>
        <tbody>
            @forelse ($applications as $passport)
                <tr><td><a href="{{ route(auth()->user()->role.'.passport.show', $passport) }}">{{ $passport->application_number }}</a></td><td>{{ $passport->holderName() }}</td><td>{{ $passport->office->name }}</td><td>{{ $passport->statusLabel() }}</td></tr>
            @empty
                <tr><td colspan="4">لا توجد طلبات متاحة.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $applications->links() }}
</main>
@endsection
