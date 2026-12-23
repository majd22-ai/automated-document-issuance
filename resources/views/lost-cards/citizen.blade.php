@extends('layouts.public')
@section('title', 'إصدار بدل فاقد أو تالف للبطاقة الشخصية')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/identity-card-wizard.css') }}?v={{ filemtime(public_path('css/identity-card-wizard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/lost-cards.css') }}?v={{ filemtime(public_path('css/lost-cards.css')) }}">
<link rel="stylesheet" href="{{ asset('css/lost-card-simulation.css') }}?v={{ filemtime(public_path('css/lost-card-simulation.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/lost-cards.js') }}?v={{ filemtime(public_path('js/lost-cards.js')) }}" defer></script>
<script src="{{ asset('js/lost-card-simulation.js') }}?v={{ filemtime(public_path('js/lost-card-simulation.js')) }}" defer></script>
@endpush
@section('content')
<section class="section identity-wizard" dir="rtl"><div class="container lost-card-page">
    <div class="identity-heading">
        <div>
            <h1>إصدار بدل فاقد أو تالف للبطاقة الشخصية</h1>
            <p>تحقق أولاً من بياناتك في السجل المدني ورقم بلاغ الفقدان ورقم قيد النشر في صحيفة الثورة، ثم أدخل رمز التحقق وارفع الصورة الشخصية لإحالة الطلب للموظف المختص.</p>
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
        @php
            $simJourney = session('lost_card_sim_journey');
            $simOtpPreview = session('sim_otp_preview');
            $simOtpPhone = session('sim_otp_phone') ?? ($simJourney['phone_number'] ?? null);
            $simVerified = is_array($simJourney) && (int) ($simJourney['citizen_id'] ?? 0) === (int) auth()->id();
            $simOtpDone = $simVerified && !empty($simJourney['otp_verified']);
        @endphp

        @if(\App\Services\Simulation\LostCardSimulationService::enabled())
            <article class="sim-card" aria-labelledby="sim-verify-heading">
                <h2 id="sim-verify-heading">التحقق من مستندات فقدان البطاقة – بيئة المحاكاة</h2>
                <p class="ops-help">أدخل اسمك الرباعي كما هو مسجل في البطاقة ورقم جوالك ورقم بلاغ الفقدان ورقم قيد النشر في صحيفة الثورة. إذا لم تستخرج السند والإفادة بعد، افتح <a href="{{ route('simulation.lost-card.index') }}">نظام محاكاة بلاغ الفقدان وصحيفة الثورة</a>.</p>

                @if(! $simVerified)
                    <form method="POST" action="{{ route('citizen.lost-cards.sim.verify-documents') }}">
                        @csrf
                        <div class="sim-grid-2">
                            <div class="form-group">
                                <label class="form-label" for="sim_citizen_name">الاسم الرباعي كما هو مسجل في البطاقة *</label>
                                <input class="form-control" id="sim_citizen_name" name="citizen_name" type="text" required maxlength="150" value="{{ old('citizen_name', auth()->user()->name) }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="sim_phone_number">رقم الجوال *</label>
                                <input class="form-control" id="sim_phone_number" name="phone_number" type="tel" dir="ltr" required maxlength="30" value="{{ old('phone_number', auth()->user()->phone) }}" placeholder="771234567">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="sim_police_report_number">رقم بلاغ فقدان البطاقة *</label>
                                <input class="form-control" id="sim_police_report_number" name="police_report_number" type="text" dir="ltr" required maxlength="40" value="{{ old('police_report_number') }}" placeholder="SIM-POL-2026-000001">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="sim_publication_register_number">رقم قيد نشر الإعلان (المنشور) *</label>
                                <input class="form-control" id="sim_publication_register_number" name="publication_register_number" type="text" dir="ltr" required maxlength="40" value="{{ old('publication_register_number') }}" placeholder="SIM-TH-2026-000001">
                            </div>
                        </div>
                        <div class="sim-actions">
                            <button type="submit" class="btn btn-primary">التحقق من المستندات</button>
                            <a class="btn btn-outline" href="{{ route('simulation.lost-card.index') }}">الذهاب لمحاكاة البلاغ والصحيفة</a>
                        </div>
                    </form>
                @elseif(! $simOtpDone)
                    <div class="alert alert-success" role="status">
                        تم التحقق من مستندات المحاكاة بنجاح. أدخل رمز التحقق المرسل إلى جوالك (<bdi dir="ltr">{{ $simOtpPhone }}</bdi>) لاستكمال الطلب.
                    </div>
                    <form method="POST" action="{{ route('citizen.lost-cards.sim.verify-otp') }}" class="sim-grid-2" style="align-items:end;">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="sim_otp_code">رمز التحقق (6 أرقام) *</label>
                            <input class="form-control" id="sim_otp_code" name="otp_code" type="text" dir="ltr" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required autocomplete="one-time-code" placeholder="000000">
                        </div>
                        <div class="sim-actions" style="margin-top:0;">
                            <button type="submit" class="btn btn-primary">تأكيد رمز التحقق</button>
                            @if($simOtpPreview)
                                <button type="button" class="btn btn-outline" data-sim-open-modal="sim-otp-popup">عرض نافذة محاكاة الجوال</button>
                            @endif
                        </div>
                    </form>
                    <form method="POST" action="{{ route('citizen.lost-cards.sim.reset') }}" style="margin-top:10px;">
                        @csrf
                        <button type="submit" class="btn btn-outline">إعادة إدخال الأرقام</button>
                    </form>

                    @if($simOtpPreview)
                        <dialog id="sim-otp-popup" class="sim-otp-dialog" data-sim-open-on-load aria-labelledby="sim-otp-popup-title">
                            <h2 id="sim-otp-popup-title" style="margin-top:0;color:var(--primary-cyan-aa,#0b6b82);">محاكاة لرقم الجوال المدخل</h2>
                            <p>رقم الجوال المدخل: <strong dir="ltr">{{ $simOtpPhone }}</strong></p>
                            <p>هذه نافذة محاكاة محلية لرسالة SMS (ليست رسالة حقيقية). استخدم رمز التحقق التالي لإكمال طلب بدل فاقد أو تالف:</p>
                            <div class="sim-ref-box">
                                <div class="sim-ref-box__label">رمز التحقق التجريبي</div>
                                <div class="sim-ref-box__value">{{ $simOtpPreview }}</div>
                                <button type="button" class="btn btn-outline" data-sim-copy="{{ $simOtpPreview }}" data-sim-copy-msg="تم نسخ رمز التحقق بنجاح" data-sim-copy-status="otp-copy-status">نسخ الرمز</button>
                                <p id="otp-copy-status" class="sim-copy-status" role="status" aria-live="polite"></p>
                            </div>
                            <div class="sim-actions" style="justify-content:flex-end;">
                                <button type="button" class="btn btn-primary" data-sim-close-modal>إغلاق وإدخال الرمز</button>
                            </div>
                        </dialog>
                    @endif
                @else
                    <div class="alert alert-success" role="status">
                        تم التحقق من مستندات المحاكاة بنجاح. يمكنك الآن استكمال سيناريو استخراج بطاقة بدل فاقد أو تالف.
                    </div>
                    <h3>بياناتك الشخصية من السجل المدني (للعرض فقط — غير قابلة للتعديل)</h3>
                    <dl class="sim-dl">
                        <div><dt>الاسم الرباعي</dt><dd>{{ $simJourney['civil_data']['name'] ?? '' }}</dd></div>
                        <div><dt>الرقم الوطني</dt><dd dir="ltr">{{ $simJourney['civil_data']['national_id'] ?? '' }}</dd></div>
                        <div><dt>تاريخ الميلاد</dt><dd dir="ltr">{{ $simJourney['civil_data']['birth_date'] ?? '' }}</dd></div>
                        <div><dt>مكان الميلاد</dt><dd>{{ $simJourney['civil_data']['birth_place'] ?? '' }}</dd></div>
                        <div><dt>الجنسية</dt><dd>{{ $simJourney['civil_data']['nationality'] ?? 'يمني' }}</dd></div>
                        <div><dt>رقم الجوال المؤكّد</dt><dd dir="ltr">{{ $simJourney['phone_number'] ?? '' }}</dd></div>
                        <div><dt>رقم بلاغ الشرطة</dt><dd dir="ltr">{{ $simJourney['police_report_number'] ?? '' }}</dd></div>
                        <div><dt>رقم قيد النشر</dt><dd dir="ltr">{{ $simJourney['publication_register_number'] ?? '' }}</dd></div>
                    </dl>

                    <form method="POST" action="{{ route('citizen.lost-cards.sim.submit') }}" enctype="multipart/form-data" style="margin-top:16px;">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="sim_replacement_photo">رفع الصورة الشخصية المطابقة لشروط المنصة (JPG/PNG بخلفية واضحة) *</label>
                            <input class="form-control" id="sim_replacement_photo" name="photo" type="file" accept="image/jpeg,image/png" required>
                        </div>
                        <div class="form-group">
                            <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                                <input type="checkbox" name="confirm_submission" value="1" required style="width:20px;height:20px;margin-top:3px;">
                                <span>أوافق على إرسال طلب إصدار بطاقة شخصية بدل فاقد أو تالف لإحالته إلى الموظف المختص للتحقق من البيانات والصورة وإصدار النسخة الإلكترونية وتحديد موعد التسليم.</span>
                            </label>
                        </div>
                        <div class="sim-actions">
                            <button type="submit" class="btn btn-primary">الموافقة وإرسال الطلب للموظف</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('citizen.lost-cards.sim.reset') }}" style="margin-top:10px;">
                        @csrf
                        <button type="submit" class="btn btn-outline">إلغاء وبدء تحقق جديد</button>
                    </form>
                @endif
            </article>
        @endif

        <details class="identity-panel" style="margin-top:1rem;">
            <summary style="cursor:pointer;font-weight:700;color:var(--primary-cyan-aa,#0b6b82);">النموذج الداخلي المباشر لتسجيل بلاغ فقدان (المسار التقليدي)</summary>
        <form method="post" action="{{ route('citizen.lost-cards.report') }}" class="lost-card-form" data-lost-report-form style="margin-top:1rem;">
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
        </details>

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
