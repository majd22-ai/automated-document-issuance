@extends('documents.pdf.layout')

@section('styles')
<style>
  @page {
    margin: 0;
  }
  body {
    font-size: 7pt;
    color: #111827;
    margin: 0;
    padding: 0;
  }
  .id-card-front {
    width: 85.6mm;
    height: 53.6mm;
    border: none;
    background: linear-gradient(top, #d6eaf3 0%, #f5ece6 46%, #f2e8e2 70%, #dcecf4 100%);
    border-collapse: collapse;
  }
  .id-card-back {
    width: 85.6mm;
    height: 53.6mm;
    border: none;
    background-color: #ffffff;
    border-collapse: collapse;
  }
  .id-org-block {
    text-align: center;
    vertical-align: top;
    padding: 1.2mm 0 0 0;
    line-height: 1.28;
  }
  .id-org-line1 {
    font-size: 7.4pt;
    font-weight: bold;
    color: #111827;
  }
  .id-org-line2 {
    font-size: 6.8pt;
    font-weight: bold;
    color: #111827;
  }
  .id-org-line3 {
    font-size: 5.5pt;
    font-weight: bold;
    color: #1f2937;
    white-space: nowrap;
  }
  .id-title-text {
    text-align: center;
    font-size: 9.8pt;
    font-weight: bold;
    color: #1e3a8a;
    padding: 0.6mm 0 0.2mm;
  }
  .id-photo-img {
    width: 19mm;
    height: 22.5mm;
    border: 0.2mm solid #94a3b8;
  }
  .id-photo-empty {
    width: 19mm;
    height: 22.5mm;
    border: 0.25mm dashed #94a3b8;
    background-color: #f8fafc;
    text-align: center;
    vertical-align: middle;
    font-size: 5.5pt;
    color: #64748b;
  }
  .id-label {
    font-size: 6.8pt;
    font-weight: bold;
    color: #1f2937;
    white-space: nowrap;
  }
  .id-name {
    text-align: center;
    font-size: 9.6pt;
    font-weight: bold;
    color: #111827;
    padding: 1mm 1.5mm 0.8mm;
  }
  .id-blood {
    color: #c81e1e;
    font-size: 9.6pt;
    font-weight: bold;
  }
  .id-back-top {
    background-color: #d9ebf2;
    vertical-align: top;
    height: 27mm;
  }
  .id-back-meta td {
    padding: 0.5mm 1mm;
    font-size: 7pt;
    font-weight: bold;
    color: #111827;
  }
  .id-back-rules {
    padding: 1mm 2.8mm 1.6mm;
    font-size: 6.1pt;
    line-height: 1.5;
    color: #1f2937;
  }
</style>
@endsection

@section('content')
{{-- الوجه الأمامي: يملأ كامل أبعاد البطاقة 85.6mm × 54mm بدون فراغات --}}
<table class="id-card-front">
  <tr>
    <td style="padding:1.8mm 2.2mm 1.6mm;vertical-align:top;height:53.5mm;">
      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td style="width:28mm;" class="id-org-block">
            <div class="id-org-line1">الجمهورية اليمنية</div>
            <div class="id-org-line2">وزارة الداخلية</div>
            <div class="id-org-line3">مصلحة الأحوال المدنية والسجل المدني</div>
          </td>
          <td style="width:30mm;text-align:center;vertical-align:top;padding-top:0.5mm;">
            @if(!empty($emblem_uri))
              <img src="{{ $emblem_uri }}" style="width:18mm;" alt="الشعار">
            @endif
            <div class="id-title-text">بطاقة شخصية</div>
          </td>
          <td style="width:23mm;text-align:left;vertical-align:top;padding-top:0.5mm;" rowspan="2">
            @if($photo_data_uri)
              <img class="id-photo-img" src="{{ $photo_data_uri }}" alt="الصورة الشخصية">
            @else
              <table style="width:19mm;margin-right:auto;border-collapse:collapse;">
                <tr><td class="id-photo-empty">بدون صورة</td></tr>
              </table>
            @endif
          </td>
        </tr>
        <tr>
          <td class="id-label" style="text-align:right;vertical-align:middle;padding-top:0.6mm;">{{ $national_id_label }}</td>
          <td class="ltr" style="font-size:8.4pt;font-weight:bold;color:#111827;text-align:center;vertical-align:middle;padding-top:0.6mm;">{{ $display_identifier }}</td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;margin-top:0.8mm;">
        <tr>
          <td class="id-name">{{ $holder_name }}</td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;margin-top:0.6mm;">
        <tr>
          <td class="id-label" style="width:24mm;text-align:right;">مكان وتاريخ الميلاد</td>
          <td style="font-size:7.1pt;font-weight:bold;color:#111827;text-align:right;">{{ $birth_place_and_date ?: 'غير مسجل' }}</td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;margin-top:1.4mm;">
        <tr>
          <td style="width:18mm;text-align:center;vertical-align:middle;">
            <div class="id-label" style="font-size:6.2pt;">فصيلة الدم</div>
            <div class="id-blood ltr">{{ $blood_group ?: '—' }}</div>
          </td>
          <td style="width:49mm;text-align:center;vertical-align:middle;">
            @if(!empty($front_barcode))
              <barcode code="{{ $front_barcode }}" type="C128B" height="0.72" size="0.66" />
            @endif
          </td>
          <td style="width:14mm;text-align:left;vertical-align:bottom;padding-bottom:0.5mm;" class="ltr">
            <span style="font-size:7.6pt;font-weight:bold;color:#1f2937;">{{ $card_series ?? '7/A' }}</span>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<pagebreak />

{{-- الوجه الخلفي: يملأ كامل أبعاد البطاقة 85.6mm × 54mm بدون فراغات --}}
<table class="id-card-back">
  <tr class="id-back-top">
    <td style="padding:2mm 2.5mm 1.2mm;vertical-align:top;height:26.5mm;">
      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td style="width:58mm;vertical-align:top;">
            <table class="id-back-meta" style="width:100%;border-collapse:collapse;">
              <tr>
                <td style="width:19mm;text-align:right;">جهة الإصدار</td>
                <td style="text-align:center;">{{ $issuing_center }}</td>
              </tr>
              <tr>
                <td style="text-align:right;">تاريخ الإصدار</td>
                <td class="ltr" style="text-align:center;">{{ $issued_at }}</td>
              </tr>
              <tr>
                <td style="text-align:right;">تاريخ الانتهاء</td>
                <td class="ltr" style="text-align:center;">{{ $expires_at ?? 'غير محدد' }}</td>
              </tr>
            </table>
          </td>
          <td style="width:22mm;text-align:left;vertical-align:top;">
            @if(!empty($emblem_faded_uri))
              <img src="{{ $emblem_faded_uri }}" style="width:20mm;" alt="شعار خلف البطاقة">
            @endif
          </td>
        </tr>
      </table>
      <div class="id-back-rules">
        - البطاقة وثيقة تجريبية هامة يجب الحفاظ عليها.<br>
        - في حالة فقدان البطاقة أو تلفها يجب إبلاغ أقرب مركز شرطة أو الإبلاغ عبر المنصة.
      </div>
    </td>
  </tr>
  <tr>
    <td style="background-color:#ffffff;padding:2.2mm 3.5mm 1.5mm;text-align:center;vertical-align:middle;height:26mm;">
      <table style="width:100%;border-collapse:collapse;">
        <tr>
          @if(!empty($qr_code))
            <td style="width:16mm;text-align:center;vertical-align:middle;">
              <img src="{{ $qr_code }}" style="width:14mm;height:14mm;" alt="QR">
            </td>
            <td style="text-align:center;vertical-align:middle;">
              @if(!empty($back_barcode_uri))
                <img src="{{ $back_barcode_uri }}" style="width:52mm;height:15mm;" alt="Barcode">
              @endif
            </td>
          @else
            <td style="text-align:center;vertical-align:middle;">
              @if(!empty($back_barcode_uri))
                <img src="{{ $back_barcode_uri }}" style="width:58mm;height:16mm;" alt="Barcode">
              @endif
            </td>
          @endif
        </tr>
      </table>
      <table style="width:100%;border-collapse:collapse;margin-top:1.2mm;">
        <tr>
          <td class="ltr" style="text-align:right;padding-right:6mm;font-size:7.2pt;font-weight:bold;color:#111827;">
            {{ $display_identifier ?: $document_number }}
          </td>
          <td class="ltr" style="text-align:left;padding-left:2mm;font-size:6.8pt;font-weight:bold;color:#334155;">
            {{ $back_code ?? $copy_code }}
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
@endsection
