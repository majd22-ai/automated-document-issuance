<?php

use Database\Seeders\MockCivilDemoServiceSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mock_civil_persons', 'demo_service_code')) {
            Schema::table('mock_civil_persons', function (Blueprint $table) {
                $table->string('demo_service_code', 40)->nullable()->index();
            });
        }

        if (app()->environment('local')) {
            app(MockCivilDemoServiceSeeder::class)->run();
        }
    }

    public function down(): void
    {
        Schema::table('mock_civil_persons', fn (Blueprint $table) => $table->dropColumn('demo_service_code'));
    }
};
