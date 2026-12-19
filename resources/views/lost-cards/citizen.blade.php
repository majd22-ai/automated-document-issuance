@extends('layouts.public')
@section('title', 'إصدار بدل فاقد للبطاقة الشخصية — بلاغ الفقدان')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/identity-card-wizard.css') }}?v={{ filemtime(public_path('css/identity-card-wizard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/lost-cards.css') }}?v={{ filemtime(public_path('css/lost-cards.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/lost-cards.js') }}?v={{ filemtime(public_path('js/lost-cards.js')) }}" defer></script>
@endpush
@section('content')
<section class="section identity-wizard" dir="rtl"><div class="container lost-card-page">
    <div class="identity-heading">
        <div>
            <h1>إصدار بدل فاقد للبطاقة الشخصية</h1>
            <p>المرحلة الأولى: تسجيل بلاغ فقدان البطاقة الشخصية، ثم تأكيد النشر في صحيفة الثورة والانتقال إلى استكمال طلب بدل الفاقد.</p>
        </div>
    </div>

    @include('operations.messages')
    @if($errors->any())
        <div class="identity-error" role="alert">
            <h3>تعذر إتمام العملية</h3>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($case)
        <article class="identity-panel">
            <h2>تفاصيل بلاغ فقدان البطاقة</h2>
            <p>رقم البلاغ: <strong dir="ltr"><bdi>{{ $case->reference }}</bdi></strong> · تاريخ التسجيل: <bdi>{{ $case->created_at?->format('Y-m-d H:i') }}</bdi></p>
            <dl class="identity-details" style="margin-block:1rem;">
                <div><dt>الاسم الرباعي</dt><dd>{{ $case->holder_name }}</dd></div>
                <div><dt>الرقم الوطني</dt><dd><bdi>{{ $case->national_id ?: 'غير مدخل' }}</bdi></dd></div>
                <div><dt>مكان الفقدان</dt><dd>{{ $case->loss_place }}</dd></div>
                <div><dt>تاريخ الفقدان</dt><dd><bdi>{{ $case->lost_on }}</bdi></dd></div>
                @if(filled($case->loss_circumstances))
                    <div><dt>ظروف الفقدان</dt><dd>{{ $case->loss_circumstances }}</dd></div>
                @endif
                @if(filled($case->card_number))
                    <div><dt>رقم البطاقة المفقودة</dt><dd><bdi>{{ $case->card_number }}</bdi></dd></div>
                @endif
                <div>
                    <dt>إعلان صحيفة الثورة</dt>
                    <dd>
                        @if($case->notice?->status === 'published')
                            منشور (<bdi>{{ $case->notice->reference }}</bdi> — عدد {{ $case->notice->issue_number }} · صفحة {{ $case->notice->page_number }})
                        @elseif($case->citizen_confirmed_at)
                            تمت الموافقة على النشر وإتلاف النسخة المفقودة (قيد التوثيق)
                        @else
                            بانتظار تأكيد المواطن على النشر
                        @endif
                    </dd>
                </div>
                <div><dt>طلب بدل فاقد</dt><dd>{{ $case->application ? $case->application->reference.' — '.$case->application->statusLabel() : 'لم يُرسل بعد' }}</dd></div>
            </dl>
            <div class="identity-actions">
                @if($case->application && ! $case->replacementForm?->correctionIsOpen())
                    <a class="btn btn-primary" href="{{ route('citizen.applications.show', $case->application_id) }}">متابعة طلب بدل فاقد</a>
                @elseif($case->confirmedForReplacement())
                    <a class="btn btn-primary" href="{{ route('citizen.lost-cards.form', $case) }}">الانتقال لاستكمال طلب بدل فاقد</a>
                @else
                    <button type="button" class="btn btn-primary" data-open-dialog="lost-card-success-modal">تأكيد النشر والمتابعة لطلب بدل فاقد</button>
                @endif
                <a class="btn btn-outline" href="{{ route('citizen.lost-cards.index') }}">العودة إلى البلاغات</a>
            </div>
        </article>

        <dialog id="lost-card-success-modal"
                @if(!empty($showSuccessModal)) data-open-on-load @endif
                aria-labelledby="lost-card-modal-title"
                style="width:min(36rem,calc(100vw - 2rem));margin:auto;padding:1.5rem;border:1px solid #b5cbd2;border-top:4px solid var(--primary-gold);border-radius:.75rem;">
            <h2 id="lost-card-modal-title" style="margin-top:0;">تم تسجيل بلاغ فقدان البطاقة الشخصية بنجاح</h2>
            <p>رقم البلاغ: <strong dir="ltr"><bdi>{{ $case->reference }}</bdi></strong></p>
            <p style="line-height:1.9;">نود إشعاركم بأنه سيتم نشر بلاغ الفقدان في صحيفة الثورة، وبعد تأكيدكم سيتم الانتقال إلى استكمال بيانات طلب إصدار بدل فاقد.</p>
            <div class="identity-actions" style="margin-block-end:0;">
                <form method="post" action="{{ route('citizen.lost-cards.confirm', $case) }}" style="margin:0;">
                    @csrf
                    <button class="btn btn-primary" type="submit">موافق</button>
                </form>
                <form method="dialog" style="margin:0;">
                    <button class="btn btn-outline" type="submit">إغلاق</button>
                </form>
            </div>
        </dialog>
    @else
        <form method="post" action="{{ route('citizen.lost-cards.report') }}" class="identity-panel lost-card-form" data-lost-report-form>
            @csrf
            <input type="hidden" name="report_token" value="{{ old('report_token', $reportToken ?? '') }}">
            <h2>تسجيل بلاغ فقدان البطاقة الشخصية</h2>
            <p>الحقول المشار إليها بعلامة (*) إلزامية، وبقية الحقول اختيارية.</p>
            <div class="identity-field-grid">
                <div class="identity-field">
                    <label for="loss-holder-name">الاسم الرباعي <span aria-label="إلزامي">*</span></label>
                    <input id="loss-holder-name" name="holder_name" type="text" maxlength="255"
                           value="{{ old('holder_name', auth()->user()->name) }}" required
                           @error('holder_name') aria-invalid="true" aria-describedby="error-holder-name" @enderror>
                    @error('holder_name')<p id="error-holder-name" class="identity-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="identity-field">
                    <label for="loss-national-id">الرقم الوطني (اختياري)</label>
                    <input id="loss-national-id" name="national_id" type="text" inputmode="numeric" maxlength="20" dir="ltr"
                           value="{{ old('national_id') }}"
                           @error('national_id') aria-invalid="true" aria-describedby="error-national-id" @enderror>
                    @error('national_id')<p id="error-national-id" class="identity-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="identity-field">
                    <label for="loss-place">مكان فقدان البطاقة <span aria-label="إلزامي">*</span></label>
                    <input id="loss-place" name="loss_place" type="text" maxlength="150"
                           value="{{ old('loss_place') }}" required
                           @error('loss_place') aria-invalid="true" aria-describedby="error-loss-place" @enderror>
                    @error('loss_place')<p id="error-loss-place" class="identity-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="identity-field">
                    <label for="loss-on">تاريخ فقدان البطاقة <span aria-label="إلزامي">*</span></label>
                    <input id="loss-on" name="lost_on" type="date" max="{{ today()->format('Y-m-d') }}"
                           value="{{ old('lost_on') }}" required
                           @error('lost_on') aria-invalid="true" aria-describedby="error-lost-on" @enderror>
                    @error('lost_on')<p id="error-lost-on" class="identity-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="identity-field" style="grid-column:1/-1;">
                    <label for="loss-circumstances">وصف ظروف فقدان البطاقة (اختياري)</label>
                    <textarea id="loss-circumstances" name="loss_circumstances" rows="3" maxlength="1000" class="form-control"
                              @error('loss_circumstances') aria-invalid="true" aria-describedby="error-loss-circumstances" @enderror>{{ old('loss_circumstances') }}</textarea>
                    @error('loss_circumstances')<p id="error-loss-circumstances" class="identity-field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="identity-actions">
                <button class="btn btn-primary" type="submit" data-lost-submit-btn>تقديم بلاغ الفقدان</button>
            </div>
        </form>

        <article class="identity-panel">
            <h2>بلاغاتي المسجلة</h2>
            @if($cases->isEmpty())
                <p>لا توجد بلاغات فقدان مسجلة حتى الآن.</p>
            @else
                <ul class="lost-card-list">
                    @foreach($cases as $item)
                        <li>
                            <div>
                                <strong><bdi>{{ $item->reference }}</bdi></strong> — <bdi>{{ $item->lost_on }}</bdi> ({{ $item->loss_place }})
                                · <span>{{ $item->application ? $item->application->statusLabel() : ($item->confirmedForReplacement() ? 'جاهز لاستكمال طلب بدل فاقد' : 'بانتظار تأكيد النشر') }}</span>
                            </div>
                            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                                <a class="btn btn-outline" href="{{ route('citizen.lost-cards.show', $item) }}">عرض البلاغ</a>
                                @if($item->confirmedForReplacement() && ! $item->application_id)
                                    <a class="btn btn-primary" href="{{ route('citizen.lost-cards.form', $item) }}">استكمال طلب بدل فاقد</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                {{ $cases->links() }}
            @endif
        </article>
    @endif
</div></section>
@endsection
