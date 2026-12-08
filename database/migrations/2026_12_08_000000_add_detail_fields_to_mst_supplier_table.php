<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mst_supplier', function (Blueprint $table) {
            $table->string('cp_nm', 100)->nullable();
            $table->string('npwp_no', 30)->nullable();
            $table->string('bank_nm', 50)->nullable();
            $table->string('rekening_no', 40)->nullable();
            $table->string('kota_nm', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mst_supplier', function (Blueprint $table) {
            $table->dropColumn(['cp_nm', 'npwp_no', 'bank_nm', 'rekening_no', 'kota_nm']);
        });
    }
};
