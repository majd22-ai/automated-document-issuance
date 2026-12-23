<?php

use App\Http\Controllers\CitizenLicenseController;
use App\Http\Controllers\PartnerPortalController;
use App\Http\Controllers\TrafficLicenseController;
use Illuminate\Support\Facades\Route;

// =====================================================================
// خدمة إصدار رخصة القيادة الإلكترونية + بوابة «الأنظمة والجهات المرتبطة» (محاكاة)
// =====================================================================

Route::get('/partners', [PartnerPortalController::class, 'hub'])->name('partners.hub');

// ---- مواطن
Route::middleware(['auth', 'role:citizen'])->prefix('citizen/license')->name('citizen.license.')->group(function () {
    Route::get('/', [CitizenLicenseController::class, 'index'])->name('index');
    Route::post('/start', [CitizenLicenseController::class, 'start'])->middleware('throttle:20,1')->name('start');
    Route::get('/{application}', [CitizenLicenseController::class, 'show'])->whereNumber('application')->name('show');
    Route::post('/{application}/extra', [CitizenLicenseController::class, 'extra'])->whereNumber('application')->name('extra');
    Route::post('/{application}/code', [CitizenLicenseController::class, 'redeem'])->whereNumber('application')->name('redeem');
    Route::post('/{application}/submit', [CitizenLicenseController::class, 'submit'])->whereNumber('application')->name('submit');
});

// ---- لوحات الأنظمة المرتبطة (طبية / اختبار نظري / اختبار عملي)
$partnerRoles = ['doctor' => 'doctor', 'medical_manager' => 'medical-manager', 'theory_examiner' => 'theory-examiner', 'practical_examiner' => 'practical-examiner', 'exam_center_manager' => 'exam-center-manager'];
foreach ($partnerRoles as $role => $slug) {
    Route::get("/$slug/dashboard", [PartnerPortalController::class, 'dashboard'])->middleware(['auth', "role:$role"])->name("$role.dashboard");
}

Route::middleware(['auth', 'role:doctor,medical_manager,theory_examiner,practical_examiner,exam_center_manager'])->prefix('partners')->name('partners.')->group(function () {
    Route::post('/codes/{id}/revoke', [PartnerPortalController::class, 'revoke'])->whereNumber('id')->name('codes.revoke');
    Route::prefix('exams/{type}')->whereIn('type', ['medical', 'theory', 'practical'])->name('exams.')->group(function () {
        Route::get('/', [PartnerPortalController::class, 'index'])->name('index');
        Route::get('/create', [PartnerPortalController::class, 'create'])->name('create');
        Route::post('/lookup', [PartnerPortalController::class, 'lookup'])->middleware('throttle:30,1')->name('lookup');
        Route::post('/', [PartnerPortalController::class, 'store'])->name('store');
        Route::get('/{id}', [PartnerPortalController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/approve', [PartnerPortalController::class, 'approve'])->whereNumber('id')->name('approve');
    });
});

// ---- الإدارة العامة للمرور
Route::get('/traffic-officer/dashboard', [TrafficLicenseController::class, 'dashboard'])->middleware(['auth', 'role:traffic_officer'])->name('traffic_officer.dashboard');
Route::get('/license-head/dashboard', [TrafficLicenseController::class, 'dashboard'])->middleware(['auth', 'role:license_head'])->name('license_head.dashboard');

Route::middleware(['auth', 'role:traffic_officer,license_head,admin'])->prefix('traffic/license')->name('traffic.')->group(function () {
    Route::get('/applications/{application}', [TrafficLicenseController::class, 'show'])->whereNumber('application')->name('applications.show');
    Route::get('/applications/{application}/form.pdf', [TrafficLicenseController::class, 'form'])->whereNumber('application')->name('applications.form');
    Route::get('/licenses/{license}/card.pdf', [TrafficLicenseController::class, 'card'])->whereNumber('license')->name('licenses.card');
});
Route::post('/traffic/license/applications/{application}/officer', [TrafficLicenseController::class, 'officer'])->whereNumber('application')->middleware(['auth', 'role:traffic_officer'])->name('traffic.applications.officer');
Route::post('/traffic/license/applications/{application}/head', [TrafficLicenseController::class, 'head'])->whereNumber('application')->middleware(['auth', 'role:license_head'])->name('traffic.applications.head');

// ---- مدير النظام
Route::get('/admin/partners', [PartnerPortalController::class, 'adminOverview'])->middleware(['auth', 'role:admin'])->name('admin.partners');
