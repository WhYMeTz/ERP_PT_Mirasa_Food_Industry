<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_retur_hdr') && !Schema::hasColumn('dat_retur_hdr', 'replace_status')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                $table->string('replace_status', 20)->nullable()->after('refund_settled_at');
            });
        }

        if (Schema::hasTable('dat_retur_dtl') && !Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')) {
            Schema::table('dat_retur_dtl', function (Blueprint $table) {
                $table->decimal('replace_qty_received', 16, 4)->default(0)->after('retur_qty');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_retur_hdr') && Schema::hasColumn('dat_retur_hdr', 'replace_status')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                $table->dropColumn('replace_status');
            });
        }

        if (Schema::hasTable('dat_retur_dtl') && Schema::hasColumn('dat_retur_dtl', 'replace_qty_received')) {
            Schema::table('dat_retur_dtl', function (Blueprint $table) {
                $table->dropColumn('replace_qty_received');
            });
        }
    }
};
