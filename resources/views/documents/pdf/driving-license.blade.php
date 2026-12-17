@extends('documents.pdf.layout')

@section('styles')
<style>
  body { font-size: 6.2pt; color: #162433; }
  .dl-card {
    width: 81.2mm;
    border: 0.35mm solid #1b3a57;
    background-color: #fbfcfe;
    border-collapse: collapse;
  }
  .dl-head td {
    padding: 0.8mm 1.2mm;
    vertical-align: top;
  }
  .dl-org-ar {
    font-size: 6pt;
    font-weight: bold;
    line-height: 1.25;
    color: #0f2942;
  }
  .dl-org-en {
    font-size: 5.3pt;
    font-weight: bold;
    line-height: 1.25;
    color: #0f2942;
    font-family: dejavusans, sans-serif;
  }
  .dl-emblem {
    width: 11mm;
    height: 9.5mm;
    border: 0.35mm solid #1b3a57;
    background-color: #e9f2f9;
    color: #1b3a57;
    text-align: center;
    vertical-align: middle;
    font-size: 5.2pt;
    font-weight: bold;
  }
  .dl-title-band {
    background-color: #e9f1f7;
    border-top: 0.25mm solid #94a3b8;
    border-bottom: 0.25mm solid #94a3b8;
  }
  .dl-title-band td {
    padding: 0.6mm 1.2mm;
    font-size: 6.6pt;
    font-weight: bold;
  }
  .dl-name {
    text-align: center;
    font-size: 7.4pt;
    font-weight: bold;
    color: #0b2545;
    padding: 0.6mm 1.2mm 0.3mm;
  }
  .dl-rows td {
    padding: 0.32mm 0.8mm;
    font-size: 5.7pt;
    vertical-align: middle;
  }
  .dl-label-ar {
    width: 16mm;
    font-weight: bold;
    color: #1e293b;
    text-align: right;
    white-space: nowrap;
  }
  .dl-val {
    text-align: center;
    font-weight: bold;
    color: #0f172a;
  }
  .dl-label-en {
    width: 18mm;
    font-family: dejavusans, sans-serif;
    font-weight: bold;
    color: #334155;
    text-align: left;
    direction: ltr;
    white-space: nowrap;
  }
  .dl-photo-cell {
    width: 15.5mm;
    height: 18.5mm;
    border: 0.35mm solid #64748b;
    background-color: #ffffff;
    text-align: center;
    vertical-align: middle;
  }
  .dl-seal-cell {
    width: 15.5mm;
    height: 8mm;
    border: 0.3mm dashed #94a3b8;
    background-color: #f1f5f9;
    text-align: center;
    vertical-align: middle;
    font-size: 4.8pt;
    color: #475569;
    font-weight: bold;
  }
  .dl-back-card {
    width: 81.2mm;
    border: 0.35mm solid #334155;
    background-color: #ffffff;
    border-collapse: collapse;
  }
  .dl-tech-title {
    text-align: center;
    font-size: 6.5pt;
    font-weight: bold;
    text-decoration: underline;
    color: #0f172a;
    padding-bottom: 0.6mm;
  }
  .dl-tech-box {
    border: 0.35mm solid #334155;
    padding: 1.2mm 1.6mm;
    background-color: #f8fafc;
    font-size: 5.8pt;
    line-height: 1.45;
  }
</style>
@endsection

@section('content')
{{-- الوجه الأمامي وفق التنظيم المرجعي وبالمقاس القياسي CR80 مع هوية تجريبية غير رسمية --}}
<table class="dl-card">
  <tr>
    <td>
      <table class="dl-head">
        <tr>
          <td style="width:31mm;" class="dl-org-ar">
            منصة الإصدار الآلي<br>
            قطاع المرور التجريبي<br>
            <span style="font-size:5.2pt;color:#475569;">{{ $issuing_center }}</span>
          </td>
          <td style="width:14mm;text-align:center;">
            <table style="width:11mm;margin:0 auto;border-collapse:collapse;">
              <tr><td class="dl-emblem">نموذج<br>تجريبي</td></tr>
            </table>
          </td>
          <td style="width:33mm;" class="dl-org-en ltr">
            E-Issuance Simulation<br>
            Traffic Sector (Demo)<br>
            <span style="font-size:4.9pt;color:#475569;">Academic Prototype</span>
          </td>
        </tr>
      </table>

      <table class="dl-title-band">
        <tr>
          <td style="width:19mm;text-align:right;color:#0f2942;white-space:nowrap;">رخصة قيادة :</td>
          <td style="text-align:center;color:#b91c1c;">
            <span class="ltr">{{ $document_number }}</span>
            @if(filled($license_class))
              <span style="color:#1e3a5f;font-size:5.7pt;"> ({{ $license_class }})</span>
            @endif
          </td>
          <td style="width:26mm;text-align:left;font-family:dejavusans,sans-serif;color:#0f2942;white-space:nowrap;" class="ltr">Driving License:</td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;">
        <tr><td class="dl-name">{{ $holder_name }}</td></tr>
      </table>

      <table>
        <tr>
          <td style="vertical-align:top;padding:0.4mm 1mm;">
            <table class="dl-rows">
              <tr>
                <td class="dl-label-ar">الرقم الوطني :</td>
                <td class="dl-val ltr">{{ $national_id ?: 'غير مسجل' }}</td>
                <td class="dl-label-en">: ID.</td>
              </tr>
              <tr>
                <td class="dl-label-ar">تاريخ الميلاد :</td>
                <td class="dl-val ltr">{{ $birth_date ?: 'غير مسجل' }}</td>
                <td class="dl-label-en">: Birth Date</td>
              </tr>
              <tr>
                <td class="dl-label-ar">الجنسية :</td>
                <td class="dl-val" style="color:#166534;">{{ $nationality ?: 'غير محددة' }}</td>
                <td class="dl-label-en">: Nat.</td>
              </tr>
              <tr>
                <td class="dl-label-ar">فصيلة الدم :</td>
                <td class="dl-val ltr" style="color:#b91c1c;">{{ $blood_group ?: '—' }}</td>
                <td class="dl-label-en">: Bl. Group</td>
              </tr>
              <tr>
                <td class="dl-label-ar">تاريخ الإصدار :</td>
                <td class="dl-val ltr">{{ $issued_at }}</td>
                <td class="dl-label-en">: Iss. Date</td>
              </tr>
              <tr>
                <td class="dl-label-ar">تاريخ الانتهاء :</td>
                <td class="dl-val ltr">{{ $expires_at ?? 'غير محدد' }}</td>
                <td class="dl-label-en">: Exp. Date</td>
              </tr>
            </table>
          </td>
          <td style="width:18mm;vertical-align:top;padding:0.5mm 0 0.5mm 1mm;text-align:left;">
            <table style="width:15.5mm;margin-right:auto;border-collapse:collapse;">
              <tr>
                <td class="dl-photo-cell">
                  @if($photo_data_uri)
                    <img src="{{ $photo_data_uri }}" style="width:15mm;height:18mm;" alt="الصورة">
                  @else
                    <span style="font-size:5pt;color:#64748b;">بدون صورة</span>
                  @endif
                </td>
              </tr>
              <tr><td style="height:0.8mm;"></td></tr>
              <tr>
                <td class="dl-seal-cell">
                  نموذج تجريبي<br>غير رسمي
                </td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<pagebreak />

{{-- الوجه الخلفي: باركود علوي + صندوق الفحص الفني + رمز QR للتحقق التجريبي --}}
<table class="dl-back-card">
  <tr>
    <td style="padding:1.2mm 1.5mm 0.8mm;text-align:center;">
      <barcode code="{{ $barcode_code }}" type="C128A" height="0.45" size="0.72" />
      <div class="ltr" style="font-size:5.6pt;font-weight:bold;color:#1e293b;margin-top:0.3mm;text-align:center;">
        {{ $document_number }}
      </div>
    </td>
  </tr>
  <tr>
    <td style="padding:0.4mm 2mm 0.8mm;">
      <table>
        <tr>
          <td style="width:16mm;font-size:5.4pt;color:#334155;" class="ltr">{{ $technical_ref }}</td>
          <td class="dl-tech-title">الفحص الفني لقيادة المركبة</td>
          <td style="width:16mm;"></td>
        </tr>
      </table>
      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td class="dl-tech-box">
            <strong>فئة الرخصة:</strong> {{ $license_class ?: 'غير محددة' }}
            &nbsp;|&nbsp;
            <strong>جهة الإصدار:</strong> {{ $issuing_center }}<br>
            <span style="color:#991b1b;font-weight:bold;">{{ $notice }} — لا يمنح تصريحًا بالقيادة</span>
          </td>
        </tr>
      </table>
    </td>
  </tr>
  <tr>
    <td style="padding:0.6mm 2mm 1.2mm;">
      <table>
        <tr>
          <td style="width:15mm;text-align:center;vertical-align:middle;">
            @if($qr_code)
              <img src="{{ $qr_code }}" style="width:13mm;height:13mm;" alt="QR">
            @endif
          </td>
          <td style="font-size:5.4pt;color:#334155;vertical-align:middle;padding-right:1.5mm;">
            رمز التحقق التجريبي داخل المنصة الإلكترونية فقط.<br>
            نسخة القالب: <span class="ltr">{{ $copy_code }}</span>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
@endsection
