<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_retur_hdr')) {
            return;
        }

        Schema::table('dat_retur_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_status')) {
                $table->string('refund_status', 20)->nullable()->after('status_cd');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_tgl')) {
                $table->date('refund_tgl')->nullable()->after('refund_status');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_nominal')) {
                $table->decimal('refund_nominal', 16, 4)->default(0)->after('refund_tgl');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_kas_bank_id')) {
                $table->unsignedBigInteger('refund_kas_bank_id')->nullable()->after('refund_nominal');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_ref_no')) {
                $table->string('refund_ref_no', 100)->nullable()->after('refund_kas_bank_id');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_jurnal_id')) {
                $table->unsignedBigInteger('refund_jurnal_id')->nullable()->after('refund_ref_no');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_settled_by')) {
                $table->string('refund_settled_by', 100)->nullable()->after('refund_jurnal_id');
            }
            if (!Schema::hasColumn('dat_retur_hdr', 'refund_settled_at')) {
                $table->timestamp('refund_settled_at')->nullable()->after('refund_settled_by');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('dat_retur_hdr')) {
            return;
        }

        $columns = [
            'refund_settled_at',
            'refund_settled_by',
            'refund_jurnal_id',
            'refund_ref_no',
            'refund_kas_bank_id',
            'refund_nominal',
            'refund_tgl',
            'refund_status',
        ];

        $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('dat_retur_hdr', $col)));
        if (!empty($existing)) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
