<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M10 — Master item terpadu (FG & material).
 * D14: barcode hanya kolom skema (UI menyusul), tidak dipakai sebagai unique bisnis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code', 30)->unique();
            $table->string('description');
            $table->foreignId('category_id')->constrained('item_categories')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->text('specification')->nullable();
            $table->string('hs_code', 30)->nullable();
            $table->decimal('price', 15, 2)->nullable();
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->string('color', 50)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('net_weight', 10, 3)->default(0);
            $table->decimal('gross_weight', 10, 3)->default(0);
            $table->string('barcode', 64)->nullable();
            $table->decimal('min_stock', 15, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('category_id');
            $table->index('unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
