@extends('documents.pdf.layout')

@section('styles')
<style>
  body { font-size: 7.2pt; color: #162a2c; }
  .pass-page {
    width: 118.0mm;
    border: 0.45mm solid #1e4d4f;
    background-color: #e4ede7;
    border-collapse: collapse;
  }
  .pass-page-inner {
    width: 100%;
    border: 0.25mm solid #a8bdb1;
    background-color: #f8fbf9;
    border-collapse: collapse;
  }
  .pass-head td {
    padding: 1.1mm 1.8mm;
    vertical-align: middle;
    background-color: #e4ede7;
    border-bottom: 0.35mm solid #1e4d4f;
  }
  .pass-title-ar {
    font-size: 8.6pt;
    font-weight: bold;
    color: #133c3e;
  }
  .pass-sub-ar {
    font-size: 5.8pt;
    color: #3b5d5e;
  }
  .pass-title-en {
    font-family: dejavusans, sans-serif;
    font-size: 7.2pt;
    font-weight: bold;
    color: #133c3e;
  }
  .pass-sub-en {
    font-family: dejavusans, sans-serif;
    font-size: 5.4pt;
    color: #3b5d5e;
  }
  .pass-badge {
    width: 13mm;
    height: 9mm;
    border: 0.35mm solid #1e4d4f;
    background-color: #ffffff;
    color: #1e4d4f;
    text-align: center;
    vertical-align: middle;
    font-size: 5.6pt;
    font-weight: bold;
  }
  .pass-meta-strip {
    background-color: #edf3ef;
    border-bottom: 0.25mm solid #b8c9be;
  }
  .pass-meta-strip td {
    padding: 0.7mm 1.8mm;
    font-size: 6.2pt;
  }
  .pass-lbl {
    font-size: 5.5pt;
    color: #486567;
    font-weight: bold;
  }
  .pass-lbl-en {
    font-family: dejavusans, sans-serif;
    font-size: 5pt;
    color: #5b7779;
  }
  .pass-val {
    font-size: 7pt;
    font-weight: bold;
    color: #0e2426;
  }
  .pass-grid td {
    padding: 0.7mm 1.5mm;
    border-bottom: 0.2mm solid #dce6e0;
    vertical-align: middle;
  }
  .pass-photo-box {
    width: 22mm;
    height: 27mm;
    padding: 0.6mm;
    border: 0.4mm solid #3b5d5e;
    background-color: #ffffff;
    text-align: center;
    vertical-align: middle;
  }
  .pass-stamp-box {
    width: 22mm;
    height: 7.5mm;
    border: 0.3mm dashed #7b9385;
    background-color: #eef3ef;
    text-align: center;
    vertical-align: middle;
    font-size: 5pt;
    color: #486567;
    font-weight: bold;
  }
  .pass-footer-band {
    background-color: #f0f5f2;
    border-top: 0.35mm solid #1e4d4f;
  }
  .pass-visa-bg {
    border: 0.45mm solid #2a5648;
    background-color: #f2f5f2;
    width: 118.5mm;
    border-collapse: collapse;
  }
  .pass-visa-inner {
    border: 0.3mm solid #9db4a5;
    padding: 1.5mm;
    background-color: #f6f8f6;
  }
  .pass-visa-box {
    border: 0.35mm dashed #86a190;
    background-color: #fbfcfb;
    text-align: center;
    padding: 6.5mm 4mm;
  }
</style>
@endsection

@section('content')
{{-- الصفحة 1: صفحة البيانات والتعريف (بأبعاد ICAO 9303 ID-3: 125×88 ملم وبحقول القاعدة فقط) --}}
<table class="pass-page">
  <tr>
    <td style="padding:1mm;">
      <table class="pass-page-inner">
        <tr>
          <td>
            <table class="pass-head">
        <tr>
          <td style="width:45mm;">
            <span class="pass-title-ar">جواز سفر — نموذج تجريبي</span><br>
            <span class="pass-sub-ar">{{ $issuing_authority }}</span>
          </td>
          <td style="width:16mm;text-align:center;">
            <table style="width:13mm;margin:0 auto;border-collapse:collapse;">
              <tr><td class="pass-badge">SIM<br>تجريبي</td></tr>
            </table>
          </td>
          <td style="width:48mm;text-align:left;" class="ltr">
            <span class="pass-title-en">PASSPORT (DEMO)</span><br>
            <span class="pass-sub-en">E-ISSUANCE SIMULATION</span>
          </td>
        </tr>
      </table>

      <table class="pass-meta-strip">
        <tr>
          <td style="width:24mm;">
            <span class="pass-lbl">النوع / <span class="pass-lbl-en">Type</span></span><br>
            <span class="pass-val ltr">P (SIM)</span>
          </td>
          <td style="width:32mm;">
            <span class="pass-lbl">رمز المنصة / <span class="pass-lbl-en">Code</span></span><br>
            <span class="pass-val ltr">E-SIM</span>
          </td>
          <td style="text-align:left;">
            <span class="pass-lbl">رقم الجواز / <span class="pass-lbl-en">Passport No.</span></span><br>
            <span class="ltr" style="font-size:8pt;font-weight:bold;color:#991b1b;">{{ $document_number }}</span>
          </td>
        </tr>
      </table>

      <table>
        <tr>
          <td style="vertical-align:top;padding:1mm 1.2mm;">
            <table class="pass-grid">
              <tr>
                <td colspan="2">
                  <span class="pass-lbl">الاسم الكامل / <span class="pass-lbl-en">Full Name</span></span><br>
                  <span class="pass-val" style="font-size:8.2pt;">{{ $holder_name }}</span>
                </td>
              </tr>
              <tr>
                <td style="width:52%;">
                  <span class="pass-lbl">الرقم الوطني / <span class="pass-lbl-en">National ID</span></span><br>
                  <span class="pass-val ltr">{{ $national_id ?: 'غير مسجل' }}</span>
                </td>
                <td style="width:48%;">
                  <span class="pass-lbl">الجنسية / <span class="pass-lbl-en">Nationality</span></span><br>
                  <span class="pass-val" style="color:#166534;">{{ $nationality ?: 'غير محددة' }}</span>
                </td>
              </tr>
              <tr>
                <td>
                  <span class="pass-lbl">تاريخ الميلاد / <span class="pass-lbl-en">Date of Birth</span></span><br>
                  <span class="pass-val ltr">{{ $birth_date ?: 'غير مسجل' }}</span>
                </td>
                <td>
                  <span class="pass-lbl">الجنس / <span class="pass-lbl-en">Sex</span></span><br>
                  <span class="pass-val">{{ $gender ?: 'غير محدد' }}</span>
                </td>
              </tr>
              <tr>
                <td>
                  <span class="pass-lbl">مكان الميلاد / <span class="pass-lbl-en">Place of Birth</span></span><br>
                  <span class="pass-val">{{ $birth_place ?: 'غير مسجل' }}</span>
                </td>
                <td>
                  <span class="pass-lbl">مكتب الإصدار / <span class="pass-lbl-en">Issuing Office</span></span><br>
                  <span class="pass-val">{{ $office_name }}</span>
                </td>
              </tr>
              <tr>
                <td style="border-bottom:none;">
                  <span class="pass-lbl">تاريخ الإصدار / <span class="pass-lbl-en">Date of Issue</span></span><br>
                  <span class="pass-val ltr">{{ $issued_at }}</span>
                </td>
                <td style="border-bottom:none;">
                  <span class="pass-lbl">تاريخ الانتهاء / <span class="pass-lbl-en">Date of Expiry</span></span><br>
                  <span class="pass-val ltr">{{ $expires_at ?? 'غير محدد' }}</span>
                </td>
              </tr>
            </table>
          </td>
          <td style="width:26mm;vertical-align:top;padding:1.2mm 0.5mm 1mm 1.5mm;text-align:left;">
            <table style="width:22mm;margin-right:auto;border-collapse:collapse;">
              <tr>
                <td class="pass-photo-box">
                  @if($photo_data_uri)
                    <img src="{{ $photo_data_uri }}" style="width:20mm;height:25mm;" alt="الصورة الشخصية">
                  @else
                    <span style="font-size:6pt;color:#627d98;">بدون صورة</span>
                  @endif
                </td>
              </tr>
              <tr><td style="height:1mm;"></td></tr>
              <tr>
                <td class="pass-stamp-box">نموذج تجريبي<br>غير صالح للسفر</td>
              </tr>
            </table>
          </td>
        </tr>
      </table>

      <table class="pass-footer-band">
        <tr>
          <td style="width:18mm;padding:1mm 1.4mm;text-align:center;vertical-align:middle;">
            @if($qr_code)
              <img src="{{ $qr_code }}" style="width:13.5mm;height:13.5mm;" alt="QR">
            @endif
          </td>
          <td style="padding:1mm 1.2mm;vertical-align:middle;">
            <table style="width:100%;border-collapse:collapse;margin-bottom:0.8mm;">
              <tr>
                <td class="notice-bar" style="padding:0.8mm 1.5mm;font-size:5.5pt;border:0.35mm solid #b91c1c;">
                  {{ $notice }} — غير صالح للسفر أو العبور الحدودي
                </td>
              </tr>
            </table>
            <table style="font-size:5.4pt;color:#334e68;">
              <tr>
                <td>رقم الطلب: <span class="ltr" style="font-weight:bold;">{{ $application_number ?? '—' }}</span></td>
                <td style="text-align:left;" class="ltr">{{ $copy_code ?? 'SIM-V1' }}</td>
              </tr>
            </table>
          </td>
          <td style="width:36mm;padding:1mm 1.4mm;text-align:center;vertical-align:middle;">
            <barcode code="{{ $barcode_code ?? $document_number }}" type="C128A" height="0.35" size="0.58" />
            <div class="ltr" style="font-size:5pt;color:#334e68;text-align:center;margin-top:0.3mm;">{{ $document_number }}</div>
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

{{-- الصفحة 2: صفحة التأشيرات المرجعية المستلهمة من الصورة المرفقة (رقم 35 / التأشيرات / Visas) --}}
<table class="pass-visa-bg">
  <tr>
    <td style="padding:1.5mm;">
      <table class="pass-visa-inner">
        <tr>
          <td>
            <table style="border-bottom:0.25mm solid #9db4a5;">
              <tr>
                <td style="width:20mm;padding:1mm 2mm;font-size:9pt;font-weight:bold;color:#3e5f53;">٢</td>
                <td style="padding:1mm 2mm;text-align:center;">
                  <span style="font-size:9pt;font-weight:bold;color:#1e4d4f;">التأشيرات</span>
                  &nbsp;&nbsp;|&nbsp;&nbsp;
                  <span class="ltr" style="font-family:dejavusans,sans-serif;font-size:8pt;font-weight:bold;color:#1e4d4f;">Visas</span>
                </td>
                <td style="width:20mm;padding:1mm 2mm;text-align:left;font-size:8.5pt;font-weight:bold;color:#3e5f53;" class="ltr">2</td>
              </tr>
            </table>

            <div style="padding:4.5mm 4mm;">
              <table style="width:100%;border-collapse:collapse;">
                <tr>
                  <td class="pass-visa-box">
                    <table style="width:28mm;margin:0 auto 2.5mm;border-collapse:collapse;">
                      <tr>
                        <td style="border:0.35mm solid #5f8072;background-color:#eef3ef;color:#2a5648;padding:1.8mm;text-align:center;font-size:6.2pt;font-weight:bold;">
                          منصة الإصدار الآلي<br>محاكاة تعليمية
                        </td>
                      </tr>
                    </table>
                    <div style="font-size:7.6pt;font-weight:bold;color:#1e4d4f;margin-bottom:1.5mm;">
                      صفحة تأشيرات تجريبية — للعرض الأكاديمي داخل المنصة فقط
                    </div>
                    <div style="font-size:6.2pt;color:#486567;line-height:1.55;">
                      تم تصميم نسق هذه الصفحة وتدرجها اللوني استنادًا إلى مرجع صفحة التأشيرات المرفق (رقم 35 / ٣٥)،<br>
                      وتم استبدال الشعار الرسمي بهوية المنصة التعليمية مع الاحتفاظ ببيانات صفحة التعريف في الصفحة الأولى<br>
                      لحين إرفاق صورة صفحة البيانات الشخصية للمرجع الأصلي.
                    </div>
                  </td>
                </tr>
              </table>
            </div>

            <table style="border-top:0.25mm solid #9db4a5;background-color:#e9f0ec;">
              <tr>
                <td style="width:16mm;padding:1mm 1.5mm;text-align:center;vertical-align:middle;">
                  @if($qr_code)
                    <img src="{{ $qr_code }}" style="width:12mm;height:12mm;" alt="QR">
                  @endif
                </td>
                <td style="padding:1mm 1.5mm;font-size:5.8pt;color:#991b1b;font-weight:bold;vertical-align:middle;">
                  {{ $notice }} — لا يمنح حق السفر أو دخول أي دولة
                </td>
                <td style="width:32mm;padding:1mm 1.5mm;text-align:left;font-size:6.2pt;font-weight:bold;color:#1e4d4f;vertical-align:middle;" class="ltr">
                  {{ $document_number }}<br>
                  <span style="font-size:5.2pt;color:#486567;">{{ $copy_code ?? 'SIM-V1' }}</span>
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
