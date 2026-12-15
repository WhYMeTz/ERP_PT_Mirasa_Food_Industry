<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_adjustment_hdr')) {
            Schema::table('dat_adjustment_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_adjustment_hdr', 'approved_by')) {
                    $table->string('approved_by', 100)->nullable()->after('status_cd');
                }
                if (!Schema::hasColumn('dat_adjustment_hdr', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_adjustment_hdr')) {
            Schema::table('dat_adjustment_hdr', function (Blueprint $table) {
                if (Schema::hasColumn('dat_adjustment_hdr', 'approved_at')) {
                    $table->dropColumn('approved_at');
                }
                if (Schema::hasColumn('dat_adjustment_hdr', 'approved_by')) {
                    $table->dropColumn('approved_by');
                }
            });
        }
    }
};
