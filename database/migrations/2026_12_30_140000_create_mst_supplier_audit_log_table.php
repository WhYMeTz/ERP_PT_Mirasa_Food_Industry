<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mst_supplier_audit_log')) {
            return;
        }

        Schema::create('mst_supplier_audit_log', function (Blueprint $table) {
            $table->bigIncrements('audit_id');
            $table->unsignedBigInteger('supplier_id')->index();
            $table->string('aksi', 20);
            $table->text('keterangan')->nullable();
            $table->json('perubahan_json')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_nm', 120);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mst_supplier_audit_log');
    }
};
