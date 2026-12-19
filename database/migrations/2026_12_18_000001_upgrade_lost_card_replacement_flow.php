<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_card_cases', function (Blueprint $table) {
            $table->string('national_id', 20)->nullable()->change();
            $table->string('card_number', 100)->nullable()->change();
            $table->text('loss_circumstances')->nullable()->after('loss_place');
            $table->uuid('report_token')->nullable()->unique()->after('submission_token');
            $table->timestamp('citizen_confirmed_at')->nullable()->after('loss_circumstances');
            $table->foreignId('replacement_form_id')->nullable()->unique()->after('application_id')
                ->constrained('identity_card_forms')->nullOnDelete();
            $table->string('otp_hash')->nullable()->after('replacement_form_id');
            $table->timestamp('otp_sent_at')->nullable()->after('otp_hash');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_sent_at');
            $table->unsignedTinyInteger('otp_attempts')->default(0)->after('otp_expires_at');
            $table->string('otp_verified_phone', 30)->nullable()->after('otp_attempts');
            $table->timestamp('otp_verified_at')->nullable()->after('otp_verified_phone');
        });
    }

    public function down(): void
    {
        Schema::table('lost_card_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replacement_form_id');
            $table->dropColumn([
                'loss_circumstances',
                'report_token',
                'citizen_confirmed_at',
                'otp_hash',
                'otp_sent_at',
                'otp_expires_at',
                'otp_attempts',
                'otp_verified_phone',
                'otp_verified_at',
            ]);
            $table->string('national_id', 20)->nullable(false)->change();
            $table->string('card_number', 100)->nullable(false)->change();
        });
    }
};
