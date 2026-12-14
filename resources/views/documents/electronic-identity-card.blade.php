@extends('layouts.public')
@section('title', 'البطاقة الشخصية الإلكترونية')
@section('content')
@php
    $holder = $document->holder_snapshot ?? [];
    $prefix = $isEmployee ? 'employee' : 'citizen';
@endphp
<style>
    .ecard-shell {
        max-width: 900px;
        margin: 0 auto;
    }
    .ecard-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1.25rem;
    }
    .ecard-stage {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr));
        gap: 1.25rem;
        align-items: start;
    }
    .ecard-pvc {
        position: relative;
        box-sizing: border-box;
        width: 100%;
        max-width: 440px;
        min-height: 270px;
        margin: 0 auto;
        padding: 1rem 1.1rem;
        border: 1.5px solid #1d5b53;
        border-radius: 12px;
        background: linear-gradient(135deg, #f8fcfb 0%, #eef7f5 55%, #e5f2ef 100%);
        color: #132a2e;
        box-shadow: 0 8px 24px rgba(15, 63, 56, 0.1);
        overflow: hidden;
    }
    .ecard-watermark {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        transform: rotate(-18deg);
        font-size: 0.9rem;
        font-weight: 700;
        color: rgba(15, 63, 56, 0.08);
        text-align: center;
        user-select: none;
    }
    .ecard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1.5px solid #1d5b53;
        padding-bottom: 0.5rem;
        margin-bottom: 0.75rem;
        gap: 0.5rem;
    }
    .ecard-header h2 {
        margin: 0;
        font-size: 1rem;
        color: #0f3f38;
    }
    .ecard-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.2rem 0.5rem;
        border-radius: 999px;
        background: rgba(0, 137, 123, 0.12);
        color: #0f3f38;
        white-space: nowrap;
    }
    .ecard-body {
        display: grid;
        grid-template-columns: 1fr 92px;
        gap: 0.75rem;
        align-items: start;
        position: relative;
        z-index: 1;
    }
    .ecard-photo {
        width: 92px;
        height: 114px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #b8d3ce;
        background: #fff;
    }
    .ecard-dl {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 0.3rem 0.65rem;
        margin: 0;
        font-size: 0.86rem;
    }
    .ecard-dl dt {
        font-weight: 700;
        color: #35585c;
    }
    .ecard-dl dd {
        margin: 0;
        overflow-wrap: anywhere;
        color: #132a2e;
    }
    .ecard-footer {
        margin-top: 0.85rem;
        padding-top: 0.45rem;
        border-top: 1px dashed #9fc2bc;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.75rem;
        color: #35585c;
        position: relative;
        z-index: 1;
    }
    @media (max-width: 480px) {
        .ecard-body {
            grid-template-columns: 1fr;
        }
        .ecard-photo {
            order: -1;
            margin: 0 auto;
        }
    }
    @media print {
        @page {
            margin: 10mm;
        }
        body * {
            visibility: hidden;
        }
        .ecard-print-area,
        .ecard-print-area * {
            visibility: visible;
        }
        .ecard-print-area {
            position: absolute;
            inset-block-start: 0;
            inset-inline-start: 0;
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            gap: 8mm;
            justify-content: center;
        }
        .ecard-pvc {
            width: 85.6mm;
            min-height: 54mm;
            max-width: 85.6mm;
            padding: 3.5mm;
            box-shadow: none;
            break-inside: avoid;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .ecard-body {
            grid-template-columns: 1fr 21mm;
            gap: 2.5mm;
        }
        .ecard-photo {
            width: 21mm;
            height: 26mm;
        }
        .ecard-dl {
            font-size: 7.5pt;
            gap: 0.8mm 2mm;
        }
        .ecard-header h2 {
            font-size: 9.5pt;
        }
        .ecard-footer {
            font-size: 6.8pt;
        }
    }
</style>

<section class="section">
    <div class="container ecard-shell">
        <div class="ops-page-head">
            <h1>البطاقة الشخصية الإلكترونية</h1>
            <p class="ops-help">نسخة إلكترونية معتمدة للعرض فقط صادرة بعد إتمام تجديد البطاقة الشخصية.</p>
        </div>

        <div class="ecard-toolbar">
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                <a class="btn btn-outline" href="{{ route($prefix.'.documents.show', $document->id) }}">العودة إلى تفاصيل الوثيقة</a>
                @if(!$isEmployee)
                    <a class="btn btn-outline" href="{{ route('citizen.digital-documents') }}">محفظة الوثائق الرقمية</a>
                @endif
            </div>
            @if($isEmployee)
                <button type="button" id="print-identity-card" class="btn btn-primary" onclick="window.print()">طباعة البطاقة</button>
            @endif
        </div>

        <div class="ecard-stage ecard-print-area">
            <article class="ecard-pvc" aria-label="الوجه الأمامي للبطاقة الشخصية الإلكترونية">
                <div class="ecard-watermark">بطاقة شخصية إلكترونية — منصة الإصدار الآلي</div>
                <header class="ecard-header">
                    <h2>بطاقة شخصية مجددة</h2>
                    <span class="ecard-badge">{{ $document->validityLabel() }}</span>
                </header>
                <div class="ecard-body">
                    <dl class="ecard-dl">
                        <dt>الاسم</dt><dd>{{ $holder['name'] ?? $document->citizen?->name }}</dd>
                        <dt>رقم البطاقة</dt><dd><bdi>{{ $document->document_number }}</bdi></dd>
                        @if(!empty($holder['national_id']))
                            <dt>الرقم الوطني</dt><dd><bdi>{{ $holder['national_id'] }}</bdi></dd>
                        @endif
                        @if(!empty($holder['birth_date']))
                            <dt>تاريخ الميلاد</dt><dd><bdi>{{ $holder['birth_date'] }}</bdi></dd>
                        @endif
                        @if(!empty($holder['birth_place']))
                            <dt>مكان الميلاد</dt><dd>{{ $holder['birth_place'] }}</dd>
                        @endif
                        <dt>تاريخ الإصدار</dt><dd><bdi>{{ $document->issued_at?->format('Y-m-d') }}</bdi></dd>
                        @if($document->expires_at)
                            <dt>تاريخ الانتهاء</dt><dd><bdi>{{ $document->expires_at->format('Y-m-d') }}</bdi></dd>
                        @endif
                    </dl>
                    @if($identityPhoto)
                        <img class="ecard-photo" src="{{ $identityPhoto }}" alt="الصورة الشخصية لصاحب البطاقة">
                    @endif
                </div>
                <footer class="ecard-footer">
                    <span>نموذج أكاديمي تجريبي · للعرض فقط</span>
                    <span>الطلب: <bdi>{{ $document->application?->reference }}</bdi></span>
                </footer>
            </article>

            <article class="ecard-pvc" aria-label="الوجه الخلفي للبطاقة الشخصية الإلكترونية">
                <div class="ecard-watermark">بطاقة شخصية إلكترونية — منصة الإصدار الآلي</div>
                <header class="ecard-header">
                    <h2>البيانات المعتمدة للبطاقة</h2>
                    <span class="ecard-badge">نسخة إلكترونية</span>
                </header>
                <div class="ecard-body" style="grid-template-columns:1fr;">
                    <dl class="ecard-dl">
                        @if(!empty($holder['father_name']))
                            <dt>اسم الأب</dt><dd>{{ $holder['father_name'] }}</dd>
                        @endif
                        @if(!empty($holder['mother_name']))
                            <dt>اسم الأم</dt><dd>{{ $holder['mother_name'] }}</dd>
                        @endif
                        @if(!empty($holder['gender']))
                            <dt>الجنس</dt><dd>{{ $holder['gender'] }}</dd>
                        @endif
                        @if(!empty($holder['nationality']))
                            <dt>الجنسية</dt><dd>{{ $holder['nationality'] }}</dd>
                        @endif
                        @if($document->previousDocument)
                            <dt>رقم البطاقة السابقة</dt><dd><bdi>{{ $document->previousDocument->document_number }}</bdi></dd>
                        @endif
                        <dt>حالة القيد</dt><dd>{{ $document->validityLabel() }}</dd>
                    </dl>
                </div>
                <footer class="ecard-footer">
                    <span>منصة الإصدار الآلي للوثائق</span>
                    <span>لا يُسمح بالتعديل</span>
                </footer>
            </article>
        </div>
    </div>
</section>
@endsection
