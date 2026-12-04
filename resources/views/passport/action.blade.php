<form method="post" action="{{ route('employee.passport.action', $passport) }}">
    @csrf
    <button class="btn btn-primary" name="action" value="{{ $action }}">{{ $label }}</button>
</form>
