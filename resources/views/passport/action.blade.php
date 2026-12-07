<form method="post" action="{{ route('employee.passport.action', $passport) }}">
    @csrf
    @if($action === 'deliver')
        <label for="passport-delivery-proof">رقم الطلب لتأكيد التسليم</label>
        <input class="form-control" id="passport-delivery-proof" name="proof_reference" required maxlength="150">
    @endif
    <button class="btn btn-primary" name="action" value="{{ $action }}">{{ $label }}</button>
</form>
