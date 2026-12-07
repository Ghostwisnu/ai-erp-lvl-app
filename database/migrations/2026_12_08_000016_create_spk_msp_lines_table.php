<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M16 — Snapshot baris BOM saat SPK/MSP dibuat (FREEZE #1).
 *
 * Semua nilai qty/lost/range DISALIN dari `bom_lines` pada saat SPK dibuat;
 * BOM yang diedit setelahnya TIDAK mengubah baris di sini (D2 + snapshot).
 * `size_range_snapshot` = text berisi JSON (portabel MySQL & SQLite).
 * total_spk/total_msp (basis) dan kebutuhan_spk/kebutuhan_msp (dengan lost)
 * ditulis eksplisit ke kolom DB — bukan hanya dihitung di view.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_msp_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_msp_id')->constrained('spk_msps')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('line_type', 20)->default('normal'); // normal|sizerun_khusus
            $table->decimal('qty_spk_bom', 15, 3)->default(0);
            $table->decimal('qty_msp_bom', 15, 3)->default(0);
            $table->decimal('lost_pct', 5, 2)->default(0);
            $table->decimal('bsj_hfg', 15, 3)->nullable();
            $table->text('note')->nullable();
            $table->text('size_range_snapshot')->nullable();
            $table->decimal('total_spk', 15, 3)->default(0);
            $table->decimal('total_msp', 15, 3)->default(0);
            $table->decimal('kebutuhan_spk', 15, 3)->default(0);
            $table->decimal('kebutuhan_msp', 15, 3)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['spk_msp_id', 'line_type']);
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_msp_lines');
    }
};
