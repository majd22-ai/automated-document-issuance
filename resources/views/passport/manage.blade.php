@extends('layouts.public')
@section('title', 'إدارة مكاتب وخدمات الجوازات')
@section('content')
<section class="ops-section">
<div class="container" dir="rtl">
    <div class="ops-page-head">
        <h1>إدارة مكاتب وخدمات الجوازات (لوحة الإدارة)</h1>
        <p class="ops-help">بيانات المكاتب الافتراضية تجريبية لأغراض المشروع الأكاديمي وليست إحصاءات حكومية رسمية.</p>
        <div class="ops-toolbar">
            <a class="btn btn-primary" href="{{ route('admin.passport.index') }}">عرض والبحث في جميع طلبات الجوازات</a>
            <a class="btn btn-outline" href="{{ route('admin.dashboard') }}">العودة للوحة الإدارة</a>
        </div>
    </div>

    @include('operations.messages')

    <div class="ops-grid" style="margin-block:1rem;">
        <article class="card ops-card ops-metric"><strong>{{ $totalApplications }}</strong><p>إجمالي الطلبات (حسب المكتب المحدد/الكل)</p></article>
        <article class="card ops-card ops-metric"><strong>{{ $officeStats['active_offices'] }} / {{ $officeStats['total_offices'] }}</strong><p>المكاتب الفعّالة</p></article>
        <article class="card ops-card ops-metric"><strong>{{ $officeStats['accepting_offices'] }}</strong><p>مكاتب تستقبل طلبات جديدة</p></article>
        <article class="card ops-card ops-metric"><strong>{{ $officeStats['active_employees'] }}</strong><p>موظفو الجوازات النشطون</p></article>
        <article class="card ops-card ops-metric"><strong>{{ $failedPayments->count() }}</strong><p>محاولات دفع فاشلة / منتهية</p></article>
    </div>

    <div class="card ops-card" style="padding:1.25rem;margin-block:1rem;">
        <form method="get" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end;">
            <label style="flex:1;min-width:250px;">اختر مكتباً لإدارته أو عرض إحصاءاته
                <select class="form-control" name="office">
                    @foreach ($offices as $choice)
                        <option value="{{ $choice->id }}" @selected($office?->id === $choice->id)>
                            {{ $choice->name }} ({{ $choice->governorate?->name }}) · {{ $choice->applications_count }} طلب · {{ $choice->is_active ? 'نشط' : 'موقوف' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-outline" type="submit">عرض المكتب</button>
        </form>
    </div>

    <details class="card ops-card" style="padding:1.25rem;margin-block:1rem;">
        <summary><strong>إضافة مكتب جوازات جديد (تجريبي)</strong></summary>
        <div style="margin-top:1rem;">@include('passport.office-form', ['record' => null])</div>
    </details>

    @if ($office)
        <details class="card ops-card" style="padding:1.25rem;margin-block:1rem;">
            <summary><strong>تعديل بيانات وتفعيل المكتب المختار: {{ $office->name }}</strong></summary>
            <div style="margin-top:1rem;">@include('passport.office-form', ['record' => $office])</div>
        </details>

        <div class="ops-grid">
            <section class="card ops-card" style="padding:1.25rem;">
                <h2>الموظفون وصلاحيات المكتب</h2>
                <form method="post" action="{{ route('admin.passport.manage.store') }}">
                    @csrf
                    <input type="hidden" name="kind" value="member"><input type="hidden" name="office_id" value="{{ $office->id }}">
                    <label>الموظف
                        <select class="form-control" name="user_id" required>
                            <option value="">اختر موظفًا</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div style="display:flex;flex-wrap:wrap;gap:.75rem;margin-block:.75rem;">
                        @foreach (\App\Http\Controllers\PassportAdminController::PERMISSIONS as $key => $label)
                            <label><input type="checkbox" name="{{ $key }}" value="1"> {{ $label }}</label>
                        @endforeach
                        <label><input type="checkbox" name="is_active" value="1" checked> عضوية نشطة</label>
                    </div>
                    <button class="btn btn-primary">حفظ الصلاحيات للموظف</button>
                </form>
                <ul style="margin-top:1rem;">
                    @forelse ($members as $member)
                        <li>
                            <strong>{{ $member->employee?->name }}</strong> · {{ $member->is_active ? 'نشط' : 'معطل' }} ·
                            {{ collect(\App\Http\Controllers\PassportAdminController::PERMISSIONS)->filter(fn ($label, $key) => $member->{$key})->implode('، ') ?: 'بدون صلاحيات' }}
                        </li>
                    @empty
                        <li>لا يوجد موظفون مرتبطون بهذا المكتب حالياً.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card ops-card" style="padding:1.25rem;">
                <h2>فترات المواعيد والطاقة الاستيعابية</h2>
                <form method="post" action="{{ route('admin.passport.manage.store') }}">
                    @csrf
                    <input type="hidden" name="kind" value="schedule"><input type="hidden" name="office_id" value="{{ $office->id }}">
                    <div class="ops-grid">
                        <label>التاريخ <input class="form-control" type="date" name="schedule_date" required></label>
                        <label>بداية الفترة <input class="form-control" type="time" name="start_time" required></label>
                        <label>نهاية الفترة <input class="form-control" type="time" name="end_time" required></label>
                        <label>الطاقة الاستيعابية <input class="form-control" type="number" name="capacity" min="1" required></label>
                    </div>
                    <label style="display:block;margin-block:.6rem;"><input type="checkbox" name="is_active" value="1" checked> الفترة متاحة</label>
                    <button class="btn btn-primary">حفظ الفترة</button>
                </form>

                <hr style="margin-block:1rem;">
                <form method="post" action="{{ route('admin.passport.manage.store') }}" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:end;">
                    @csrf
                    <input type="hidden" name="kind" value="block_day"><input type="hidden" name="office_id" value="{{ $office->id }}">
                    <label>إيقاف/تفعيل استقبال المواعيد ليوم محدد <input class="form-control" type="date" name="schedule_date" required></label>
                    <select class="form-control" name="is_day_blocked" style="max-width:180px;">
                        <option value="1">إيقاف اليوم</option>
                        <option value="0">إعادة فتح اليوم</option>
                    </select>
                    <button class="btn btn-outline">تطبيق على اليوم</button>
                </form>

                <ul style="margin-top:1rem;">
                    @foreach ($schedules as $schedule)
                        <li>
                            <bdi>{{ $schedule->schedule_date->format('Y-m-d') }}</bdi> ·
                            <bdi>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</bdi> ·
                            محجوز {{ $schedule->booked_count }} / {{ $schedule->capacity }} ·
                            {{ $schedule->is_day_blocked ? 'يوم موقوف' : ($schedule->is_active ? 'متاحة' : 'معطلة') }}
                        </li>
                    @endforeach
                </ul>
                {{ $schedules->links() }}
            </section>
        </div>
    @endif

    <div class="ops-grid" style="margin-top:1rem;">
        <section class="card ops-card" style="padding:1.25rem;">
            <h2>إدارة رسوم إصدار الجواز</h2>
            <p class="ops-help">تُحفظ الرسوم السارية وقت إنشاء الفاتورة لحماية الفواتير السابقة من أي تعديل لاحق.</p>
            <form method="post" action="{{ route('admin.passport.manage.store') }}">
                @csrf
                <input type="hidden" name="kind" value="fee">
                <div class="ops-grid">
                    <label>المبلغ <input class="form-control" name="amount" type="number" min="0.01" step="0.01" required></label>
                    <label>العملة <input class="form-control" name="currency" value="ريال يمني" required></label>
                    <label>تاريخ بداية السريان <input class="form-control" type="date" name="effective_from" value="{{ today()->format('Y-m-d') }}" required></label>
                </div>
                <button class="btn btn-primary" style="margin-top:.75rem;">حفظ تعرفة رسوم جديدة</button>
            </form>
            <ul style="margin-top:1rem;">
                @foreach ($fees as $fee)
                    <li>{{ $fee->amount }} {{ $fee->currency }} · يسري من <bdi>{{ $fee->effective_from->format('Y-m-d') }}</bdi></li>
                @endforeach
            </ul>
        </section>

        <section class="card ops-card" style="padding:1.25rem;">
            <h2>إحصاءات الطلبات حسب الحالة</h2>
            <ul>
                @foreach (\App\Enums\PassportApplicationStatus::cases() as $case)
                    <li>{{ $case->label() }} (<bdi>{{ $case->value }}</bdi>): <strong>{{ $states[$case->value] ?? 0 }}</strong></li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="ops-grid" style="margin-top:1rem;">
        <section class="card ops-card ops-table-wrap" style="padding:1.25rem;">
            <h2>الفواتير المنشأة</h2>
            <table>
                <thead><tr><th>رقم الطلب</th><th>رقم الفاتورة</th><th>المبلغ</th><th>حالة السداد</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td><a href="{{ route('admin.passport.show', $invoice) }}"><bdi>{{ $invoice->application_number }}</bdi></a></td>
                            <td><bdi>{{ $invoice->serviceRequest->charge->invoice_number ?? '—' }}</bdi></td>
                            <td>{{ $invoice->serviceRequest->charge->amount }} {{ $invoice->serviceRequest->charge->currency }}</td>
                            <td>{{ $invoice->payment_status === 'paid' ? 'مدفوعة' : 'غير مدفوعة' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">لا توجد فواتير منشأة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="card ops-card ops-table-wrap" style="padding:1.25rem;">
            <h2>عمليات الدفع الفاشلة / المنتهية</h2>
            <table>
                <thead><tr><th>الطلب</th><th>المرجع</th><th>الحالة</th><th>السبب</th></tr></thead>
                <tbody>
                    @forelse ($failedPayments as $fail)
                        <tr>
                            <td><bdi>{{ $fail->serviceRequest?->passportApplication?->application_number ?? $fail->serviceRequest?->reference }}</bdi></td>
                            <td><bdi>{{ $fail->transaction_reference }}</bdi></td>
                            <td>{{ $fail->status }}</td>
                            <td>{{ $fail->failure_reason ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">لا توجد عمليات دفع فاشلة مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    <section class="card ops-card ops-table-wrap" style="padding:1.25rem;margin-top:1rem;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
            <h2 style="margin:0;">سجل تدقيق عمليات الجوازات</h2>
            <a class="btn btn-outline" href="{{ route('admin.audit-logs.index') }}">فتح سجل التدقيق العام</a>
        </div>
        <table style="margin-top:.75rem;">
            <thead><tr><th>العملية</th><th>المستخدم</th><th>الكيان</th><th>التغييرات</th><th>الوقت</th></tr></thead>
            <tbody>
                @forelse ($auditLogs as $log)
                    <tr>
                        <td><bdi>{{ $log->event }}</bdi></td>
                        <td>{{ $log->actor?->name ?? 'النظام' }}</td>
                        <td><bdi>{{ $log->subject_type }}#{{ $log->subject_id }}</bdi></td>
                        <td><small>{{ is_array($log->changes) ? json_encode($log->changes, JSON_UNESCAPED_UNICODE) : ($log->changes ?? '—') }}</small></td>
                        <td><bdi>{{ $log->occurred_at }}</bdi></td>
                    </tr>
                @empty
                    <tr><td colspan="5">لا توجد أحداث تدقيق مسجلة للجوازات بعد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
</section>
@endsection
