@extends('documents.pdf.layout')

@section('styles')
<style>
  body {
    font-size: 6pt;
    color: #0f252e;
    margin: 0;
    padding: 0;
  }
  .dl-frame {
    width: 83.4mm;
    border: 0.35mm solid #085466;
    background-color: #f6fbfc;
    border-collapse: collapse;
  }
  .dl-academic-bar {
    background-color: #991b1b;
    color: #ffffff;
    text-align: center;
    font-size: 4.8pt;
    font-weight: bold;
    padding: 0.45mm 1mm;
    letter-spacing: 0.1px;
  }
  .dl-geo-accent {
    height: 0.7mm;
    background-color: #d9b83f;
    font-size: 1pt;
    line-height: 0.7mm;
  }
  .dl-head td {
    padding: 0.7mm 1.2mm 0.5mm;
    vertical-align: middle;
    background-color: #eaf5f8;
    border-bottom: 0.25mm solid #0b6b82;
  }
  .dl-org-ar {
    font-size: 5.5pt;
    font-weight: bold;
    line-height: 1.22;
    color: #084152;
    text-align: right;
  }
  .dl-org-en {
    font-size: 4.9pt;
    font-weight: bold;
    line-height: 1.22;
    color: #084152;
    font-family: dejavusans, sans-serif;
    text-align: left;
    direction: ltr;
  }
  .dl-emblem {
    width: 11.5mm;
    height: 7.5mm;
    border: 0.35mm solid #0b6b82;
    background-color: #ffffff;
    color: #085466;
    text-align: center;
    vertical-align: middle;
    font-size: 4.6pt;
    font-weight: bold;
    line-height: 1.15;
  }
  .dl-title-band td {
    padding: 0.5mm 1.2mm;
    font-size: 6pt;
    font-weight: bold;
    background-color: #ffffff;
    border-bottom: 0.25mm solid #cbd5e1;
  }
  .dl-name-box {
    text-align: center;
    padding: 0.55mm 1.2mm 0.35mm;
    background-color: #f6fbfc;
    border-bottom: 0.2mm solid #dbe7ec;
  }
  .dl-name-ar {
    font-size: 7.1pt;
    font-weight: bold;
    color: #06313d;
    line-height: 1.15;
  }
  .dl-name-en {
    font-size: 5.3pt;
    font-weight: bold;
    color: #334155;
    font-family: dejavusans, sans-serif;
    letter-spacing: 0.2px;
    line-height: 1.15;
  }
  .dl-rows td {
    padding: 0.36mm 0.7mm;
    font-size: 5.5pt;
    vertical-align: middle;
    border-bottom: 0.12mm dotted #d7e3e8;
  }
  .dl-label-ar {
    width: 15.5mm;
    font-weight: bold;
    color: #084152;
    text-align: right;
    white-space: nowrap;
  }
  .dl-val {
    text-align: center !important;
    font-weight: bold;
    color: #0f172a;
    white-space: nowrap;
  }
  .dl-label-en {
    width: 16.5mm;
    font-family: dejavusans, sans-serif;
    font-weight: bold;
    color: #475569;
    text-align: left;
    direction: ltr;
    white-space: nowrap;
    font-size: 5.1pt;
  }
  .dl-photo-box {
    width: 16.2mm;
    height: 19.6mm;
    border: 0.35mm solid #0b6b82;
    background-color: #ffffff;
    text-align: center;
    vertical-align: middle;
    padding: 0.3mm;
  }
  .dl-demo-badge {
    width: 16.2mm;
    border: 0.25mm dashed #b45309;
    background-color: #fffbeb;
    color: #92400e;
    text-align: center;
    font-size: 4.4pt;
    font-weight: bold;
    padding: 0.45mm 0.3mm;
    line-height: 1.15;
  }
  /* Back Side */
  .dl-back-frame {
    width: 83.4mm;
    border: 0.35mm solid #085466;
    background-color: #ffffff;
    border-collapse: collapse;
  }
  .dl-back-top td {
    padding: 1.1mm 1.4mm 0.8mm;
    vertical-align: middle;
    background-color: #f6fbfc;
    border-bottom: 0.25mm solid #cbd5e1;
  }
  .dl-class-box {
    border: 0.35mm solid #0b6b82;
    background-color: #f2f9fb;
    padding: 1.3mm 1.8mm;
    font-size: 5.7pt;
    line-height: 1.45;
    color: #0f252e;
  }
  .dl-qr-box {
    width: 17.5mm;
    height: 17.5mm;
    border: 0.25mm solid #0b6b82;
    background-color: #ffffff;
    text-align: center;
    vertical-align: middle;
    padding: 0.6mm;
  }
</style>
@endsection

@section('content')
{{-- ===================== الوجه الأمامي (85.60 × 53.98 ملم) ===================== --}}
<table class="dl-frame">
  <tr><td class="dl-academic-bar">نموذج أكاديمي تجريبي – غير صالح للاستخدام الرسمي</td></tr>
  <tr><td class="dl-geo-accent">&nbsp;</td></tr>
  <tr>
    <td>
      <table class="dl-head">
        <tr>
          <td style="width:34mm;" class="dl-org-ar">
            منصة الإصدار الآلي الموحد<br>
            الإدارة العامة للمرور (محاكاة)<br>
            <span style="font-size:4.6pt;color:#475569;">{{ $issuing_center }}</span>
          </td>
          <td style="width:13mm;text-align:center;">
            <table style="width:11.5mm;margin:0 auto;border-collapse:collapse;">
              <tr>
                <td class="dl-emblem">
                  <span style="color:#0b6b82;font-size:5.4pt;">◆</span><br>
                  منصة<br>تجريبية
                </td>
              </tr>
            </table>
          </td>
          <td style="width:34mm;" class="dl-org-en">
            Automated E-Issuance<br>
            Traffic Sector (Demo)<br>
            <span style="font-size:4.4pt;color:#475569;">Academic Prototype</span>
          </td>
        </tr>
      </table>

      <table class="dl-title-band">
        <tr>
          <td style="width:18mm;text-align:right;color:#084152;white-space:nowrap;">رخصة قيادة :</td>
          <td style="text-align:center;">
            <span class="ltr" style="color:#b91c1c;font-size:6.3pt;">{{ $document_number }}</span>
            @if(filled($license_class))
              <span style="color:#085466;font-size:5.4pt;"> — فئة: {{ $license_class }}</span>
            @endif
          </td>
          <td style="width:23mm;text-align:left;font-family:dejavusans,sans-serif;color:#084152;white-space:nowrap;font-size:5.3pt;" class="ltr">Driving License:</td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td class="dl-name-box">
            <div class="dl-name-ar">{{ $holder_name }}</div>
            @if(filled($holder_name_en))
              <div class="dl-name-en ltr" style="text-align:center;">{{ $holder_name_en }}</div>
            @endif
          </td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td style="width:63.5mm;vertical-align:top;padding:0.45mm 0.8mm 0.45mm 0.4mm;">
            <table class="dl-rows">
              <tr>
                <td class="dl-label-ar">الرقم الوطني :</td>
                <td class="dl-val ltr">{{ $national_id ?: 'غير مسجل' }}</td>
                <td class="dl-label-en">ID. :</td>
              </tr>
              <tr>
                <td class="dl-label-ar">تاريخ الميلاد :</td>
                <td class="dl-val ltr">{{ $birth_date ?: 'غير مسجل' }}</td>
                <td class="dl-label-en">Birth Date :</td>
              </tr>
              <tr>
                <td class="dl-label-ar">الجنسية :</td>
                <td class="dl-val" style="color:#166534;">
                  {{ $nationality ?: 'يمني' }}
                  @if(filled($nationality_en))
                    <span class="ltr" style="font-family:dejavusans,sans-serif;font-size:5pt;color:#0f252e;"> / {{ $nationality_en }}</span>
                  @endif
                </td>
                <td class="dl-label-en">Nat. :</td>
              </tr>
              <tr>
                <td class="dl-label-ar">فصيلة الدم :</td>
                <td class="dl-val ltr" style="color:#b91c1c;">{{ $blood_group ?: '—' }}</td>
                <td class="dl-label-en">Bl. Group :</td>
              </tr>
              <tr>
                <td class="dl-label-ar">تاريخ الإصدار :</td>
                <td class="dl-val ltr">{{ $issued_at }}</td>
                <td class="dl-label-en">Iss. Date :</td>
              </tr>
              <tr>
                <td class="dl-label-ar" style="border-bottom:none;">تاريخ الانتهاء :</td>
                <td class="dl-val ltr" style="border-bottom:none;">{{ $expires_at ?? 'غير محدد' }}</td>
                <td class="dl-label-en" style="border-bottom:none;">Exp. Date :</td>
              </tr>
            </table>
          </td>
          <td style="width:19.5mm;vertical-align:top;padding:0.6mm 0.4mm 0.5mm 1mm;text-align:left;">
            <table style="width:16.2mm;margin-right:auto;border-collapse:collapse;">
              <tr>
                <td class="dl-photo-box">
                  @if($photo_data_uri)
                    <img src="{{ $photo_data_uri }}" style="width:15.4mm;height:18.8mm;" alt="صورة المواطن">
                  @else
                    <span style="font-size:4.8pt;color:#64748b;">صورة<br>المواطن</span>
                  @endif
                </td>
              </tr>
              <tr><td style="height:0.6mm;font-size:1pt;">&nbsp;</td></tr>
              <tr>
                <td class="dl-demo-badge">بطاقة تجريبية<br>للعرض الأكاديمي</td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<pagebreak />

{{-- ===================== الوجه الخلفي (85.60 × 53.98 ملم) ===================== --}}
<table class="dl-back-frame">
  <tr><td class="dl-academic-bar">نموذج أكاديمي تجريبي – غير صالح للاستخدام الرسمي</td></tr>
  <tr><td class="dl-geo-accent">&nbsp;</td></tr>
  <tr>
    <td>
      <table class="dl-back-top">
        <tr>
          <td style="width:30mm;text-align:right;vertical-align:middle;">
            <div style="font-size:5.3pt;font-weight:bold;color:#084152;">تاريخ أول رخصة :</div>
            <div class="ltr" style="font-size:6.1pt;font-weight:bold;color:#0f172a;text-align:right;margin-top:0.3mm;">{{ $first_issued_at }}</div>
            <div class="ltr" style="font-size:4.5pt;color:#64748b;font-family:dejavusans,sans-serif;text-align:right;">First Issue Date</div>
          </td>
          <td style="width:52mm;text-align:center;vertical-align:middle;">
            <barcode code="{{ $barcode_code }}" type="C128A" height="0.50" size="0.65" />
            <div class="ltr" style="font-size:5.4pt;font-weight:bold;color:#1e293b;margin-top:0.35mm;text-align:center;font-family:dejavusans,sans-serif;">
              {{ $document_number }}
            </div>
          </td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td style="padding:1.3mm 1.5mm 1mm;">
            <table style="width:100%;border-collapse:collapse;">
              <tr>
                <td class="dl-class-box">
                  <div style="font-weight:bold;color:#085466;font-size:6pt;margin-bottom:0.4mm;">
                    فئة الرخصة: {{ $license_class ?: 'خصوصي' }}
                  </div>
                  <div style="color:#1e293b;">
                    {{ $license_class_description }}
                  </div>
                </td>
              </tr>
            </table>
          </td>
        </tr>
      </table>

      <table style="width:100%;border-collapse:collapse;">
        <tr>
          <td style="padding:0.4mm 1.5mm 1.3mm;vertical-align:middle;">
            <div style="font-size:5.6pt;font-weight:bold;color:#084152;margin-bottom:0.4mm;">
              التحقق الإلكتروني عبر منصة الإصدار الآلي
            </div>
            <div style="font-size:5pt;color:#475569;line-height:1.4;">
              امسح رمز الاستجابة السريعة (QR) للتحقق من بيانات هذه الرخصة التجريبية عبر صفحة التحقق داخل المنصة.
            </div>
            <div style="font-size:4.7pt;color:#64748b;margin-top:0.8mm;">
              المرجع الفني: <span class="ltr" style="font-family:dejavusans,sans-serif;">{{ $technical_ref }}</span>
              &nbsp;|&nbsp;
              النسخة: <span class="ltr" style="font-family:dejavusans,sans-serif;">{{ $copy_code }}</span>
            </div>
          </td>
          <td style="width:20mm;padding:0.3mm 0.4mm 1.2mm 1.5mm;text-align:left;vertical-align:middle;">
            <table style="width:17.5mm;margin-right:auto;border-collapse:collapse;">
              <tr>
                <td class="dl-qr-box">
                  @if($qr_code)
                    <img src="{{ $qr_code }}" style="width:16mm;height:16mm;" alt="QR">
                  @else
                    <span style="font-size:4.5pt;color:#64748b;">QR</span>
                  @endif
                </td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
@endsection
