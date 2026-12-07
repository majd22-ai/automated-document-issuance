@extends('layouts.public')
@section('title', 'طلبات إصدار الجوازات')
@section('content')
<section class="ops-section">
<div class="container" dir="rtl">
    <div class="ops-page-head">
        <h1>طلبات إصدار جوازات السفر</h1>
        <div class="ops-toolbar">
            @if (auth()->user()->role === 'admin')
                <a class="btn btn-primary" href="{{ route('admin.passport.manage') }}">إدارة مكاتب الجوازات والرسوم والمواعيد</a>
            @endif
        </div>
    </div>

    <form method="get" class="card ops-card ops-form-grid" style="padding:1.25rem;margin-block:1rem;">
        <div>
            <label>بحث (رقم الطلب / اسم المواطن / الرقم الوطني)
                <input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="PASS-2026-... أو الاسم">
            </label>
        </div>
        <div>
            <label>المحافظة
                <select class="form-control" name="governorate_id">
                    <option value="">كل المحافظات</option>
                    @foreach ($governorates as $gov)
                        <option value="{{ $gov->id }}" @selected(($filters['governorate_id'] ?? null) == $gov->id)>{{ $gov->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div>
            <label>المكتب
                <select class="form-control" name="office_id">
                    <option value="">كل المكاتب</option>
                    @foreach ($offices as $off)
                        <option value="{{ $off->id }}" @selected(($filters['office_id'] ?? null) == $off->id)>{{ $off->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div>
            <label>الحالة
                <select class="form-control" name="status">
                    <option value="">كل الحالات</option>
                    @foreach (\App\Enums\PassportApplicationStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected(($filters['status'] ?? '') === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div>
            <label>من تاريخ
                <input class="form-control" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </label>
        </div>
        <div>
            <label>إلى تاريخ
                <input class="form-control" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </label>
        </div>
        <div class="ops-toolbar" style="align-self:end;">
            <button class="btn btn-primary" type="submit">تصفية</button>
            <a class="btn btn-outline" href="{{ route(auth()->user()->role . '.passport.index') }}">مسح</a>
        </div>
    </form>

    <div class="card ops-card ops-table-wrap" style="padding:1rem;">
        <table>
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>صاحب الجواز</th>
                    <th>نوع الطلب</th>
                    <th>المحافظة</th>
                    <th>المكتب</th>
                    <th>الحالة</th>
                    <th>تاريخ التقديم</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $passport)
                    <tr>
                        <td><a href="{{ route(auth()->user()->role . '.passport.show', $passport) }}"><bdi>{{ $passport->application_number }}</bdi></a></td>
                        <td>{{ $passport->holderName() }}</td>
                        <td>{{ \App\Models\PassportApplication::HOLDER_TYPES[$passport->passport_holder_type] ?? $passport->passport_holder_type }}</td>
                        <td>{{ $passport->governorate?->name }}</td>
                        <td>{{ $passport->office?->name }}</td>
                        <td><span class="ops-status">{{ $passport->statusLabel() }}</span></td>
                        <td><bdi>{{ $passport->submitted_at?->format('Y-m-d H:i') ?? '—' }}</bdi></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="ops-empty">لا توجد طلبات مطابقة للتصفية الحالية.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem;">{{ $applications->links() }}</div>
</div>
</section>
@endsection
