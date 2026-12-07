<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M15 — Size run SPK/MSP: qty per size (dipakai untuk rumus D2).
 * `size_run_id` menunjuk `size_runs` milik brand BOM yang sama (D4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_msp_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_msp_id')->constrained('spk_msps')->cascadeOnDelete();
            $table->foreignId('size_run_id')->constrained('size_runs')->restrictOnDelete();
            $table->decimal('qty', 15, 3)->default(0);
            $table->timestamps();

            $table->unique(['spk_msp_id', 'size_run_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_msp_sizes');
    }
};
