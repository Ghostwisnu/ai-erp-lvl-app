<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M13 — Range sizerun khusus per baris BOM (multi-range, D4).
 *
 * `size_run_id` menunjuk `size_runs` milik brand BOM yang sama
 * (divalidasi di request). Tidak ada tabel `sizes` global (D4: reuse size_runs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bom_line_size_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_line_id')->constrained('bom_lines')->cascadeOnDelete();
            $table->foreignId('size_run_id')->constrained('size_runs')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['bom_line_id', 'size_run_id']);
            $table->index('size_run_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom_line_size_ranges');
    }
};
