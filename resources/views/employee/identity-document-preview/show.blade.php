@extends('layouts.public')
@section('title', 'معاينة ومراجعة وثيقة البطاقة الشخصية - ' . $app->reference)

@section('content')
<style>
    .doc-preview-wrapper {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 1.5rem;
        align-items: start;
        margin-block: 1.5rem 3rem;
    }
    @media (max-width: 1024px) {
        .doc-preview-wrapper {
            grid-template-columns: 1fr;
        }
    }
    .preview-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 1.25rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .toolbar-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .btn-tool {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #334155;
        padding: 0.45rem 0.85rem;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        transition: all 0.2s ease;
    }
    .btn-tool:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .btn-tool.active {
        background: #0f766e;
        color: #ffffff;
        border-color: #0f766e;
    }
    .card-stage-container {
        overflow-x: auto;
        padding: 1rem 0.5rem;
        text-align: center;
        background: #f1f5f9;
        border-radius: 12px;
        border: 1px dashed #cbd5e1;
        min-height: 480px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .card-deck {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2rem;
        transition: transform 0.2s ease;
        transform-origin: top center;
    }
    @media (min-width: 1280px) {
        .card-deck.view-both {
            flex-direction: row;
            justify-content: center;
            align-items: stretch;
            flex-wrap: wrap;
        }
    }
    /* PVC Card Dimensions (CR80 ratio ~ 85.6mm x 53.98mm = ~ 1.586) */
    .pvc-card {
        width: 500px;
        max-width: 100%;
        height: 315px;
        background: #ffffff;
        border-radius: 18px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        border: 1px solid #d1d5db;
        box-sizing: border-box;
        text-align: right;
        font-family: inherit;
        user-select: none;
    }
    /* Permanent Watermark */
    .pvc-watermark-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        pointer-events: none;
        z-index: 40;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .pvc-watermark-text {
        color: rgba(220, 38, 38, 0.25);
        font-size: 1.15rem;
        font-weight: 800;
        letter-spacing: 0.5px;
        transform: rotate(-25deg);
        white-space: nowrap;
        border: 2px dashed rgba(220, 38, 38, 0.3);
        padding: 6px 18px;
        border-radius: 8px;
        text-shadow: 0 0 1px rgba(255,255,255,0.8);
    }
    .pvc-watermark-secondary {
        position: absolute;
        bottom: 6px;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 0.65rem;
        font-weight: 700;
        color: rgba(185, 28, 28, 0.7);
        letter-spacing: 0.5px;
        z-index: 41;
        pointer-events: none;
        background: rgba(254, 226, 226, 0.6);
        padding: 2px 4px;
    }
    /* Front Card Styling */
    .pvc-front {
        background: linear-gradient(135deg, #f8fafc 0%, #edf7ed 60%, #e0f2fe 100%);
        padding: 14px 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .pvc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 2px solid #0f766e;
        padding-bottom: 6px;
    }
    .pvc-header-title {
        font-size: 0.82rem;
        font-weight: 800;
        color: #134e4a;
        line-height: 1.25;
    }
    .pvc-header-subtitle {
        font-size: 0.65rem;
        color: #0d9488;
        font-weight: 700;
    }
    .pvc-header-badge {
        background: #0f766e;
        color: #ffffff;
        font-size: 0.65rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 12px;
    }
    .pvc-front-body {
        display: grid;
        grid-template-columns: 110px 1fr;
        gap: 12px;
        margin-top: 8px;
        align-items: start;
    }
    .pvc-photo-box {
        width: 105px;
        height: 135px;
        background: #e2e8f0;
        border: 2px solid #0d9488;
        border-radius: 10px;
        overflow: hidden;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.08);
    }
    .pvc-photo-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .pvc-photo-placeholder {
        text-align: center;
        padding: 6px;
        color: #64748b;
        font-size: 0.65rem;
        font-weight: 600;
    }
    .pvc-chip-icon {
        width: 32px;
        height: 24px;
        background: linear-gradient(135deg, #d97706 0%, #fbbf24 100%);
        border: 1px solid #92400e;
        border-radius: 4px;
        position: absolute;
        top: 6px;
        left: 6px;
        opacity: 0.85;
    }
    .pvc-fields-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 4px;
    }
    .pvc-national-id-bar {
        background: #f0fdf4;
        border: 1px solid #86efac;
        padding: 4px 8px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 4px;
    }
    .pvc-national-id-label {
        font-size: 0.68rem;
        font-weight: 700;
        color: #166534;
    }
    .pvc-national-id-val {
        font-size: 0.95rem;
        font-weight: 900;
        font-family: monospace;
        letter-spacing: 1.5px;
        color: #14532d;
    }
    .pvc-field-row {
        display: flex;
        align-items: baseline;
        gap: 6px;
        font-size: 0.75rem;
        line-height: 1.35;
    }
    .pvc-field-label {
        color: #475569;
        font-weight: 700;
        font-size: 0.68rem;
        min-width: 65px;
    }
    .pvc-field-val {
        color: #0f172a;
        font-weight: 800;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .pvc-field-val.missing {
        color: #dc2626;
        font-style: italic;
        font-size: 0.7rem;
    }
    .pvc-front-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-top: 1px solid #cbd5e1;
        padding-top: 6px;
        margin-top: 4px;
        font-size: 0.66rem;
    }
    .blood-badge {
        background: #fee2e2;
        border: 1px solid #f87171;
        color: #b91c1c;
        font-weight: 900;
        padding: 2px 7px;
        border-radius: 4px;
        font-size: 0.72rem;
    }
    /* Back Card Styling */
    .pvc-back {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .pvc-back-top {
        background: #e6f4ea; /* Light mint green */
        height: 52%;
        padding: 12px 18px;
        position: relative;
        border-bottom: 2px dashed #a7f3d0;
    }
    .pvc-back-bottom {
        background: #ffffff; /* White lower half */
        height: 48%;
        padding: 10px 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .pvc-back-watermark-zone {
        position: absolute;
        top: 8px;
        left: 14px;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        border: 1px solid rgba(13, 148, 136, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.4);
        color: rgba(13, 148, 136, 0.5);
        font-size: 0.55rem;
        font-weight: 700;
        text-align: center;
    }
    .mrz-mock-zone {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 4px 6px;
        font-family: monospace;
        font-size: 0.62rem;
        letter-spacing: 1px;
        color: #64748b;
        line-height: 1.25;
        text-align: left;
        direction: ltr;
    }
    /* Completeness Indicators & Badges */
    .status-badge-complete {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }
    .status-badge-missing {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }
    .status-badge-correction {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fcd34d;
    }
    .info-card-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 0.55rem 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.88rem;
    }
    .info-card-row:last-child {
        border-bottom: none;
    }
    .info-label {
        color: #64748b;
        font-weight: 600;
    }
    .info-value {
        color: #0f172a;
        font-weight: 700;
        text-align: left;
    }
    /* Timeline */
    .log-timeline {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .log-item {
        position: relative;
        padding-inline-start: 1.25rem;
        padding-bottom: 0.75rem;
        border-inline-start: 2px solid #cbd5e1;
    }
    .log-item::before {
        content: '';
        position: absolute;
        top: 4px;
        right: -5px;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0d9488;
    }
    @media print {
        header, footer, .preview-toolbar, .doc-sidebar, .ops-page-head a {
            display: none !important;
        }
        .doc-preview-wrapper {
            display: block !important;
        }
        .card-stage-container {
            background: none !important;
            border: none !important;
            padding: 0 !important;
        }
        .card-deck {
            transform: scale(1) !important;
            gap: 2rem !important;
            page-break-inside: avoid;
        }
        .pvc-card {
            box-shadow: none !important;
            border: 1px solid #999 !important;
            break-inside: avoid;
            margin-bottom: 2rem;
        }
    }
</style>

<div class="container">
    <div class="ops-page-head" style="margin-top:1.5rem">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem">
            <div>
                <a href="{{ route('employee.applications.review', $app->id) }}" class="btn btn-tool" style="margin-bottom:0.5rem">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    العودة لملف مراجعة الطلب
                </a>
                <h1 style="margin:0 0 0.25rem;font-size:1.6rem;color:#0f3f38">
                    مراجعة ومعاينة وثيقة البطاقة الشخصية
                </h1>
                <p class="ops-help" style="margin:0">
                    معاينة إدارية مباشرة لبيانات المواطن ووجهي البطاقة (PVC) المستخرجة من استمارة الطلب الأصلي.
                </p>
            </div>
            <div style="display:flex;gap:0.5rem;align-items:center">
                <a href="{{ route('employee.applications.document-preview.pdf', $app->id) }}" class="btn btn-outline" style="font-weight:700;display:inline-flex;align-items:center;gap:0.4rem">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    تنزيل تقرير معاينة (PDF)
                </a>
                <button type="button" onclick="window.print()" class="btn btn-tool" style="font-weight:700">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    طباعة التقرير
                </button>
            </div>
        </div>
    </div>

    @include('operations.messages')

    <div class="doc-preview-wrapper">
        <!-- Main Left Section: Card Preview & Toolbar -->
        <div class="doc-preview-main">
            <!-- Toolbar -->
            <div class="preview-toolbar">
                <div class="toolbar-group">
                    <span style="font-size:0.85rem;font-weight:700;color:#475569">عرض الوجهين:</span>
                    <button type="button" class="btn-tool active" data-view="both" onclick="switchView('both', this)">الوجهين معاً</button>
                    <button type="button" class="btn-tool" data-view="front" onclick="switchView('front', this)">الوجه الأمامي</button>
                    <button type="button" class="btn-tool" data-view="back" onclick="switchView('back', this)">الوجه الخلفي</button>
                </div>
                <div class="toolbar-group">
                    <span style="font-size:0.85rem;font-weight:700;color:#475569">تكبير/تصغير:</span>
                    <button type="button" class="btn-tool" onclick="adjustZoom(-0.1)" title="تصغير">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                    </button>
                    <span id="zoom-label" style="font-size:0.85rem;font-weight:700;min-width:45px;text-align:center">100%</span>
                    <button type="button" class="btn-tool" onclick="adjustZoom(0.1)" title="تكبير">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </button>
                    <button type="button" class="btn-tool" onclick="resetZoom()" title="إعادة التعيين">100%</button>
                </div>
            </div>

            <!-- Card Interactive Stage -->
            <div class="card-stage-container">
                <div class="card-deck view-both" id="card-deck">

                    <!-- Front Face -->
                    <div class="pvc-card pvc-front" id="card-face-front">
                        <!-- Permanent Watermark -->
                        <div class="pvc-watermark-overlay">
                            <div class="pvc-watermark-text">معاينة إلكترونية غير رسمية - غير صالحة للاستخدام الرسمي</div>
                        </div>
                        <div class="pvc-watermark-secondary">نسخة معاينة وتدقيق إداري فقط — لا تعد وثيقة هوية رسمية</div>

                        <!-- Header -->
                        <div class="pvc-header">
                            <div>
                                <div class="pvc-header-title">الجمهورية اليمنية</div>
                                <div class="pvc-header-subtitle">وزارة الداخلية - مصلحة الأحوال المدنية والسجل المدني</div>
                            </div>
                            <div class="pvc-header-badge">بطاقة شخصية ذكية</div>
                        </div>

                        <!-- Body: Photo + Info -->
                        <div class="pvc-front-body">
                            <!-- Photo Area -->
                            <div class="pvc-photo-box">
                                <div class="pvc-chip-icon" title="شريحة إلكترونية ذكية"></div>
                                @if($cardData['has_photo'])
                                    <img src="{{ $cardData['photo_url'] }}" alt="صورة المواطن الشخصية">
                                @else
                                    <div class="pvc-photo-placeholder">
                                        <svg width="34" height="34" fill="none" stroke="#dc2626" viewBox="0 0 24 24" style="margin-bottom:4px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span style="color:#dc2626;font-weight:700">الصورة غير متوفرة</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Info Grid -->
                            <div class="pvc-fields-grid">
                                <!-- National ID -->
                                <div class="pvc-national-id-bar">
                                    <span class="pvc-national-id-label">الرقم الوطني:</span>
                                    <span class="pvc-national-id-val">
                                        @if($cardData['national_id'])
                                            {{ $cardData['national_id'] }}
                                        @else
                                            <span class="missing">غير مسجل</span>
                                        @endif
                                    </span>
                                </div>
                                @if(!empty($cardData['is_temporary_id']))
                                    <div style="font-size:0.62rem;color:#b45309;font-weight:700;margin-top:-3px;margin-bottom:4px;text-align:center;background:#fffbeb;padding:2px 4px;border-radius:4px;border:1px dashed #f59e0b;">
                                        (رقم الطلب - مؤقت حتى الطباعة النهائية)
                                    </div>
                                @endif

                                <!-- Full Name -->
                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">الاسم الكامل:</span>
                                    <span class="pvc-field-val {{ empty($cardData['full_name_ar']) ? 'missing' : '' }}">
                                        {{ $cardData['full_name_ar'] ?: 'غير مكتمل' }}
                                    </span>
                                </div>

                                <!-- Birth Place -->
                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">مكان الميلاد:</span>
                                    <span class="pvc-field-val {{ empty($cardData['birth_place']) ? 'missing' : '' }}">
                                        {{ $cardData['birth_place'] ?: 'غير مسجل' }}
                                    </span>
                                </div>

                                <!-- Birth Date -->
                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">تاريخ الميلاد:</span>
                                    <span class="pvc-field-val {{ empty($cardData['birth_date_gregorian']) ? 'missing' : '' }}">
                                        {{ $cardData['birth_date_gregorian'] ?: 'غير مسجل' }}
                                        @if($cardData['birth_date_hijri'])
                                            <small style="font-weight:normal;color:#64748b">({{ $cardData['birth_date_hijri'] }})</small>
                                        @endif
                                    </span>
                                </div>

                                <!-- Nationality & Sex -->
                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">الجنسية / النوع:</span>
                                    <span class="pvc-field-val">
                                        {{ $cardData['nationality'] }} / {{ $cardData['gender'] ?: 'غير محدد' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="pvc-front-footer">
                            <div>
                                <span style="color:#64748b;font-weight:700">تاريخ الإصدار:</span>
                                <strong>{{ $cardData['issue_date'] }}</strong>
                            </div>
                            <div>
                                <span style="color:#64748b;font-weight:700">تاريخ الانتهاء:</span>
                                <strong>{{ $cardData['expiry_date'] }}</strong>
                            </div>
                            <div style="display:flex;align-items:center;gap:4px">
                                <span style="color:#64748b;font-weight:700">فصيلة الدم:</span>
                                @if($cardData['blood_group'])
                                    <span class="blood-badge">{{ $cardData['blood_group'] }}</span>
                                    @if(($cardData['blood_verification']['state'] ?? '') === 'matched')
                                        <span title="فصيلة الدم متطابقة مع فحص المركز المخبري" style="color:#16a34a;font-weight:900;font-size:0.8rem">✓</span>
                                    @elseif(($cardData['blood_verification']['state'] ?? '') === 'mismatched')
                                        <span title="تعارض مع فحص المركز المخبري" style="color:#dc2626;font-weight:900;font-size:0.8rem">⚠</span>
                                    @endif
                                @else
                                    <span class="blood-badge" style="background:#f1f5f9;border-color:#cbd5e1;color:#64748b">غير محددة</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Back Face -->
                    <div class="pvc-card pvc-back" id="card-face-back">
                        <!-- Permanent Watermark -->
                        <div class="pvc-watermark-overlay">
                            <div class="pvc-watermark-text">معاينة إلكترونية غير رسمية - غير صالحة للاستخدام الرسمي</div>
                        </div>
                        <div class="pvc-watermark-secondary">نسخة معاينة وتدقيق إداري فقط — لا تعد وثيقة هوية رسمية</div>

                        <!-- Mint Green Upper Half -->
                        <div class="pvc-back-top">
                            <!-- Watermark emblem area top-left -->
                            <div class="pvc-back-watermark-zone" title="منطقة العلامة المائية الإدارية">
                                علامة<br>مائية
                            </div>

                            <div style="margin-inline-end: 60px;">
                                <div style="font-size:0.75rem;font-weight:800;color:#065f46;margin-bottom:6px">
                                    البيانات الإدارية والاجتماعية
                                </div>

                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">اسم الأم:</span>
                                    <span class="pvc-field-val">
                                        {{ $cardData['mother_name'] ?: 'مستخرج من السجل المدني' }}
                                    </span>
                                </div>

                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">المهنة:</span>
                                    <span class="pvc-field-val {{ empty($cardData['occupation']) ? 'missing' : '' }}">
                                        {{ $cardData['occupation'] ?: 'غير مسجلة' }}
                                    </span>
                                </div>

                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">الحالة الاجتماعية:</span>
                                    <span class="pvc-field-val">
                                        {{ $cardData['marital_status'] ?: 'غير محدد' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- White Lower Half -->
                        <div class="pvc-back-bottom">
                            <div>
                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">محل الإقامة:</span>
                                    <span class="pvc-field-val {{ empty($cardData['address']) ? 'missing' : '' }}">
                                        {{ $cardData['address'] ?: 'غير مسجل' }}
                                    </span>
                                </div>
                                <div class="pvc-field-row">
                                    <span class="pvc-field-label">مرجع الطلب:</span>
                                    <span class="pvc-field-val" style="font-family:monospace;letter-spacing:1px">
                                        {{ $app->reference }} (استمارة #{{ $app->identityCardForm->id }})
                                    </span>
                                </div>
                            </div>

                            <!-- Machine-Readable Administrative Zone Preview -->
                            <div class="mrz-mock-zone">
                                IDYEM<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<00000000<br>
                                {{ str_pad(substr($cardData['national_id'] ?? 'PREVIEW00', 0, 15), 15, '<') }}0YEM{{ str_pad(substr($cardData['birth_date_gregorian'] ?? '000000', 2, 6), 6, '<') }}<<<<<<<
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Completeness Alert if missing data -->
            @if(! $validation['is_complete'] || ! empty($validation['deficiencies']))
                <div class="card ops-card" style="margin-top:1.5rem;padding:1.25rem;border-inline-start:4px solid #ef4444;background:#fff5f5">
                    <h3 style="margin:0 0 0.5rem;color:#991b1b;display:flex;align-items:center;gap:0.5rem">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        تنبيهات صحة واكتمال البيانات للمراجعة
                    </h3>
                    <p style="margin:0 0 0.75rem;font-size:0.9rem;color:#7f1d1d">
                        تم رصد نواقص أو حقول تتطلب انتباه الموظف قبل اعتماد اكتمال المراجعة:
                    </p>
                    <ul style="margin:0;padding-inline-start:1.5rem;font-size:0.88rem;color:#991b1b">
                        @foreach($validation['deficiencies'] as $def)
                            <li style="margin-bottom:0.35rem">
                                <strong>{{ $def['label'] }}:</strong> {{ $def['reason'] }}
                                @if($def['severity'] === 'critical')
                                    <span style="font-size:0.75rem;background:#fee2e2;color:#991b1b;padding:1px 6px;border-radius:4px;font-weight:700">حرج - يمنع الاعتماد</span>
                                @else
                                    <span style="font-size:0.75rem;background:#fef3c7;color:#92400e;padding:1px 6px;border-radius:4px;font-weight:700">تنبيه</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Sidebar Right Section: Application Info & Review Controls -->
        <div class="doc-sidebar">
            <!-- Application Information Card -->
            <div class="card ops-card" style="padding:1.25rem;margin-bottom:1.5rem">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.75rem">
                    <h2 style="font-size:1.15rem;margin:0;color:#0f3f38">معلومات الطلب</h2>
                    <span class="badge {{ $validation['completeness_state'] === 'complete' ? 'status-badge-complete' : ($validation['completeness_state'] === 'missing_data' ? 'status-badge-missing' : 'status-badge-correction') }}" style="padding:3px 8px;border-radius:6px;font-size:0.8rem;font-weight:700">
                        {{ $validation['completeness_label'] }}
                    </span>
                </div>

                <div class="info-card-row">
                    <span class="info-label">رقم الطلب:</span>
                    <span class="info-value" style="font-family:monospace">{{ $app->reference }}</span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">نوع الطلب:</span>
                    <span class="info-value">{{ $app->service?->name ?? 'إصدار بطاقة شخصية' }}</span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">اسم المواطن:</span>
                    <span class="info-value">{{ $app->citizen?->name }}</span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">الرقم الوطني:</span>
                    <span class="info-value" style="font-family:monospace">
                        {{ $cardData['national_id'] ?? 'غير مسجل' }}
                        @if(!empty($cardData['is_temporary_id']))
                            <br><small style="color:#b45309;font-weight:700;font-family:inherit">(رقم الطلب - مؤقت حتى الطباعة النهائية)</small>
                        @endif
                    </span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">فحص فصيلة الدم:</span>
                    <span class="info-value">
                        @if(($cardData['blood_verification']['state'] ?? '') === 'matched')
                            <span class="badge status-badge-complete" style="font-size:0.78rem">متطابقة مع فحص المركز ({{ $cardData['blood_group'] }})</span>
                        @elseif(($cardData['blood_verification']['state'] ?? '') === 'mismatched')
                            <span class="badge status-badge-missing" style="font-size:0.78rem">تعارض: الاستمارة ({{ $cardData['blood_group'] }}) والمختبر ({{ $cardData['blood_verification']['lab_blood_group'] }})</span>
                        @else
                            <span class="badge status-badge-correction" style="font-size:0.78rem">بانتظار فحص المركز عند الحضور</span>
                        @endif
                    </span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">تاريخ التقديم:</span>
                    <span class="info-value">{{ $app->submitted_at?->setTimezone(config('operations.timezone', 'Asia/Aden'))->format('Y-m-d H:i') ?? '-' }}</span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">حالة الطلب:</span>
                    <span class="info-value">{{ $app->statusLabel() }}</span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">الموظف المسؤول:</span>
                    <span class="info-value">{{ $app->assignee?->name ?? 'غير محدد' }}</span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">الموعد المحدد:</span>
                    <span class="info-value">
                        @if($appointment && $appointment->slot)
                            {{ $appointment->slot->starts_at?->setTimezone(config('operations.timezone', 'Asia/Aden'))->format('Y-m-d H:i') }}
                            <br><small style="color:#64748b">{{ $appointment->slot->center }}</small>
                        @elseif($appointment)
                            تم تأكيد الحجز
                        @else
                            <span style="color:#dc2626">لم يُحدد</span>
                        @endif
                    </span>
                </div>
                <div class="info-card-row">
                    <span class="info-label">حالة مراجعة الوثيقة:</span>
                    <span class="info-value" style="color:#0f766e;font-weight:800">{{ $review->status_label }}</span>
                </div>
            </div>

            <!-- Review Actions Form -->
            <div class="card ops-card" style="padding:1.25rem;margin-bottom:1.5rem">
                <h2 style="font-size:1.15rem;margin:0 0 1rem;color:#0f3f38">إجراءات مراجعة الوثيقة</h2>
                
                <form method="POST" action="{{ route('employee.applications.document-preview.status', $app->id) }}">
                    @csrf
                    
                    <div style="margin-bottom:1rem">
                        <label for="review-status-select" style="display:block;font-size:0.88rem;font-weight:700;margin-bottom:0.4rem;color:#334155">
                            تحديث حالة المراجعة:
                        </label>
                        <select name="status" id="review-status-select" class="form-control" onchange="toggleCorrectionField(this.value)" required>
                            <option value="pending_review" @selected($review->status === 'pending_review')>بانتظار مراجعة الوثيقة</option>
                            <option value="data_reviewed" @selected($review->status === 'data_reviewed')>تمت مراجعة البيانات</option>
                            <option value="needs_correction" @selected($review->status === 'needs_correction')>توجد بيانات تحتاج إلى تصحيح</option>
                            <option value="returned_for_correction" @selected($review->status === 'returned_for_correction')>أعيد الطلب للتصحيح</option>
                            <option value="review_completed" @selected($review->status === 'review_completed') @disabled(! $validation['is_complete'])>
                                اكتملت المراجعة {{ ! $validation['is_complete'] ? '(معطل: توجد نواقص)' : '' }}
                            </option>
                        </select>
                    </div>

                    <div id="correction-field-wrap" style="margin-bottom:1rem;display:{{ in_array($review->status, ['needs_correction', 'returned_for_correction']) ? 'block' : 'none' }}">
                        <label for="correction_details" style="display:block;font-size:0.88rem;font-weight:700;margin-bottom:0.4rem;color:#b91c1c">
                            تفاصيل البيانات المطلوب تصحيحها:
                        </label>
                        <textarea name="correction_details" id="correction_details" class="form-control" rows="3" placeholder="حدد الحقول والبيانات التي تحتاج تصحيحاً بدقة..."></textarea>
                    </div>

                    <div style="margin-bottom:1rem">
                        <label for="review-notes" style="display:block;font-size:0.88rem;font-weight:700;margin-bottom:0.4rem;color:#334155">
                            ملاحظات الموظف الإدارية:
                        </label>
                        <textarea name="notes" id="review-notes" class="form-control" rows="3" placeholder="أي ملاحظات داخلية حول وثيقة البطاقة...">{{ $review->notes }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;font-weight:700;padding:0.75rem">
                        حفظ قرار المراجعة
                    </button>
                </form>
            </div>

            <!-- Operations Audit Log -->
            <div class="card ops-card" style="padding:1.25rem">
                <h3 style="font-size:1.05rem;margin:0 0 1rem;color:#0f3f38;display:flex;align-items:center;gap:0.4rem">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    سجل عمليات المراجعة
                </h3>

                @if($review->logs->isEmpty())
                    <p style="margin:0;font-size:0.85rem;color:#64748b">لا توجد عمليات مراجعة مسجلة بعد.</p>
                @else
                    <ul class="log-timeline">
                        @foreach($review->logs as $log)
                            <li class="log-item">
                                <div style="font-size:0.82rem;font-weight:700;color:#0f172a">
                                    {{ $log->new_status_label }}
                                </div>
                                <div style="font-size:0.75rem;color:#64748b">
                                    بواسطة: {{ $log->user?->name ?? 'موظف النظام' }}
                                    — {{ $log->created_at?->setTimezone(config('operations.timezone', 'Asia/Aden'))->format('Y-m-d H:i') }}
                                </div>
                                @if($log->notes)
                                    <div style="font-size:0.78rem;color:#334155;background:#f8fafc;padding:4px 8px;border-radius:4px;margin-top:4px">
                                        {{ $log->notes }}
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    let currentZoom = 1.0;
    const cardDeck = document.getElementById('card-deck');
    const zoomLabel = document.getElementById('zoom-label');

    function adjustZoom(delta) {
        currentZoom = Math.min(Math.max(currentZoom + delta, 0.6), 1.5);
        updateZoom();
    }

    function resetZoom() {
        currentZoom = 1.0;
        updateZoom();
    }

    function updateZoom() {
        cardDeck.style.transform = `scale(${currentZoom})`;
        zoomLabel.textContent = `${Math.round(currentZoom * 100)}%`;
    }

    function switchView(mode, btn) {
        document.querySelectorAll('[data-view]').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');

        const front = document.getElementById('card-face-front');
        const back = document.getElementById('card-face-back');

        if (mode === 'front') {
            front.style.display = 'flex';
            back.style.display = 'none';
            cardDeck.classList.remove('view-both');
        } else if (mode === 'back') {
            front.style.display = 'none';
            back.style.display = 'flex';
            cardDeck.classList.remove('view-both');
        } else {
            front.style.display = 'flex';
            back.style.display = 'flex';
            cardDeck.classList.add('view-both');
        }
    }

    function toggleCorrectionField(val) {
        const wrap = document.getElementById('correction-field-wrap');
        if (val === 'needs_correction' || val === 'returned_for_correction') {
            wrap.style.display = 'block';
        } else {
            wrap.style.display = 'none';
        }
    }
</script>
@endsection
