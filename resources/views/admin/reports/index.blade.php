@extends('layouts.public')
@section('title','التقارير والرقابة')
@section('content')
@if($dashboard)
<x-workspace-dashboard dashboard-role="admin">
<x-workspace-heading title="لوحة الإدارة والرقابة" role-label="مساحة المدير" description="تابع مؤشرات المنصة وأدر الحسابات والخدمات والصلاحيات." />
<x-workspace-quick-links title="إدارة المنصة" :items="[
    ['label' => 'المستخدمون', 'description' => 'إدارة الحسابات والأدوار وحالاتها.', 'route' => 'admin.users.index'],
    ['label' => 'الموظفون', 'description' => 'إدارة حسابات فريق العمل.', 'route' => 'admin.employees.index'],
    ['label' => 'الخدمات والمتطلبات', 'description' => 'تهيئة كتالوج الخدمات وقواعدها.', 'route' => 'admin.services.index'],
    ['label' => 'إدارة الجوازات والمكاتب', 'description' => 'مكاتب الجوازات والموظفون والرسوم والمواعيد.', 'route' => 'admin.passport.manage'],
    ['label' => 'صلاحيات الخدمات', 'description' => 'تفويض مهام الموظفين لكل خدمة.', 'route' => 'admin.review-permissions.index'],
    ['label' => 'التقارير', 'description' => 'عرض المؤشرات التشغيلية وتصديرها.', 'route' => 'admin.reports.index'],
    ['label' => 'سجل التدقيق', 'description' => 'مراجعة أحداث وعمليات المنصة.', 'route' => 'admin.audit-logs.index'],
]" />
<div class="workspace-dashboard-report">
@include('admin.oversight-feedback')
@include('admin.reports._body')
</div></x-workspace-dashboard>
@else
<section class="ops-page-head"><div class="container"><h1>التقارير والإحصائيات</h1><p>مؤشرات من سجلات المنصة الفعلية</p></div></section>
<section class="ops-section"><div class="container">
@include('admin.oversight-feedback')
@include('admin.reports._body')
</div></section>
@endif
@endsection
