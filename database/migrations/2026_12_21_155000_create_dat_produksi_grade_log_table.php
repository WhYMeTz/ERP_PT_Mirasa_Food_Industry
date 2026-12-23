<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_produksi_grade_log')) {
            return;
        }

        Schema::create('dat_produksi_grade_log', function (Blueprint $table) {
            $table->bigIncrements('log_id');
            $table->unsignedBigInteger('produksi_id')->index();
            $table->unsignedBigInteger('output_id')->index();
            $table->unsignedBigInteger('barang_id')->nullable()->index();
            $table->string('batch_no', 100)->nullable();
            $table->string('grade_lama', 20);
            $table->string('grade_baru', 20);
            $table->decimal('qty_moved', 15, 4)->default(0);
            $table->boolean('stock_moved')->default(false);
            $table->text('alasan');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_produksi_grade_log');
    }
};
