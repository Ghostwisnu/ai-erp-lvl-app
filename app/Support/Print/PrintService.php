<?php

namespace App\Support\Print;

use Barryvdh\DomPDF\PDF;
use Barryvdh\DomPDF\Facade\Pdf as PdfFactory;

/**
 * Pembungkus dompdf untuk semua dokumen cetak (Fase 4).
 *
 * Kenapa ada kelas ini:
 * - dompdf TIDAK mendukung flexbox/grid (dibuktikan lewat probe piksel: kolom
 *   flex/grid bertumpuk vertikal), maka semua view cetak memakai tabel layout.
 * - dompdf tidak punya counter halaman CSS, jadi "Halaman X dari Y" digambar
 *   lewat `page_script` setelah render — otomatis muncul di setiap halaman.
 * - Footer digambar di kanvas (bukan elemen HTML) agar berulang pada dokumen
 *   yang lebih dari satu halaman dan selalu berada di bawah.
 *
 * Pemakaian:
 *   $pdf = PrintService::pdf('print.bom', ['bom' => $bom], PrintService::LANDSCAPE, $footer);
 *   return $pdf->stream($filename);      // tampil di tab baru
 *   return $pdf->download($filename);    // unduh
 */
class PrintService
{
    public const PORTRAIT = 'portrait';

    public const LANDSCAPE = 'landscape';

    /** Tinggi area footer dari tepi bawah kertas (pt). */
    private const FOOTER_OFFSET = 22.0;

    /**
     * Render view Blade menjadi PDF siap stream/download.
     *
     * @param  array<string, mixed>  $data
     */
    public static function pdf(
        string $view,
        array $data,
        string $orientation = self::LANDSCAPE,
        string $footerNote = '',
        string $paper = 'a4',
    ): PDF {
        $data['orientation'] = $orientation;
        $data['paper'] = $paper;

        $pdf = PdfFactory::loadView($view, $data)->setPaper($paper, $orientation);

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        self::drawFooter($dompdf, $orientation, $footerNote);

        return $pdf;
    }

    /**
     * Gambar garis + teks kiri + nomor halaman (rata kanan) pada tiap halaman.
     *
     * Lebar teks diukur lewat FontMetrics agar nomor halaman benar-benar rata
     * kanan pada margin, bukan ditebak dari jumlah karakter.
     */
    private static function drawFooter(\Dompdf\Dompdf $dompdf, string $orientation, string $footerNote): void
    {
        $canvas = $dompdf->getCanvas();

        [$pageWidth, $pageHeight] = $orientation === self::LANDSCAPE
            ? [841.89, 594.96]   // A4 landscape, pt
            : [594.96, 841.89];  // A4 portrait, pt

        $marginX = 25.51; // 9mm
        $left = $marginX;
        $right = $pageWidth - $marginX;
        $baseline = $pageHeight - self::FOOTER_OFFSET;
        $color = [0.2, 0.2, 0.2];

        $canvas->page_script(function ($pageNumber, $pageCount, $pdf, $fontMetrics) use ($left, $right, $baseline, $footerNote, $color) {
            $pdf->line($left, $baseline, $right, $baseline, [0.47, 0.47, 0.47], 0.5);

            if ($footerNote !== '') {
                $pdf->text($left, $baseline + 4, $footerNote, 'sans-serif', 7, $color);
            }

            $label = "Halaman {$pageNumber} dari {$pageCount}";
            $width = $fontMetrics->getTextWidth($label, 'sans-serif', 7);
            $pdf->text($right - $width, $baseline + 4, $label, 'sans-serif', 7, $color);
        });
    }

    /**
     * Nama berkas unduhan yang aman: `SPK-2612-0001-nilai-spk.pdf`.
     */
    public static function filename(string $documentNo, ?string $suffix = null): string
    {
        $base = preg_replace('/[^A-Za-z0-9]+/', '-', $documentNo) ?? $documentNo;
        $base = trim($base, '-');

        return $suffix ? "{$base}-{$suffix}.pdf" : "{$base}.pdf";
    }

    /**
     * Data URI untuk gambar di storage publik (foto PO, logo).
     *
     * dompdf tidak mengambil gambar dari URL aplikasi pada request internal,
     * jadi berkas dibaca langsung dari disk dan ditempel sebagai base64.
     */
    public static function imageDataUri(?string $relativePath): ?string
    {
        if (blank($relativePath)) {
            return null;
        }

        $absolute = storage_path('app/public/'.ltrim($relativePath, '/'));

        if (! is_file($absolute)) {
            return null;
        }

        $mime = @mime_content_type($absolute) ?: 'image/png';

        if (! str_starts_with((string) $mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($absolute));
    }
}
