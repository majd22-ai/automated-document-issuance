@extends('layouts.public')
@section('title', 'إعدادات مدد ورسوم تجديد رخصة القيادة - لوحة الإدارة')
@section('content')
<section class="section">
    <div class="container">
        <div class="ops-page-head">
            <h1>إعدادات مدد ورسوم تجديد رخصة القيادة (تجريبية)</h1>
            <p class="ops-help">تحديد مدد التجديد المتاحة للمواطن ورسوم كل مدة وقواعد اشتراط الاختبارات الإضافية.</p>
        </div>

        @include('operations.messages')

        <div class="card" style="padding:1.25rem;margin-bottom:1.5rem;overflow-x:auto;">
            <h2 style="font-size:1.05rem;margin:0 0 1rem 0;">المدد والرسوم الحالية</h2>
            <table class="table" style="width:100%;font-size:.88rem;border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:2px solid #e2e8f0;text-align:right;">
                        <th style="padding:.65rem;">المدة (سنوات)</th>
                        <th style="padding:.65rem;">التسمية</th>
                        <th style="padding:.65rem;">الرسوم</th>
                        <th style="padding:.65rem;">العملة</th>
                        <th style="padding:.65rem;">مفعّلة</th>
                        <th style="padding:.65rem;">اختبار نظري</th>
                        <th style="padding:.65rem;">اختبار عملي</th>
                        <th style="padding:.65rem;">حفظ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($settings as $item)
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <form method="POST" action="{{ route('admin.license-renewal-settings.update', $item->id) }}">
                                @csrf
                                @method('PATCH')
                                <td style="padding:.65rem;font-weight:700;">{{ $item->years }}</td>
                                <td style="padding:.65rem;"><input type="text" name="label" class="form-control" value="{{ $item->label }}" required maxlength="80"></td>
                                <td style="padding:.65rem;"><input type="number" name="fee" class="form-control" value="{{ $item->fee }}" step="0.01" min="1" max="500000" required style="width:120px;"></td>
                                <td style="padding:.65rem;"><input type="text" name="currency" class="form-control" value="{{ $item->currency }}" required maxlength="20" style="width:110px;"></td>
                                <td style="padding:.65rem;text-align:center;"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)></td>
                                <td style="padding:.65rem;text-align:center;"><input type="checkbox" name="requires_theory_test" value="1" @checked($item->requires_theory_test)></td>
                                <td style="padding:.65rem;text-align:center;"><input type="checkbox" name="requires_practical_test" value="1" @checked($item->requires_practical_test)></td>
                                <td style="padding:.65rem;"><button type="submit" class="btn btn-primary" style="padding:.35rem .75rem;font-size:.82rem;">تحديث</button></td>
                            </form>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.license-renewal-settings.store') }}" class="card" style="padding:1.25rem;">
            @csrf
            <h2 style="font-size:1.05rem;margin:0 0 1rem 0;">إضافة مدة تجديد جديدة</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.85rem;align-items:end;">
                <div>
                    <label class="form-label">عدد السنوات</label>
                    <input type="number" name="years" class="form-control" min="1" max="20" required placeholder="مثال: 3">
                </div>
                <div>
                    <label class="form-label">التسمية</label>
                    <input type="text" name="label" class="form-control" required maxlength="80" placeholder="3 سنوات (تجريبي)">
                </div>
                <div>
                    <label class="form-label">الرسوم</label>
                    <input type="number" name="fee" class="form-control" step="0.01" min="1" max="500000" required placeholder="6500.00">
                </div>
                <div>
                    <label class="form-label">العملة</label>
                    <input type="text" name="currency" class="form-control" value="ريال يمني" required maxlength="20">
                </div>
                <div>
                    <label style="display:flex;align-items:center;gap:.4rem;font-size:.85rem;">
                        <input type="checkbox" name="is_active" value="1" checked> مفعّلة للمواطنين
                    </label>
                    <label style="display:flex;align-items:center;gap:.4rem;font-size:.85rem;margin-top:.35rem;">
                        <input type="checkbox" name="requires_theory_test" value="1"> اشتراط اختبار نظري
                    </label>
                    <label style="display:flex;align-items:center;gap:.4rem;font-size:.85rem;margin-top:.35rem;">
                        <input type="checkbox" name="requires_practical_test" value="1"> اشتراط اختبار عملي
                    </label>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">إضافة المدة</button>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
