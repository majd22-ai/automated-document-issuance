<?php

use Database\Seeders\MockCivilFamilyRelationshipsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mock_civil_persons', 'origin_family_id')) {
            Schema::table('mock_civil_persons', function (Blueprint $table) {
                $table->foreignId('origin_family_id')->nullable()->constrained('mock_civil_families');
            });
        }

        if (app()->environment('local')) {
            app(MockCivilFamilyRelationshipsSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Preserve civil relationships already used by local test requests.
    }
};
