<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M21 — Saldo stok per item per gudang (Inventory).
 *
 * D13: `qty_on_hand` diupdate saat posting GR.
 * `min_stock` diambil dari `items.min_stock` (tidak disalin).
 * Default gudang 'utama'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('warehouse', 50)->default('utama');
            $table->decimal('qty_on_hand', 15, 3)->default(0);
            $table->decimal('qty_reserved', 15, 3)->default(0);
            $table->timestamps();

            $table->unique(['item_id', 'warehouse']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
