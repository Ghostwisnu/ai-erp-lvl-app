<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M18 — Foto per baris PO (multipart, jpg/png max 5 MB).
 * Path disimpan relatif terhadap disk `public` (storage/app/public).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_line_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_line_id')->constrained('po_lines')->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->index(['po_line_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_line_photos');
    }
};
