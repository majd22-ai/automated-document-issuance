@extends('layouts.public')
@section('title', 'الاستعلام عن حالة طلب')
@section('content')
<section class="section" dir="rtl">
    <div class="gov-container">
        <div class="card gov-front-form">
            <h1>الاستعلام عن حالة طلب</h1>
            <p class="ops-help">أدخل الرقم المرجعي للطلب لمتابعة حالته ومراحله في أي وقت، أو اختر من قائمة طلباتك الأخيرة بالأسفل.</p>
            <form method="GET" action="{{ route('inquiry.reference') }}">
                <div class="form-group">
                    <label class="form-label" for="inquiry-reference">الرقم المرجعي</label>
                    <input class="form-control" id="inquiry-reference" type="search" name="reference"
                           value="{{ old('reference', $filters['reference'] ?? '') }}" maxlength="100" dir="ltr" placeholder="REQ-..." required>
                    @error('reference')<p role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="inquiry-service">الخدمة (اختياري)</label>
                    <select class="form-control" id="inquiry-service" name="service">
                        <option value="">جميع الخدمات</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" @selected((string) old('service', $filters['service'] ?? '') === (string) $service->id)>{{ $service->name }}</option>
                        @endforeach
                    </select>
                    @error('service')<p role="alert">{{ $message }}</p>@enderror
                </div>
                @if($searching)<p role="status">لم يُعثر على طلب في حسابك بهذه الخدمة والرقم المرجعي. راجع المدخلات وحاول مرة أخرى.</p>@endif
                <button class="btn btn-primary" type="submit">استعلام</button>
                <a class="btn btn-outline" href="{{ route('citizen.applications.index') }}">جميع طلباتي</a>
            </form>
        </div>

        @if(isset($recentRequests) && $recentRequests->isNotEmpty())
            <div class="card" style="padding:1.5rem;margin-top:1.5rem;overflow-x:auto;">
                <h2>طلباتي المقدمة مؤخراً</h2>
                <table class="table" style="width:100%;text-align:start;">
                    <thead><tr><th>الرقم المرجعي</th><th>الخدمة</th><th>الحالة التفصيلية</th><th>آخر تحديث</th><th>متابعة</th></tr></thead>
                    <tbody>
                        @foreach($recentRequests as $req)
                            @php($detail = $req->detailedStatus())
                            <tr>
                                <td dir="ltr">{{ $req->reference }}</td>
                                <td>{{ $req->service_name ?? $req->service_code }}</td>
                                <td><span class="req-badge req-badge--{{ $detail['tone'] }}">{{ $detail['label'] }}</span></td>
                                <td>{{ $req->updated_at?->format('Y-m-d H:i') }}</td>
                                <td><a class="btn btn-outline" href="{{ route('citizen.applications.show', $req->id) }}">عرض التفاصيل</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
