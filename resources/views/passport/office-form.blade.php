<form method="post" action="{{ route('admin.passport.manage.store') }}">
    @csrf
    <input type="hidden" name="kind" value="office">
    @if ($record)<input type="hidden" name="office_id" value="{{ $record->id }}">@endif
    <label>اسم المكتب <input name="name" value="{{ $record?->name }}" required></label>
    <label>رمز المكتب <input name="code" value="{{ $record?->code }}" required></label>
    <label>المحافظة <select name="governorate_id" required>
        @foreach ($governorates as $governorate)<option value="{{ $governorate->id }}" @selected($record?->governorate_id === $governorate->id)>{{ $governorate->name }}</option>@endforeach
    </select></label>
    <label>العنوان <input name="address" value="{{ $record?->address }}"></label>
    <label>الهاتف <input name="phone" value="{{ $record?->phone }}"></label>
    <label><input type="checkbox" name="is_active" value="1" @checked($record?->is_active ?? true)> مكتب نشط</label>
    <label><input type="checkbox" name="accepts_new_issuance" value="1" @checked($record?->accepts_new_issuance ?? true)> يستقبل طلبات جديدة</label>
    <button class="btn btn-primary">حفظ المكتب</button>
</form>
