<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mst_periode_akuntansi')) {
            Schema::create('mst_periode_akuntansi', function (Blueprint $table) {
                $table->id();
                $table->string('periode', 7)->unique()->comment('Format YYYY-MM');
                $table->boolean('is_locked')->default(false);
                $table->string('locked_by', 100)->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mst_periode_akuntansi');
    }
};
