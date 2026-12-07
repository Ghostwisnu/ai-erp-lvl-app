<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M17 — Baris PO (Dokumen Control).
 *
 * D11: qty default = kebutuhan_msp dari spk_msp_lines (bukan nilai SPK).
 * D10: PO boleh memuat banyak SPK — tidak ada unique per spk.
 * `spk_msp_line_id` + `spk_msp_id` nullable (baris bisa manual tanpa asal SPK).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('description_snapshot');
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('qty', 15, 3);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->foreignId('spk_msp_line_id')->nullable()->constrained('spk_msp_lines')->nullOnDelete();
            $table->foreignId('spk_msp_id')->nullable()->constrained('spk_msps')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['po_id']);
            $table->index(['item_id']);
            $table->index(['spk_msp_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_lines');
    }
};
