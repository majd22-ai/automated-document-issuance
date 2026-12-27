<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('birth_certificate_witnesses')) {
            return;
        }

        Schema::create('birth_certificate_witnesses', function (Blueprint $table) {
            $table->id();
            $table->uuid('birth_certificate_draft_id')->nullable()->index();
            $table->foreign('birth_certificate_draft_id')
                ->references('id')->on('birth_certificate_drafts')
                ->nullOnDelete();
            $table->foreignId('citizen_service_request_id')->nullable()->index()
                ->constrained('citizen_service_requests')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('position')->default(1);
            $table->unsignedBigInteger('person_id');
            $table->string('national_id', 50);
            $table->string('name', 200);
            $table->string('document_type', 50);
            $table->string('document_number', 100);
            $table->string('issued_place', 200)->nullable();
            $table->date('issued_at');
            $table->string('phone', 50)->nullable();
            $table->string('selfie_path', 255);
            $table->string('selfie_mime', 50);
            $table->string('selfie_sha256', 64);
            $table->unsignedInteger('selfie_size');
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->unique(['birth_certificate_draft_id', 'position'], 'bc_witness_draft_pos_unique');
            $table->unique(['citizen_service_request_id', 'position'], 'bc_witness_req_pos_unique');
            $table->unique(['birth_certificate_draft_id', 'person_id'], 'bc_witness_draft_person_unique');
            $table->unique(['citizen_service_request_id', 'person_id'], 'bc_witness_req_person_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('birth_certificate_witnesses');
    }
};
