<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M12 — Baris material BOM.
 *
 * D2: `qty_spk`/`qty_msp` adalah qty per 1 unit FG (bukan total).
 * D3: `bsj_hfg` kolom angka opsional, tampil apa adanya, TIDAK masuk rumus.
 * `line_type=normal|sizerun_khusus`; range ukuran untuk sizerun khusus
 * disimpan di tabel anak `bom_line_size_ranges` (multi-range, D4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bom_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_id')->constrained('boms')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('qty_spk', 15, 3)->default(0);
            $table->decimal('qty_msp', 15, 3)->default(0);
            $table->decimal('lost_pct', 5, 2)->default(0);
            $table->decimal('bsj_hfg', 15, 3)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('line_type', 20)->default('normal'); // normal|sizerun_khusus
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bom_id', 'line_type']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom_lines');
    }
};
