<div class="card" style="padding:1.5rem;margin-top:1rem;overflow-x:auto;">
  <h2 style="margin-top:0;">نتيجة التحقق من المتطلبات</h2>
  <p role="status" style="margin-bottom:.35rem;">{{ $requirementsResult['eligible'] ? 'يمكن المتابعة وفق المتطلبات المسجلة وقت الفحص.' : 'لا يمكن المتابعة حتى استيفاء المتطلبات الإلزامية أدناه.' }}</p>
  <p class="text-muted" style="margin-top:0;font-size:.9rem;">هذه نتيجة وقتية يعاد فحصها عند الإرسال أو القبول؛ لا تمثل اعتمادًا حكوميًا أو إصدار وثيقة.</p>
  <table class="table" style="width:100%;text-align:start;border-collapse:collapse;">
    <thead>
      <tr style="background:var(--background-table-header,#f3f8fa);">
        <th style="padding:.75rem;border-bottom:2px solid var(--border-light,#e2e7eb);">المتطلب</th>
        <th style="padding:.75rem;border-bottom:2px solid var(--border-light,#e2e7eb);white-space:nowrap;">النتيجة</th>
        <th style="padding:.75rem;border-bottom:2px solid var(--border-light,#e2e7eb);">التوضيح</th>
        <th style="padding:.75rem;border-bottom:2px solid var(--border-light,#e2e7eb);white-space:nowrap;">جهة الاستكمال</th>
      </tr>
    </thead>
    <tbody>
      @foreach($requirementsResult['checks'] as $check)
        @php
          $badgeStyle = match ($check['state'] ?? '') {
            'met', 'passed', 'satisfied', 'ok' => 'background:#e6f4ea;color:#166534;border:1px solid #bbf7d0;',
            'failed', 'unmet', 'missing', 'blocked' => 'background:#fef2f2;color:#991b1b;border:1px solid #fecaca;',
            'review', 'pending', 'needs_review' => 'background:#fff8e1;color:#8a5a00;border:1px solid #fde68a;',
            default => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;',
          };
        @endphp
        <tr>
          <td style="padding:.75rem;border-bottom:1px solid var(--border-light,#e2e7eb);font-weight:600;">{{ $check['label'] }}</td>
          <td style="padding:.75rem;border-bottom:1px solid var(--border-light,#e2e7eb);white-space:nowrap;">
            <span style="display:inline-block;padding:.2rem .6rem;border-radius:999px;font-size:.82rem;font-weight:700;{{ $badgeStyle }}">{{ $check['state_label'] }}</span>
          </td>
          <td style="padding:.75rem;border-bottom:1px solid var(--border-light,#e2e7eb);">{{ $check['message'] }}
            @foreach(['uploaded' => 'مرفوع', 'type_matches' => 'النوع مناسب', 'verified' => 'تم التحقق من المراجعة'] as $flag => $label)
              @if(array_key_exists($flag, $check['details'] ?? []))<br><small style="color:var(--text-secondary,#60666d);">{{ $label }}: {{ $check['details'][$flag] === null ? 'تعذّر التحقق' : ($check['details'][$flag] ? 'نعم' : 'لا') }}</small>@endif
            @endforeach
            @if(isset($check['details']['validity']))<br><small style="color:var(--text-secondary,#60666d);">صلاحية السجل: {{ ['expired' => 'منتهية', 'current' => 'سارية زمنيًا', 'incomplete' => 'بيانات غير مكتملة', 'invalid_dates' => 'تواريخ غير متسقة'][$check['details']['validity']] ?? 'تعذّر التحقق' }}</small>@endif
          </td>
          <td style="padding:.75rem;border-bottom:1px solid var(--border-light,#e2e7eb);white-space:nowrap;">{{ ['citizen' => 'المواطن', 'staff' => 'الموظف المختص', 'external' => 'مصدر معتمد / الجهة المختصة'][$check['actor']] ?? 'الجهة المختصة' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
  @php
    $checkedAtDisplay = $requirementsResult['checked_at'] ?? '';
    try {
      $checkedAtDisplay = \Carbon\Carbon::parse($checkedAtDisplay)->format('Y-m-d H:i');
    } catch (\Throwable) {
      // Keep raw value if unparseable
    }
  @endphp
  <p style="margin:.85rem 0 0;"><small style="color:var(--text-secondary,#60666d);">وقت الفحص: <bdi dir="ltr">{{ $checkedAtDisplay }}</bdi></small></p>
</div>
