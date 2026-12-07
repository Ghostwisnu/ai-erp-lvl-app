<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 — Header dokumen SPK/MSP (Dokumen Control).
 *
 * Nama tabel `spk_msps` TIDAK bentrok dengan `spks` produksi lama (R2).
 * D7: `spk_msp_no` unik `SPK/YYMM/####`. D8: soft delete.
 * `total_size_run` = Σ qty per size, disimpan eksplisit (dihitung saat dibuat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_msps', function (Blueprint $table) {
            $table->id();
            $table->string('spk_msp_no', 30)->unique();
            $table->date('date');
            $table->foreignId('bom_id')->constrained('boms')->restrictOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('fg_item_id')->constrained('items')->restrictOnDelete();
            $table->string('status', 20)->default('draft'); // draft|approved
            $table->decimal('total_size_run', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bom_id']);
            $table->index(['brand_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_msps');
    }
};
