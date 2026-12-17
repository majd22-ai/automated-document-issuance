<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_copies', function (Blueprint $table) {
            if (! Schema::hasColumn('document_copies', 'format')) {
                $table->string('format', 10)->default('html')->after('template');
            }
            if (! Schema::hasColumn('document_copies', 'version')) {
                $table->unsignedInteger('version')->default(1)->after('format');
            }
            if (! Schema::hasIndex('document_copies', 'document_copy_format_history')) {
                $table->index(['citizen_document_id', 'format', 'id'], 'document_copy_format_history');
            }
        });
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::table('document_copies', function (Blueprint $table) {
            if (Schema::hasIndex('document_copies', 'document_copy_format_history')) {
                $table->dropIndex('document_copy_format_history');
            }
            $columns = array_values(array_filter(['format', 'version'], fn (string $column) => Schema::hasColumn('document_copies', $column)));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
