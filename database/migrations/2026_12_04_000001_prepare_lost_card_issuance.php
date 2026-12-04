<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_deliveries', function (Blueprint $table) {
            $table->string('recipient_name', 200)->nullable();
        });

        DB::table('government_services')->where('code', 'identity-lost')->whereNull('fee')
            ->update(['fee' => '3500.00', 'currency' => 'ريال يمني']);
    }

    public function down(): void
    {
        Schema::table('document_deliveries', fn (Blueprint $table) => $table->dropColumn('recipient_name'));
    }
};
