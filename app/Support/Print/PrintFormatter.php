<?php

namespace App\Support\Print;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Pemformatan angka, tanggal, dan terbilang untuk dokumen cetak (Fase 4).
 *
 * Semua angka disimpan sebagai angka di database; pemformatan hanya dilakukan
 * saat render (SPESIFIKASI-CETAK.md bagian 7).
 */
class PrintFormatter
{
    private const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const SATUAN = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
        'sepuluh', 'sebelas',
    ];

    /** Qty: maksimal 3 desimal, tanpa nol di belakang koma; ribuan pakai titik. */
    public static function qty(mixed $value): string
    {
        $number = (float) $value;

        if (abs($number - round($number)) < 0.0005) {
            return number_format((float) round($number), 0, ',', '.');
        }

        $formatted = number_format($number, 3, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    /** Nilai uang: tepat 2 desimal, pemisah ribuan titik, desimal koma. */
    public static function money(mixed $value): string
    {
        return number_format((float) $value, 2, ',', '.');
    }

    /** Persentase tanpa simbol (simbol ada di header kolom). */
    public static function percent(mixed $value): string
    {
        return self::qty($value);
    }

    /** Tanggal panjang Bahasa Indonesia: `7 Desember 2026`. */
    public static function dateLong(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '—';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $carbon->day.' '.self::BULAN[$carbon->month].' '.$carbon->year;
    }

    /** Tanggal pendek untuk sel tabel: `07/12/2026`. */
    public static function dateShort(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '—';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $carbon->format('d/m/Y');
    }

    /** Tanggal + jam (riwayat/kartu stok). */
    public static function dateTime(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '—';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $carbon->format('d/m/Y H:i');
    }

    /** Terbilang Bahasa Indonesia untuk nilai uang (rupiah + sen). */
    public static function terbilang(mixed $value): string
    {
        $amount = (float) $value;
        $whole = (int) floor(abs($amount));
        $cents = (int) round((abs($amount) - $whole) * 100);

        if ($amount < 0) {
            $words = 'minus '.self::spell($whole);
        } else {
            $words = self::spell($whole);
        }

        $words = trim($words) === '' ? 'nol' : trim($words);
        $result = $words.' rupiah';

        if ($cents > 0) {
            $result .= ' '.self::spell($cents).' sen';
        }

        return $result;
    }

    /** Label status dokumen ke huruf kapital (dokumen cetak tidak bergantung warna). */
    public static function status(?string $status): string
    {
        return strtoupper(str_replace('_', ' ', (string) $status));
    }

    /** Ejaan status dalam Bahasa Indonesia untuk catatan kaki. */
    public static function statusId(?string $status): string
    {
        return match ($status) {
            'draft' => 'Draf',
            'submitted' => 'Diajukan',
            'approved' => 'Disetujui',
            'partially_received' => 'Diterima sebagian',
            'received' => 'Diterima penuh',
            'closed' => 'Selesai',
            'rejected' => 'Ditolak',
            'active' => 'Aktif',
            default => (string) $status,
        };
    }

    /** Terbilang angka dasar (0 … triliunan). */
    private static function spell(int $number): string
    {
        if ($number < 12) {
            return self::SATUAN[$number];
        }

        if ($number < 20) {
            return self::spell($number - 10).' belas';
        }

        if ($number < 100) {
            return self::spell(intdiv($number, 10)).' puluh '.self::spell($number % 10);
        }

        if ($number < 200) {
            return 'seratus '.self::spell($number - 100);
        }

        if ($number < 1000) {
            return self::spell(intdiv($number, 100)).' ratus '.self::spell($number % 100);
        }

        if ($number < 2000) {
            return 'seribu '.self::spell($number - 1000);
        }

        if ($number < 1_000_000) {
            return self::spell(intdiv($number, 1000)).' ribu '.self::spell($number % 1000);
        }

        if ($number < 1_000_000_000) {
            return self::spell(intdiv($number, 1_000_000)).' juta '.self::spell($number % 1_000_000);
        }

        if ($number < 1_000_000_000_000) {
            return self::spell(intdiv($number, 1_000_000_000)).' miliar '.self::spell($number % 1_000_000_000);
        }

        return self::spell(intdiv($number, 1_000_000_000_000)).' triliun '.self::spell($number % 1_000_000_000_000);
    }
}