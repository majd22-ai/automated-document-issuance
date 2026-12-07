<div class="card" style="padding:1.5rem;margin-top:1rem;overflow-x:auto;">
  <h2>طلبات الخدمات المرتبطة</h2>
  <table class="table" style="width:100%;text-align:start;">
    <thead>
      <tr>
        <th>رقم الطلب</th>
        <th>نوع الخدمة</th>
        <th>صاحب الجواز / المكتب</th>
        <th>الحالة المسجلة</th>
        <th>تاريخ التقديم</th>
        <th>آخر تحديث</th>
      </tr>
    </thead>
    <tbody>
      @forelse($applications as $application)
        @php($passport = $application->passportApplication)
        <tr>
          <td>
            @if(auth()->user()->role === 'citizen')
              <a href="{{ $passport ? route('citizen.passport.show', $passport) : route('citizen.applications.show', $application->id) }}"><bdi>{{ $passport?->application_number ?? $application->reference }}</bdi></a>
            @else
              <bdi>{{ $passport?->application_number ?? $application->reference }}</bdi>
            @endif
          </td>
          <td>{{ $application->service_name ?? $application->service_code }}</td>
          <td>
            @if($passport)
              {{ $passport->holderName() }} — <small>{{ $passport->office?->name }}</small>
            @else
              —
            @endif
          </td>
          <td>{{ $passport ? $passport->statusLabel() : $application->statusLabel() }}</td>
          <td><bdi>{{ ($passport?->submitted_at ?? $application->submitted_at ?? $application->created_at)?->format('Y-m-d') ?? 'غير متوفر' }}</bdi></td>
          <td><bdi>{{ ($passport?->updated_at ?? $application->updated_at)?->format('Y-m-d H:i') ?? '—' }}</bdi></td>
        </tr>
      @empty
        <tr><td colspan="6">لا توجد طلبات مرتبطة بحسابك أو بهذا السجل في المنصة.</td></tr>
      @endforelse
    </tbody>
  </table>
  {{ $applications->links() }}
</div>
