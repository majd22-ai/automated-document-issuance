<div class="table-wrapper"><table class="table">
  <thead><tr><th>#</th><th>الرقم الوطني</th><th>التاريخ</th><th>النتيجة</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
  @forelse($exams as $exam)
    @php $positive = $exam->isPositive(); @endphp
    <tr>
      <td>{{ $exam->id }}</td><td>{{ $exam->national_id }}</td><td>{{ $exam->examDate()?->format('Y-m-d') }}</td>
      <td><span class="badge {{ $positive ? 'badge-success' : 'badge-danger' }}">{{ $type === 'medical' ? ($positive ? 'لائق طبيًا' : 'غير لائق طبيًا') : ($positive ? 'ناجح' : 'راسب') }}</span></td>
      <td>{{ $exam->status === 'approved' ? 'معتمد' : 'بانتظار الاعتماد' }}</td>
      <td><a class="btn btn-sm btn-outline" href="{{ route('partners.exams.show', [$type, $exam->id]) }}">عرض</a></td>
    </tr>
  @empty
    <tr><td colspan="6">لا توجد نتائج.</td></tr>
  @endforelse
  </tbody></table></div>
