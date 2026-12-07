<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M07 — Jenis pembelian (lokal, import, ...). Murni klasifikasi PO.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_types');
    }
};
