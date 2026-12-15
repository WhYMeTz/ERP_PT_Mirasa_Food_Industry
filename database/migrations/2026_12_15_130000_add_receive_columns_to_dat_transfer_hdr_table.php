<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_transfer_hdr')) {
            Schema::table('dat_transfer_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_transfer_hdr', 'received_by')) {
                    $table->string('received_by', 100)->nullable()->after('status_st');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'received_at')) {
                    $table->timestamp('received_at')->nullable()->after('received_by');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'receive_notes')) {
                    $table->text('receive_notes')->nullable()->after('received_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_transfer_hdr')) {
            Schema::table('dat_transfer_hdr', function (Blueprint $table) {
                if (Schema::hasColumn('dat_transfer_hdr', 'receive_notes')) {
                    $table->dropColumn('receive_notes');
                }
                if (Schema::hasColumn('dat_transfer_hdr', 'received_at')) {
                    $table->dropColumn('received_at');
                }
                if (Schema::hasColumn('dat_transfer_hdr', 'received_by')) {
                    $table->dropColumn('received_by');
                }
            });
        }
    }
};
