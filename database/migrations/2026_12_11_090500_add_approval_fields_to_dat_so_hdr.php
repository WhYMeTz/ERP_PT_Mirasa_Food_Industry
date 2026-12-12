<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_so_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_so_hdr', 'approved_by')) {
                $table->string('approved_by', 100)->nullable()->after('status_cd');
            }
            if (!Schema::hasColumn('dat_so_hdr', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('dat_so_hdr', 'approval_notes')) {
                $table->text('approval_notes')->nullable()->after('approved_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dat_so_hdr', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['approved_by', 'approved_at', 'approval_notes'],
                fn ($c) => Schema::hasColumn('dat_so_hdr', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
