<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sys_user_lini')) {
            Schema::create('sys_user_lini', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('lini_id');
                $table->boolean('active_st')->default(true);
                $table->boolean('deleted_st')->default(false);
                $table->timestamps();

                $table->unique(['user_id', 'lini_id']);
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('lini_id')->references('lini_id')->on('mst_lini_produksi')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_user_lini');
    }
};
