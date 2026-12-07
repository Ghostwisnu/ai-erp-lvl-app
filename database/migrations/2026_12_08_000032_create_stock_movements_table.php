<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M22 — Pergerakan stok (kartu stok, Inventory).
 *
 * D13: setiap GR/penyesuaian menulis satu baris (qty_in/qty_out + balance_after).
 * ref_type: gr|po|adjust. Index [item_id, movement_date] untuk kartu stok cepat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('warehouse', 50)->nullable();
            $table->string('ref_type', 20);
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->decimal('qty_in', 15, 3)->default(0);
            $table->decimal('qty_out', 15, 3)->default(0);
            $table->decimal('balance_after', 15, 3)->default(0);
            $table->date('movement_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['item_id', 'movement_date']);
            $table->index(['ref_type', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
