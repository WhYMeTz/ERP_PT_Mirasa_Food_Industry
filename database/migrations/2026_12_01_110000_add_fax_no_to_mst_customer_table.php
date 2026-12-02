<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mst_customer', function (Blueprint $table) {
            if (!Schema::hasColumn('mst_customer', 'fax_no')) {
                $table->string('fax_no', 50)->nullable()->after('kontak_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mst_customer', function (Blueprint $table) {
            if (Schema::hasColumn('mst_customer', 'fax_no')) {
                $table->dropColumn('fax_no');
            }
        });
    }
};
