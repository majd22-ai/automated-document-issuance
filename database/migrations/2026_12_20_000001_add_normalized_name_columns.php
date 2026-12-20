<?php

use App\Support\ArabicNameNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'mock_civil_persons'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            if (! Schema::hasColumn($tableName, 'normalized_name')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->string('normalized_name')->nullable()->index($tableName.'_normalized_name_idx');
                });
            }
            DB::table($tableName)->select(['id', 'name'])->orderBy('id')->chunkById(200, function ($rows) use ($tableName) {
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update([
                        'normalized_name' => ArabicNameNormalizer::normalize($row->name),
                    ]);
                }
            });
        }
        ArabicNameNormalizer::resetCache();
    }

    public function down(): void
    {
        foreach (['users', 'mock_civil_persons'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'normalized_name')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropIndex($tableName.'_normalized_name_idx');
                    $table->dropColumn('normalized_name');
                });
            }
        }
        ArabicNameNormalizer::resetCache();
    }
};
