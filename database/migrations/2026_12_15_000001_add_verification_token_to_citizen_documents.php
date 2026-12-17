<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citizen_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('citizen_documents', 'verification_token')) {
                $table->text('verification_token')->nullable()->after('holder_snapshot');
            }
            if (! Schema::hasColumn('citizen_documents', 'verification_token_hash')) {
                $table->string('verification_token_hash', 64)->nullable()->unique()->after('verification_token');
            }
            if (! Schema::hasColumn('citizen_documents', 'verification_revoked_at')) {
                $table->timestamp('verification_revoked_at')->nullable()->after('verification_token_hash');
            }
        });
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::table('citizen_documents', function (Blueprint $table) {
            if (Schema::hasColumn('citizen_documents', 'verification_token_hash')) {
                $table->dropUnique(['verification_token_hash']);
            }
            $columns = array_values(array_filter([
                'verification_token',
                'verification_token_hash',
                'verification_revoked_at',
            ], fn (string $column) => Schema::hasColumn('citizen_documents', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
