<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M20 — Baris Goods Receipt (Inventory).
 *
 * D13: qty_received parsial (qty ≤ sisa PO per baris).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gr_id')->constrained('goods_receipts')->cascadeOnDelete();
            $table->foreignId('po_line_id')->constrained('po_lines')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty_received', 15, 3);
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['gr_id']);
            $table->index(['po_line_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_lines');
    }
};
