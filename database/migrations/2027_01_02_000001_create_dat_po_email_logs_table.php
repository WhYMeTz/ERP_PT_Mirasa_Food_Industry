<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_po_email_logs')) {
            Schema::create('dat_po_email_logs', function (Blueprint $table) {
                $table->bigIncrements('log_id');
                $table->unsignedBigInteger('po_id')->index();
                $table->string('recipient_email', 150);
                $table->text('cc_emails')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('SENT');
                $table->text('error_message')->nullable();
                $table->string('sent_by', 100)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->foreign('po_id')
                    ->references('po_id')
                    ->on('dat_po_hdr')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_po_email_logs');
    }
};
