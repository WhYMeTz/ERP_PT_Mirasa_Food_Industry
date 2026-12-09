<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_packaging_hdr')) {
            return;
        }

        Schema::table('dat_packaging_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_packaging_hdr', 'verif_status')) {
                $table->string('verif_status', 20)->default('PENDING')->index();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'qty_terima_gudang')) {
                $table->decimal('qty_terima_gudang', 14, 4)->nullable();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'selisih_karton')) {
                $table->decimal('selisih_karton', 14, 4)->default(0);
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'verif_by')) {
                $table->string('verif_by', 100)->nullable();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'verif_at')) {
                $table->timestamp('verif_at')->nullable();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'verif_catatan')) {
                $table->text('verif_catatan')->nullable();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'atasan_reviewed_st')) {
                $table->boolean('atasan_reviewed_st')->default(false);
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'atasan_reviewed_by')) {
                $table->string('atasan_reviewed_by', 100)->nullable();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'atasan_reviewed_at')) {
                $table->timestamp('atasan_reviewed_at')->nullable();
            }
            if (!Schema::hasColumn('dat_packaging_hdr', 'atasan_catatan')) {
                $table->text('atasan_catatan')->nullable();
            }
        });

        // Backfill dokumen historis yang sudah berstatus POSTED agar langsung dianggap terverifikasi
        DB::table('dat_packaging_hdr')
            ->where('status_cd', 'POSTED')
            ->where(function ($q) {
                $q->whereNull('verif_status')->orWhere('verif_status', 'PENDING');
            })
            ->update([
                'verif_status'      => 'VERIFIED',
                'qty_terima_gudang' => DB::raw('hasil_karton_qty'),
                'selisih_karton'    => 0,
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('dat_packaging_hdr')) {
            return;
        }

        Schema::table('dat_packaging_hdr', function (Blueprint $table) {
            $cols = [
                'verif_status',
                'qty_terima_gudang',
                'selisih_karton',
                'verif_by',
                'verif_at',
                'verif_catatan',
                'atasan_reviewed_st',
                'atasan_reviewed_by',
                'atasan_reviewed_at',
                'atasan_catatan',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('dat_packaging_hdr', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
