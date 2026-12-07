<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M11 — Header Bill of Material (Dokumen Control).
 *
 * D7: `bom_no` unik, dibentuk `BOM/YYMM/####` oleh DocumentNumberService.
 * D8: soft delete (dokumen historis tidak boleh hilang fisik).
 * Portabilitas: tanpa enum(), tanpa kolom json (string + validasi aplikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boms', function (Blueprint $table) {
            $table->id();
            $table->string('bom_no', 30)->unique();
            $table->date('date');
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('fg_item_id')->constrained('items')->restrictOnDelete();
            $table->string('revision', 20)->nullable();
            $table->string('status', 20)->default('draft'); // draft|active|obsolete
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'status']);
            $table->index('fg_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boms');
    }
};
