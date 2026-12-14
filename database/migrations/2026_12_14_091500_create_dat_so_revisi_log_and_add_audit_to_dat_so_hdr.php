<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_so_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_so_hdr', 'is_ada_revisi')) {
                $table->boolean('is_ada_revisi')->default(false)->after('status_cd');
            }
            if (!Schema::hasColumn('dat_so_hdr', 'total_revisi_count')) {
                $table->integer('total_revisi_count')->default(0)->after('is_ada_revisi');
            }
            if (!Schema::hasColumn('dat_so_hdr', 'terakhir_direvisi_at')) {
                $table->timestamp('terakhir_direvisi_at')->nullable()->after('total_revisi_count');
            }
            if (!Schema::hasColumn('dat_so_hdr', 'terakhir_direvisi_by')) {
                $table->string('terakhir_direvisi_by', 100)->nullable()->after('terakhir_direvisi_at');
            }
        });

        if (!Schema::hasTable('dat_so_revisi_log')) {
            Schema::create('dat_so_revisi_log', function (Blueprint $table) {
                $table->id('revisi_id');
                $table->unsignedBigInteger('so_id')->index();
                $table->string('revisi_no', 50)->nullable()->comment('REV-1, REV-2, dst');
                $table->timestamp('revisi_tgl')->useCurrent();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_nama', 150)->nullable();
                $table->string('user_role', 100)->nullable();
                $table->string('kategori_perubahan', 100)->nullable();
                $table->text('alasan_edit')->nullable();
                $table->text('ringkasan_perubahan')->nullable();
                $table->json('data_sebelum_json')->nullable();
                $table->json('data_sesudah_json')->nullable();
                $table->json('perubahan_json')->nullable();

                $table->string('created_by', 100)->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->string('deleted_by', 100)->nullable();
                $table->boolean('deleted_st')->default(false);
                $table->boolean('active_st')->default(true);
                $table->timestamps();

                $table->foreign('so_id')
                    ->references('so_id')
                    ->on('dat_so_hdr')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_so_revisi_log');

        Schema::table('dat_so_hdr', function (Blueprint $table) {
            foreach (['is_ada_revisi', 'total_revisi_count', 'terakhir_direvisi_at', 'terakhir_direvisi_by'] as $col) {
                if (Schema::hasColumn('dat_so_hdr', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
