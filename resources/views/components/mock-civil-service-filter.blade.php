<label>
    الخدمة المطلوبة للتجربة
    <select class="form-control" name="service">
        <option value="">كل الخدمات</option>
        @foreach(\App\Services\MockCivilRegistry::SERVICE_FILTERS as $code => $label)
            <option value="{{ $code }}" @selected(($selectedService ?? null) === $code)>{{ $label }}</option>
        @endforeach
    </select>
    <small>مجموعات مخصصة للعرض التجريبي</small>
</label>
