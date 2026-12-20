<?php

use App\Http\Controllers\CivilRegistrySimulationController;
use App\Http\Controllers\DemoCivilRegistryController;
use Illuminate\Support\Facades\Route;

Route::post('/integrations/civil-registry-demo', [CivilRegistrySimulationController::class, 'preview'])
    ->middleware(['auth', 'role:admin,employee', 'throttle:30,1'])
    ->name('integrations.civil-registry-demo.run');
Route::get('/integrations/civil-registry-demo', [CivilRegistrySimulationController::class, 'preview'])
    ->middleware(['auth', 'role:admin,employee'])
    ->name('integrations.civil-registry-demo');
Route::get('/integrations/civil-registry-demo/{person}/portrait', [CivilRegistrySimulationController::class, 'portrait'])
    ->middleware(['auth', 'role:admin,employee', 'throttle:60,1'])->whereNumber('person')
    ->name('integrations.civil-registry-demo.portrait');
Route::get('/integrations/civil-registry-demo/{person}/export', [CivilRegistrySimulationController::class, 'export'])
    ->middleware(['auth', 'role:admin,employee', 'throttle:30,1'])->whereNumber('person')
    ->name('integrations.civil-registry-demo.export');

Route::middleware(['demo.registry.audit', 'role:employee'])
    ->prefix('employee/demo-civil-registry')->name('employee.demo-civil-registry.')
    ->group(function () {
        Route::get('/search', [DemoCivilRegistryController::class, 'search'])->middleware('throttle:30,1')->name('search');
        Route::get('/people/{person}', [DemoCivilRegistryController::class, 'show'])->name('people.show');
        Route::get('/people/{person}/sections/{section}', [DemoCivilRegistryController::class, 'section'])->name('people.section');
        Route::get('/people/{person}/photo', [DemoCivilRegistryController::class, 'photo'])->name('people.photo');
        Route::get('/documents/{document}', [DemoCivilRegistryController::class, 'document'])->name('documents.show');
    });

Route::middleware(['demo.registry.audit', 'role:admin'])
    ->prefix('admin/demo-civil-registry')->name('admin.demo-civil-registry.')
    ->group(function () {
        Route::get('/', [DemoCivilRegistryController::class, 'adminIndex'])->name('index');
        Route::get('/search', [DemoCivilRegistryController::class, 'search'])->middleware('throttle:30,1')->name('search');
        Route::get('/people/{person}', [DemoCivilRegistryController::class, 'show'])->name('people.show');
        Route::get('/people/{person}/sections/{section}', [DemoCivilRegistryController::class, 'section'])->name('people.section');
        Route::get('/people/{person}/photo', [DemoCivilRegistryController::class, 'photo'])->name('people.photo');
        Route::get('/documents/{document}', [DemoCivilRegistryController::class, 'document'])->name('documents.show');
        Route::post('/people', [DemoCivilRegistryController::class, 'storePerson'])->name('people.store');
        Route::patch('/people/{person}', [DemoCivilRegistryController::class, 'updatePerson'])->name('people.update');
        Route::delete('/people/{person}', [DemoCivilRegistryController::class, 'archivePerson'])->name('people.archive');
        Route::post('/people/{person}/photo', [DemoCivilRegistryController::class, 'storePhoto'])->name('people.photo.store');
        Route::post('/families', [DemoCivilRegistryController::class, 'storeFamily'])->name('families.store');
        Route::patch('/families/{family}', [DemoCivilRegistryController::class, 'updateFamily'])->name('families.update');
        Route::delete('/families/{family}', [DemoCivilRegistryController::class, 'archiveFamily'])->name('families.archive');
        Route::post('/families/{family}/members', [DemoCivilRegistryController::class, 'storeFamilyMember'])->name('families.members.store');
        Route::post('/records', [DemoCivilRegistryController::class, 'storeRecord'])->name('records.store');
        Route::patch('/records/{record}', [DemoCivilRegistryController::class, 'updateRecord'])->name('records.update');
        Route::delete('/records/{record}', [DemoCivilRegistryController::class, 'archiveRecord'])->name('records.archive');
        Route::post('/documents', [DemoCivilRegistryController::class, 'storeDocument'])->name('documents.store');
        Route::put('/documents/{document}', [DemoCivilRegistryController::class, 'replaceDocument'])->name('documents.replace');
        Route::delete('/documents/{document}', [DemoCivilRegistryController::class, 'archiveDocument'])->name('documents.archive');
        Route::get('/audits', [DemoCivilRegistryController::class, 'audits'])->name('audits.index');
    });
