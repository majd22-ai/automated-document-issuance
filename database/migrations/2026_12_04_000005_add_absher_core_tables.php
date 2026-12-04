<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'nationality')) {
                    $table->string('nationality', 100)->nullable()->after('phone');
                }
                if (! Schema::hasColumn('users', 'national_address')) {
                    $table->string('national_address', 255)->nullable()->after('nationality');
                }
                if (! Schema::hasColumn('users', 'residency_number')) {
                    $table->string('residency_number', 50)->nullable()->after('national_id');
                }
            });
        }

        if (! Schema::hasTable('citizen_dependents')) {
            Schema::create('citizen_dependents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('full_name', 150);
                $table->string('relation', 60);
                $table->string('identity_number', 50);
                $table->date('birth_date');
                $table->string('nationality', 80)->default('يمني');
                $table->string('document_type', 100)->default('هوية تابع / شهادة ميلاد');
                $table->date('document_expiry')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('citizen_vehicles')) {
            Schema::create('citizen_vehicles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('plate_number', 40);
                $table->string('vehicle_type', 60);
                $table->string('make_model', 120);
                $table->unsignedSmallInteger('year')->nullable();
                $table->string('color', 40)->nullable();
                $table->string('chassis_number', 80)->nullable();
                $table->date('registration_expiry')->nullable();
                $table->string('status', 30)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('traffic_violations')) {
            Schema::create('traffic_violations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('citizen_vehicle_id')->nullable()->constrained('citizen_vehicles')->nullOnDelete();
                $table->string('violation_number', 50)->unique();
                $table->string('description', 255);
                $table->decimal('amount', 10, 2);
                $table->string('currency', 30)->default('ريال يمني');
                $table->date('violation_date');
                $table->string('location', 150)->nullable();
                $table->string('status', 30)->default('unpaid');
                $table->timestamp('paid_at')->nullable();
                $table->string('receipt_reference', 80)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_violations');
        Schema::dropIfExists('citizen_vehicles');
        Schema::dropIfExists('citizen_dependents');
    }
};
