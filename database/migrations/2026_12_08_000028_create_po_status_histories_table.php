<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M-extra — Riwayat transisi status PO (D10).
 * Setiap transisi: from_status → to_status oleh user, dengan catatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['po_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_status_histories');
    }
};
