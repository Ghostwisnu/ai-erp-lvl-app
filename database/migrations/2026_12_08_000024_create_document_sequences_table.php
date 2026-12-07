<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M24 — Counter nomor dokumen transaksional (D7).
 *
 * Format `DOC/YYMM/####`: counter per doc_type + period (YYMM), zero-padded 4.
 * Unique (doc_type, period) = benteng terakhir nomor ganda;
 * algoritma lock + retry ada di App\Services\DocumentNumberService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('doc_type', 10); // BOM|SPK|PO|GR
            $table->string('period', 4); // YYMM
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['doc_type', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
