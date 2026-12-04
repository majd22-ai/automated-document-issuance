@extends('layouts.public')
@section('title', 'إصدار جواز سفر لأول مرة')
@section('content')
<main class="container" dir="rtl">
    <h1>إصدار جواز سفر لأول مرة</h1>
    <p>خدمة محاكاة أكاديمية. استخدم بيانات السجل المدني التجريبي.</p>
    @include('passport.errors')
    @if ($errors->has('national_id'))
        <p><a href="{{ route('citizen.applications.index') }}">عرض طلباتي</a></p>
    @endif
    <form id="passport-intake" method="post" enctype="multipart/form-data" action="{{ route('citizen.passport.submit') }}">
        @csrf
        <fieldset class="card">
            <legend>صاحب الجواز والتحقق من القيد</legend>
            <label>نوع الطلب
                <select name="passport_holder_type" id="passport-holder-type">
                    @foreach (\App\Models\PassportApplication::HOLDER_TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('passport_holder_type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>الرقم الوطني لصاحب الحساب <input name="national_id" value="{{ old('national_id') }}" required></label>
            <fieldset id="passport-minor">
                <legend>بيانات القاصر</legend>
                <label>صلة ولي الأمر <select name="guardian_relationship"><option value="">اختر الصلة</option>
                    @foreach (\App\Models\PassportApplication::GUARDIAN_RELATIONSHIPS as $key => $label)
                        <option value="{{ $key }}" @selected(old('guardian_relationship') === $key)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <label>الرقم الوطني للقاصر إن وجد <input name="minor_national_id" value="{{ old('minor_national_id') }}"></label>
                <label>رقم سجل الميلاد <input name="minor_birth_record_number" value="{{ old('minor_birth_record_number') }}"></label>
                <label>اسم القاصر <input name="minor_name" value="{{ old('minor_name') }}"></label>
                <label>تاريخ الميلاد <input type="date" name="minor_birth_date" value="{{ old('minor_birth_date') }}"></label>
                <label>مكان الميلاد <input name="minor_birth_place" value="{{ old('minor_birth_place') }}"></label>
            </fieldset>
            <button type="button" class="btn btn-secondary" id="passport-lookup">تحقق من السجل المدني</button>
            <p id="passport-lookup-result" role="status"></p>
        </fieldset>
        <fieldset class="card">
            <legend>مكتب الجوازات والبيانات الإضافية</legend>
            <label>محافظة المكتب <select name="governorate_id" id="passport-governorate" required>
                <option value="">اختر المحافظة</option>
                @foreach ($governorates as $governorate)
                    <option value="{{ $governorate->id }}" @selected(old('governorate_id') == $governorate->id)>{{ $governorate->name }}</option>
                @endforeach
            </select></label>
            <label>مكتب الجوازات <select name="office_id" id="passport-office" required>
                <option value="">اختر المكتب</option>
                @foreach ($offices as $office)
                    <option data-governorate="{{ $office->governorate_id }}" value="{{ $office->id }}" @selected(old('office_id') == $office->id)>{{ $office->name }}</option>
                @endforeach
            </select></label>
            @foreach (\App\Models\PassportApplication::EDITABLE_FIELDS as $key => $label)
                @include('passport.field', ['value' => old($key), 'required' => in_array($key, ['occupation', 'current_address', 'phone', 'issuance_reason'], true)])
            @endforeach
        </fieldset>
        <fieldset class="card">
            <legend>المرفقات</legend>
            <p>حجم كل ملف حتى 2 ميغابايت. الصورة الشخصية بصيغة JPG أو PNG، وبقية المستندات تسمح أيضًا بصيغة PDF.</p>
            @foreach (\App\Models\PassportApplication::DOCUMENT_LABELS as $key => $label)
                <div>
                    <label>{{ $label }} <input type="file" name="files[{{ $key }}]" accept="image/jpeg,image/png{{ $key === 'personal_photo' ? '' : ',application/pdf' }}"></label>
                    <a class="btn btn-outline" target="_blank" rel="noopener noreferrer" hidden>معاينة المرفق</a>
                </div>
            @endforeach
        </fieldset>
        <label><input type="checkbox" name="declaration" value="1" required> أقر بصحة البيانات والمرفقات التي قدمتها.</label>
        <button class="btn btn-primary">إرسال طلب الجواز</button>
    </form>
</main>
<script>
(() => {
    const form = document.getElementById('passport-intake');
    const type = document.getElementById('passport-holder-type');
    const minor = document.getElementById('passport-minor');
    const governorate = document.getElementById('passport-governorate');
    const office = document.getElementById('passport-office');
    const result = document.getElementById('passport-lookup-result');
    function syncType() {
        minor.hidden = minor.disabled = type.value !== 'minor';
        result.textContent = '';
    }
    function syncOffices() {
        for (const option of office.querySelectorAll('[data-governorate]')) {
            option.hidden = option.disabled = option.dataset.governorate !== governorate.value;
        }
        if (office.selectedOptions[0]?.disabled) office.value = '';
    }
    type.addEventListener('change', syncType);
    governorate.addEventListener('change', syncOffices);
    form.addEventListener('input', () => { result.textContent = ''; });
    syncType();
    syncOffices();
    for (const input of form.querySelectorAll('input[type=file]')) {
        input.addEventListener('change', () => {
            const link = input.parentElement.nextElementSibling;
            if (link.href.startsWith('blob:')) URL.revokeObjectURL(link.href);
            link.removeAttribute('href');
            link.hidden = true;
            const file = input.files[0];
            if (file && ['image/jpeg', 'image/png', 'application/pdf'].includes(file.type) && file.size <= 2048 * 1024) {
                link.href = URL.createObjectURL(file);
                link.hidden = false;
            }
        });
    }
    document.getElementById('passport-lookup').addEventListener('click', async () => {
        const body = new FormData();
        for (const key of ['_token','passport_holder_type','national_id','guardian_relationship','minor_national_id','minor_birth_record_number','minor_name','minor_birth_date','minor_birth_place']) {
            if (!form.elements[key].disabled && form.elements[key].value) body.append(key, form.elements[key].value);
        }
        const button = document.getElementById('passport-lookup');
        button.disabled = true;
        result.textContent = 'جارٍ التحقق…';
        try {
            const response = await fetch(@json(route('citizen.passport.lookup')), {method: 'POST', headers: {Accept: 'application/json'}, body});
            const data = await response.json();
            if (!response.ok) {
                result.textContent = Object.values(data.errors ?? {}).flat().join(' ') || 'تعذر التحقق من السجل.';
            } else if (data.requires_guardianship_proof) {
                result.textContent = 'أرفق مستند إثبات الولاية ليراجع الموظف صلة ولي الأمر بالقاصر.';
            } else {
                result.textContent = [data.holder.name, data.holder.birth_date, data.holder.birth_place].filter(Boolean).join(' · ');
            }
        } catch {
            result.textContent = 'تعذر الاتصال بخدمة التحقق.';
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
@endsection
