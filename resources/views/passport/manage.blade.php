@extends('layouts.public')
@section('title', 'إدارة مكاتب الجوازات')
@section('content')
<main class="container" dir="rtl">
    <h1>إدارة مكاتب الجوازات</h1>
    @include('operations.messages')
    <a class="btn btn-outline" href="{{ route('admin.passport.index') }}">عرض الطلبات</a>
    <form method="get"><label>المكتب <select name="office">
        @foreach ($offices as $choice)<option value="{{ $choice->id }}" @selected($office?->id === $choice->id)>{{ $choice->name }} · {{ $choice->applications_count }}</option>@endforeach
    </select></label><button class="btn btn-outline">عرض المكتب</button></form>
    <details class="card"><summary>إضافة مكتب جوازات</summary>
        @include('passport.office-form', ['record' => null])
    </details>
    @if ($office)
        <details class="card"><summary>تعديل المكتب</summary>
            @include('passport.office-form', ['record' => $office])
        </details>
        <section class="card">
            <h2>الموظفون وصلاحيات المكتب</h2>
            <form method="post" action="{{ route('admin.passport.manage.store') }}">
                @csrf
                <input type="hidden" name="kind" value="member"><input type="hidden" name="office_id" value="{{ $office->id }}">
                <label>الموظف <select name="user_id" required><option value="">اختر موظفًا</option>
                    @foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach
                </select></label>
                @foreach (\App\Http\Controllers\PassportAdminController::PERMISSIONS as $key => $label)
                    <label><input type="checkbox" name="{{ $key }}" value="1"> {{ $label }}</label>
                @endforeach
                <label><input type="checkbox" name="is_active" value="1" checked> عضوية نشطة</label>
                <button class="btn btn-primary">حفظ الصلاحيات المحددة للموظف</button>
            </form>
            <ul>
                @foreach ($members as $member)
                    <li>{{ $member->employee->name }} · {{ $member->is_active ? 'نشط' : 'معطل' }} ·
                    {{ collect(\App\Http\Controllers\PassportAdminController::PERMISSIONS)->filter(fn ($label, $key) => $member->{$key})->implode('، ') }}</li>
                @endforeach
            </ul>
        </section>
        <section class="card">
            <h2>فترات المواعيد والطاقة الاستيعابية</h2>
            <form method="post" action="{{ route('admin.passport.manage.store') }}">
                @csrf
                <input type="hidden" name="kind" value="schedule"><input type="hidden" name="office_id" value="{{ $office->id }}">
                <label>التاريخ <input type="date" name="schedule_date" required></label>
                <label>بداية الفترة <input type="time" name="start_time" required></label>
                <label>نهاية الفترة <input type="time" name="end_time" required></label>
                <label>عدد المواعيد <input type="number" name="capacity" min="1" required></label>
                <label><input type="checkbox" name="is_active" value="1" checked> الفترة متاحة</label>
                <button class="btn btn-primary">حفظ الفترة</button>
            </form>
            <ul>
                @foreach ($schedules as $schedule)
                    <li>{{ $schedule->schedule_date->format('Y-m-d') }} · <bdi>{{ $schedule->start_time }}–{{ $schedule->end_time }}</bdi> · {{ $schedule->booked_count }} / {{ $schedule->capacity }} · {{ $schedule->is_active ? 'متاحة' : 'معطلة' }}</li>
                @endforeach
            </ul>
            {{ $schedules->links() }}
        </section>
    @endif
    <section class="card">
        <h2>رسوم إصدار الجواز</h2>
        <form method="post" action="{{ route('admin.passport.manage.store') }}">
            @csrf
            <input type="hidden" name="kind" value="fee">
            <label>المبلغ <input name="amount" type="number" min="0.01" step="0.01" required></label>
            <label>العملة <input name="currency" value="ريال يمني" required></label>
            <label>تاريخ السريان <input type="date" name="effective_from" value="{{ today()->format('Y-m-d') }}" required></label>
            <button class="btn btn-primary">إضافة تعرفة</button>
        </form>
        <ul>@foreach ($fees as $fee)<li>{{ $fee->amount }} {{ $fee->currency }} · {{ $fee->effective_from->format('Y-m-d') }}</li>@endforeach</ul>
    </section>
    <section class="card">
        <h2>إحصاءات الطلبات والفواتير</h2>
        <ul>@forelse ($states as $state => $total)<li>{{ \App\Enums\PassportApplicationStatus::tryFrom($state)?->label() ?? $state }} · {{ $total }}</li>@empty<li>لا توجد طلبات.</li>@endforelse</ul>
        <table><thead><tr><th>الطلب</th><th>المبلغ</th><th>حالة السداد</th></tr></thead><tbody>
        @foreach ($invoices as $invoice)
            <tr><td><a href="{{ route('admin.passport.show', $invoice) }}">{{ $invoice->application_number }}</a></td><td>{{ $invoice->serviceRequest->charge->amount }} {{ $invoice->serviceRequest->charge->currency }}</td><td>{{ $invoice->payment_status === 'paid' ? 'مدفوعة' : 'مستحقة' }}</td></tr>
        @endforeach
        </tbody></table>
        <a class="btn btn-outline" href="{{ route('admin.audit-logs.index') }}">سجل العمليات</a>
    </section>
</main>
@endsection
