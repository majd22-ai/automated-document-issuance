@extends('layouts.public')
@section('title', 'تأكيد تسجيل الخروج')
@section('content')
<section class="section">
    <div class="gov-container">
        <div class="card gov-front-form">
            <h1>تأكيد تسجيل الخروج</h1>
            <p>انتهت صلاحية نموذج الخروج. اضغط على الزر لإكمال تسجيل الخروج.</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-primary">تسجيل الخروج</button>
                <a class="btn btn-outline" href="{{ route('home') }}">إلغاء</a>
            </form>
        </div>
    </div>
</section>
@endsection
