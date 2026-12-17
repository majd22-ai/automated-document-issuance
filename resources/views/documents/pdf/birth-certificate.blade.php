@extends('documents.pdf.layout')

@section('styles')
<style>
  body { font-size: 10.5pt; color: #172b3a; line-height: 1.65; }
  .frame {
    border: 2px solid #2b5c8f;
    padding: 10mm;
    background-color: #fbfdff;
  }
  .inner-frame {
    border: 1px solid #93b4d8;
    padding: 8mm;
  }
  .bismillah {
    text-align: center;
    font-size: 12pt;
    font-weight: bold;
    color: #1b365d;
    margin-bottom: 6mm;
  }
  .org-block {
    text-align: center;
    font-size: 13pt;
    font-weight: bold;
    color: #102a43;
    line-height: 1.8;
    margin-bottom: 8mm;
  }
  .banner-title {
    background-color: #2b5c8f;
    color: #ffffff;
    text-align: center;
    font-size: 16pt;
    font-weight: bold;
    padding: 3.5mm 6mm;
    margin: 5mm 0 7mm;
  }
  .instructions-title {
    text-align: center;
    color: #9e2a2b;
    font-size: 13pt;
    font-weight: bold;
    border-bottom: 1.5px solid #9e2a2b;
    padding-bottom: 2mm;
    margin: 6mm auto 4mm;
    width: 60%;
  }
  .instructions-list td {
    padding: 2mm 1mm;
    font-size: 10.5pt;
    color: #1f2937;
  }
  .data-table {
    margin-top: 4mm;
  }
  .data-table th, .data-table td {
    border: 1px solid #78909c;
    padding: 2.6mm 3mm;
    font-size: 10pt;
    text-align: right;
  }
  .data-table th {
    width: 34%;
    background-color: #edf3f6;
    color: #102a43;
    font-weight: bold;
  }
  .ref-red {
    color: #b91c1c;
    font-weight: bold;
    font-size: 12pt;
  }
</style>
@endsection

@section('content')
{{-- الصفحة 1: الغلاف والترويسة والتعليمات (وفق هيكل المرجع مع هوية تجريبية) --}}
<div class="frame">
  <div class="inner-frame">
    <div class="bismillah">بسم الله الرحمن الرحيم</div>

    <div class="notice-bar" style="padding:2.5mm;margin-bottom:6mm;font-size:9.5pt;">
      {{ $notice }}
    </div>

    <div class="org-block">
      منصة الإصدار الآلي للوثائق (محاكاة تعليمية)<br>
      قطاع الأحوال المدنية والسجل المدني التجريبي
    </div>

    <div class="banner-title">شهادة ميلاد — نموذج تجريبي</div>

    <div class="instructions-title">تعليمات هامة</div>
    <table class="instructions-list">
      <tr><td>- شهادة الميلاد التجريبية وثيقة محاكاة هامة يجب الحفاظ عليها.</td></tr>
      <tr><td>- عند فقدان هذه الوثيقة يجب الإبلاغ عبر المنصة الإلكترونية.</td></tr>
      <tr><td>- محاولة الحصول على أكثر من وثيقة لنفس السجل تخضع للتدقيق والرفض.</td></tr>
      <tr><td>- أي كشط أو تغيير في هذه الوثيقة يلغي صلاحيتها التحققية.</td></tr>
    </table>

    <table style="margin-top:10mm;">
      <tr>
        <td style="text-align:right;font-size:9.5pt;color:#486581;">
          نموذج محاكاة تعليمي غير رسمي
        </td>
        <td class="ltr ref-red" style="text-align:left;">
          {{ $certificate_number }}
        </td>
      </tr>
    </table>
  </div>
</div>

<pagebreak />

{{-- الصفحة 2: صفحة بيانات المولود والتحقق --}}
<div class="frame">
  <div class="inner-frame">
    <div class="notice-bar" style="padding:2.5mm;margin-bottom:4mm;font-size:9.5pt;">
      {{ $notice }}
    </div>

    <h2 style="text-align:center;color:#1b365d;margin:0 0 2mm;font-size:14pt;">بيانات شهادة الميلاد التجريبية</h2>
    <p style="text-align:center;margin:0 0 4mm;font-size:9.5pt;color:#486581;">
      رقم الوثيقة الموحد: <span class="ltr" style="font-weight:bold;color:#102a43;">{{ $document_number }}</span>
      @if($certificate_number !== $document_number)
        — مرجع الشهادة: <span class="ltr">{{ $certificate_number }}</span>
      @endif
    </p>

    <table class="data-table">
      <tr><th>اسم المولود</th><td>{{ $child_name }}</td></tr>
      <tr><th>الجنس</th><td>{{ $child_gender }}</td></tr>
      <tr><th>تاريخ الميلاد</th><td class="ltr" style="text-align:right;">{{ $birth_date }}</td></tr>
      <tr><th>مكان الميلاد</th><td>{{ $birth_place }}</td></tr>
      <tr><th>اسم الأب</th><td>{{ $father_name }}</td></tr>
      @if(filled($father_national_id))
        <tr><th>رقم هوية الأب</th><td class="ltr" style="text-align:right;">{{ $father_national_id }}</td></tr>
      @endif
      <tr><th>اسم الأم</th><td>{{ $mother_name }}</td></tr>
      @if(filled($mother_national_id))
        <tr><th>رقم هوية الأم</th><td class="ltr" style="text-align:right;">{{ $mother_national_id }}</td></tr>
      @endif
      <tr><th>رقم واقعة الميلاد / القيد</th><td class="ltr" style="text-align:right;">{{ $birth_record_number }}</td></tr>
      @if(filled($hospital_name))
        <tr><th>المستشفى أو المركز</th><td>{{ $hospital_name }}</td></tr>
      @endif
      @if(filled($birth_record_date))
        <tr><th>تاريخ قيد الواقعة</th><td class="ltr" style="text-align:right;">{{ $birth_record_date }}</td></tr>
      @endif
      <tr><th>جهة الإصدار التجريبية</th><td>{{ $issuing_authority }}</td></tr>
      <tr><th>تاريخ الإصدار</th><td class="ltr" style="text-align:right;">{{ $issued_at }}</td></tr>
    </table>

    <table style="margin-top:8mm;">
      <tr>
        <td style="width:32mm;text-align:center;vertical-align:middle;">
          @if($qr_code)
            <img src="{{ $qr_code }}" style="width:28mm;height:28mm;" alt="QR">
          @endif
        </td>
        <td style="vertical-align:middle;padding-right:4mm;font-size:9.5pt;color:#334e68;">
          امسح رمز الاستجابة السريعة (QR) للتحقق من سريان الوثيقة عبر بوابة التحقق التجريبية في المنصة.<br>
          <span style="color:#991b1b;font-weight:bold;">التحقق خاص بالمنصة التعليمية ولا يثبت صفة قانونية رسمية.</span>
        </td>
      </tr>
    </table>
  </div>
</div>
@endsection
