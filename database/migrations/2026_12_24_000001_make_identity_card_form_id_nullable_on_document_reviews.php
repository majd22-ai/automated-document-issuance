<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('identity_document_reviews') && Schema::hasColumn('identity_document_reviews', 'identity_card_form_id')) {
            Schema::table('identity_document_reviews', function (Blueprint $table) {
                $table->unsignedBigInteger('identity_card_form_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Keep nullable to avoid breaking existing birth-certificate review rows.
    }
};
