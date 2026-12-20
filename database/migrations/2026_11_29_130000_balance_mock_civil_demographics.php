<?php

use Database\Seeders\BalanceMockCivilDemographicsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mock_civil_families', 'mother_person_id')) {
            Schema::table('mock_civil_families', function (Blueprint $table) {
                $table->foreignId('mother_person_id')->nullable()->constrained('mock_civil_persons');
            });
        }

        if (app()->environment('local')) {
            app(BalanceMockCivilDemographicsSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Retain updated synthetic relationships and linked records.
    }
};
