<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D7 — Nomor dokumen transaksional `DOC/YYMM/####`.
 *
 * Transaksional: counter di tabel `document_sequences` di-lock (SELECT ... FOR
 * UPDATE di MySQL; transaksi serialisasi di SQLite), unique index sebagai
 * benteng terakhir, dan retry maksimal 3x bila bentrok unique.
 */
class DocumentNumberService
{
    public const FORMAT = '%s/%s/%04d';

    private const MAX_ATTEMPTS = 3;

    /**
     * Ambil nomor berikutnya untuk tipe dokumen tertentu.
     *
     * @param  string  $docType  BOM|SPK|PO|GR
     */
    public function next(string $docType, ?Carbon $date = null): string
    {
        $date ??= now();
        $period = $date->copy()->format('ym');

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $number = DB::transaction(function () use ($docType, $period): int {
                    /** @var DocumentSequence|null $sequence */
                    $sequence = DocumentSequence::query()
                        ->where('doc_type', $docType)
                        ->where('period', $period)
                        ->lockForUpdate()
                        ->first();

                    if ($sequence === null) {
                        $sequence = DocumentSequence::create([
                            'doc_type' => $docType,
                            'period' => $period,
                            'last_number' => 1,
                        ]);

                        return 1;
                    }

                    $sequence->last_number += 1;
                    $sequence->save();

                    return $sequence->last_number;
                });

                return sprintf(self::FORMAT, $docType, $period, $number);
            } catch (QueryException $exception) {
                // Race ekstrem (unique doc_type+period / unique nomor dokumen): retry.
                if ($attempt === self::MAX_ATTEMPTS || ! $this->isUniqueViolation($exception)) {
                    throw $exception;
                }

                usleep(50_000);
            }
        }

        // Unreachable — loop selalu return atau throw.
        throw new \LogicException('Gagal membuat nomor dokumen.');
    }

    /** Nomor BOM berikutnya, contoh `BOM/2612/0001`. */
    public function nextBom(?Carbon $date = null): string
    {
        return $this->next('BOM', $date);
    }

    /** Nomor SPK/MSP berikutnya, contoh `SPK/2612/0001`. */
    public function nextSpkMsp(?Carbon $date = null): string
    {
        return $this->next('SPK', $date);
    }

    /** Nomor Purchase Order berikutnya, contoh `PO/2612/0001` (D7). */
    public function nextPo(?Carbon $date = null): string
    {
        return $this->next('PO', $date);
    }

    /** Nomor Goods Receipt berikutnya, contoh `GR/2612/0001` (D7). */
    public function nextGr(?Carbon $date = null): string
    {
        return $this->next('GR', $date);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        // MySQL duplicate entry (1062) atau SQLite unique constraint (19/2067).
        return in_array($exception->errorInfo[1] ?? null, [1062, 19, 2067], true);
    }
}
