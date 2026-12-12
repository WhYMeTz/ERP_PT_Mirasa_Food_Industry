<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_hutang_audit_log')) {
            return;
        }

        Schema::create('dat_hutang_audit_log', function (Blueprint $table) {
            $table->bigIncrements('audit_id');
            $table->unsignedBigInteger('hutang_id')->index();
            $table->string('aksi', 40);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 120);
            $table->json('changes_json')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_hutang_audit_log');
    }
};
