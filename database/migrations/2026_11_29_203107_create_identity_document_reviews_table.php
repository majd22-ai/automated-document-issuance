<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('identity_document_review_logs');
        Schema::dropIfExists('identity_document_reviews');

        Schema::create('identity_document_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_service_request_id')->constrained('citizen_service_requests')->cascadeOnDelete();
            $table->foreignId('identity_card_form_id')->constrained('identity_card_forms')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('pending_review'); // pending_review, data_reviewed, needs_correction, returned_for_correction, review_completed
            $table->json('deficiencies')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique('citizen_service_request_id', 'uniq_idr_csr_id');
        });

        Schema::create('identity_document_review_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('identity_document_review_id');
            $table->unsignedBigInteger('citizen_service_request_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('previous_status')->nullable();
            $table->string('new_status');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('identity_document_review_id', 'fk_idrl_review_id')
                ->references('id')->on('identity_document_reviews')->cascadeOnDelete();
            $table->foreign('citizen_service_request_id', 'fk_idrl_csr_id')
                ->references('id')->on('citizen_service_requests')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_idrl_user_id')
                ->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('identity_document_review_logs');
        Schema::dropIfExists('identity_document_reviews');
    }
};
