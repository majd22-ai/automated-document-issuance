<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>تقرير معاينة وتدقيق وثيقة البطاقة الشخصية - {{ $app->reference }}</title>
    <style>
        @page {
            margin: 15mm 15mm 15mm 15mm;
            size: a4 portrait;
        }
        body {
            font-family: xbriyaz, dejavusans, 'Arial', sans-serif;
            direction: rtl;
            text-align: right;
            color: #1e293b;
            font-size: 11pt;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-title {
            font-size: 14pt;
            font-weight: bold;
            color: #134e4a;
        }
        .header-sub {
            font-size: 9pt;
            color: #475569;
        }
        .watermark-banner {
            background-color: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
            padding: 6px;
            margin-bottom: 14px;
            border-radius: 4px;
        }
        .card-table {
            width: 100%;
            margin-bottom: 15px;
        }
        .pvc-box {
            width: 48%;
            height: 190px;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            padding: 8px;
            box-sizing: border-box;
            position: relative;
            background-color: #f8fafc;
            vertical-align: top;
        }
        .pvc-back-box {
            background-color: #e6f4ea;
        }
        .card-title {
            font-size: 10pt;
            font-weight: bold;
            color: #0f766e;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .pvc-watermark-stamp {
            color: rgba(220, 38, 38, 0.4);
            font-size: 10pt;
            font-weight: bold;
            border: 1px dashed #ef4444;
            padding: 2px 8px;
            text-align: center;
            margin: 6px 0;
            border-radius: 4px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 9.5pt;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            text-align: right;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
            width: 25%;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8.5pt;
            font-weight: bold;
            border-radius: 3px;
        }
        .badge-success {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-danger {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .badge-warning {
            background-color: #fef3c7;
            color: #92400e;
        }
        .footer-table {
            width: 100%;
            margin-top: 20px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 10px;
            font-size: 8.5pt;
            color: #64748b;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="text-align: right; vertical-align: middle;">
                <div class="header-title">منصة الإصدار الآلي للوثائق (محاكاة تعليمية)</div>
                <div class="header-sub">قطاع الأحوال المدنية التجريبي — تقرير المعاينة والتدقيق الإداري</div>
            </td>
            <td style="text-align: left; vertical-align: middle;">
                <div style="font-size: 10pt; font-weight: bold;">مرجع الطلب: {{ $app->reference }}</div>
                <div style="font-size: 8.5pt; color: #64748b;">تاريخ التوليد: {{ $generatedAt->format('Y-m-d H:i') }}</div>
                <div style="font-size: 8.5pt; color: #64748b;">الموظف: {{ $reviewer->name }}</div>
            </td>
        </tr>
    </table>

    <!-- Permanent Watermark Notice -->
    <div class="watermark-banner">
        معاينة إلكترونية غير رسمية — غير صالحة للاستخدام الرسمي أو إثبات الهوية
    </div>

    <!-- Administrative Card Visual Preview (Table Layout for PDF) -->
    <table class="card-table">
        <tr>
            <!-- Front Face -->
            <td class="pvc-box">
                <div class="card-title">معاينة الوجه الأمامي (PVC Front)</div>
                <div class="pvc-watermark-stamp">معاينة غير رسمية - للتدقيق فقط</div>
                
                <table style="width: 100%; font-size: 8.5pt;">
                    <tr>
                        <td style="width: 30%; vertical-align: top; text-align: center; border: 1px solid #cbd5e1; height: 80px; background: #e2e8f0;">
                            @if(!empty($cardData['photo_data_uri']))
                                <img src="{{ $cardData['photo_data_uri'] }}" style="width: 70px; height: 84px;" alt="صورة المواطن">
                            @elseif($cardData['has_photo'])
                                [صورة المواطن الشخصية معتمدة]
                            @else
                                [الصورة الشخصية غير متوفرة]
                            @endif
                        </td>
                        <td style="padding-right: 8px; vertical-align: top;">
                            <div><strong>الرقم الوطني:</strong> {{ $cardData['national_id'] }} @if(!empty($cardData['is_temporary_id'])) <span style="font-size:7pt;color:#b45309;">(رقم الطلب - مؤقت حتى الطباعة النهائية)</span> @endif</div>
                            <div><strong>الاسم:</strong> {{ $cardData['full_name_ar'] ?: 'غير مكتمل' }}</div>
                            <div><strong>تاريخ الميلاد:</strong> {{ $cardData['birth_date_gregorian'] ?: '-' }}</div>
                            <div><strong>مكان الميلاد:</strong> {{ $cardData['birth_place'] ?: '-' }}</div>
                            <div><strong>فصيلة الدم:</strong> {{ $cardData['blood_group'] ?: 'غير محددة' }} @if(($cardData['blood_verification']['state'] ?? '') === 'matched') (مطابقة للمختبر) @elseif(($cardData['blood_verification']['state'] ?? '') === 'mismatched') (تعارض مع المختبر) @endif</div>
                        </td>
                    </tr>
                </table>
                <div style="font-size: 7.5pt; color: #64748b; margin-top: 6px; border-top: 1px solid #e2e8f0; padding-top: 3px;">
                    الإصدار: {{ $cardData['issue_date'] }} — الانتهاء: {{ $cardData['expiry_date'] }}
                </div>
            </td>

            <td style="width: 4%;"></td>

            <!-- Back Face -->
            <td class="pvc-box pvc-back-box">
                <div class="card-title">معاينة الوجه الخلفي (PVC Back)</div>
                <div class="pvc-watermark-stamp">معاينة غير رسمية - للتدقيق فقط</div>

                <div style="font-size: 8.5pt; line-height: 1.6;">
                    <div><strong>اسم الأم:</strong> {{ $cardData['mother_name'] ?: 'مستخرج من السجل المدني' }}</div>
                    <div><strong>المهنة:</strong> {{ $cardData['occupation'] ?: 'غير مسجلة' }}</div>
                    <div><strong>الحالة الاجتماعية:</strong> {{ $cardData['marital_status'] ?: 'غير محدد' }}</div>
                    <div><strong>محل الإقامة:</strong> {{ $cardData['address'] ?: 'غير مسجل' }}</div>
                    <div><strong>رقم الاستمارة:</strong> #{{ $app->identityCardForm->id }}</div>
                </div>

                <div style="font-family: monospace; font-size: 7pt; color: #64748b; margin-top: 10px; background: #ffffff; padding: 3px; border: 1px solid #cbd5e1; direction: ltr; text-align: left;">
                    IDYEM<<<<<<<<<<<<<<<<<<<<<<<<<<00000000<br>
                    {{ str_pad(substr($cardData['national_id'] ?? 'PREVIEW00', 0, 15), 15, '<') }}0YEM<<<<<<<<
                </div>
            </td>
        </tr>
    </table>

    <!-- Application & Review Summary Table -->
    <table class="data-table">
        <tr>
            <th>رقم الطلب</th>
            <td>{{ $app->reference }}</td>
            <th>نوع الطلب</th>
            <td>{{ $app->service?->name ?? 'إصدار بطاقة شخصية' }}</td>
        </tr>
        <tr>
            <th>اسم مقدم الطلب</th>
            <td>{{ $app->citizen?->name }}</td>
            <th>الرقم الوطني</th>
            <td>{{ $cardData['national_id'] }} @if(!empty($cardData['is_temporary_id'])) <span style="font-size:7.5pt;color:#b45309;">(رقم الطلب - مؤقت حتى الطباعة النهائية)</span> @endif</td>
        </tr>
        <tr>
            <th>تاريخ تقديم الطلب</th>
            <td>{{ $app->submitted_at?->format('Y-m-d H:i') ?? '-' }}</td>
            <th>حالة الطلب الإدارية</th>
            <td>{{ $app->statusLabel() }}</td>
        </tr>
        <tr>
            <th>موعد الحضور المعتمد</th>
            <td>{{ $appointment && $appointment->slot ? $appointment->slot->starts_at?->format('Y-m-d H:i') . ' (' . $appointment->slot->center . ')' : ($appointment ? 'تم تأكيد الحجز' : 'لم يُحدد') }}</td>
            <th>حالة مراجعة الوثيقة</th>
            <td><strong>{{ $review->status_label }}</strong></td>
        </tr>
        <tr>
            <th>فحص فصيلة الدم المخبري</th>
            <td colspan="3">{{ $cardData['blood_verification']['label'] }}</td>
        </tr>
        <tr>
            <th>اكتمال البيانات</th>
            <td colspan="3">
                @if($validation['is_complete'])
                    <span class="badge badge-success">مكتملة ومستوفية للشروط</span>
                @else
                    <span class="badge badge-danger">توجد بيانات ناقصة أو تتطلب التصحيح</span>
                @endif
            </td>
        </tr>
        @if(!empty($review->notes))
        <tr>
            <th>ملاحظات المراجعة</th>
            <td colspan="3">{{ $review->notes }}</td>
        </tr>
        @endif
    </table>

    <!-- Deficiencies list if any -->
    @if(!empty($validation['deficiencies']))
    <div style="margin-bottom: 12px;">
        <div style="font-size: 10pt; font-weight: bold; color: #991b1b; margin-bottom: 4px;">بيان النواقص والملاحظات المرصودة:</div>
        <ul style="font-size: 9pt; color: #991b1b; margin: 0; padding-right: 20px;">
            @foreach($validation['deficiencies'] as $def)
                <li><strong>{{ $def['label'] }}:</strong> {{ $def['reason'] }} ({{ $def['severity'] === 'critical' ? 'حرج' : 'تنبيه' }})</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Footer & Signatures -->
    <table class="footer-table">
        <tr>
            <td style="width: 50%;">
                <div>توقيع وختم الموظف المراجع:</div>
                <div style="margin-top: 25px;">................................................</div>
                <div>الاسم: {{ $reviewer->name }}</div>
            </td>
            <td style="width: 50%; text-align: left;">
                <div>اعتماد مدير الفرع / المشرف:</div>
                <div style="margin-top: 25px;">................................................</div>
                <div>التاريخ: {{ $generatedAt->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
