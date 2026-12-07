{{--
  CSS bersama untuk semua dokumen cetak (Fase 4).

  Catatan teknis dompdf (dibuktikan via probe piksel sebelum menulis view ini):
  - flexbox & grid TIDAK didukung (kolom bertumpuk vertikal) → semua "kolom"
    memakai <table> layout.
  - `var(--x)` pada `background` tabel gagal → warna latar ditulis heksa literal.
  - `:nth-child(even)` zebra, @page margin, border-radius, position:absolute +
    transform:rotate() → semuanya didukung (terverifikasi lewat hitung piksel).
  - Font: sans-serif dipetakan ke DejaVu Sans (bundled dompdf); aman untuk
    karakter Indonesia (em-dash, middot, dst.).
  - Nomor halaman & footer TIDAK ada di HTML; digambar lewat PrintService
    (canvas page_script) supaya muncul di tiap halaman.
--}}
<style>
  @page {
    size: A4 {{ $orientation === 'landscape' ? 'landscape' : 'portrait' }};
    margin: {{ $orientation === 'landscape' ? '7mm 9mm 16mm 9mm' : '9mm 10mm 16mm 10mm' }};
  }

  * { box-sizing: border-box; }

  html, body {
    margin: 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  body {
    font-family: sans-serif;
    font-size: {{ $orientation === 'landscape' ? '9pt' : '8.6pt' }};
    line-height: 1.35;
    color: #111;
  }

  .sheet { position: relative; z-index: 2; background: #fff; }

  @media print {
    .no-print { display: none !important; }
  }

  /* ===== Kepala dokumen (tabel 2 kolom) ===== */
  table.doc-head { width: 100%; border-collapse: collapse; border-bottom: 1pt solid #111; padding-bottom: 2mm; }
  table.doc-head > td { vertical-align: top; padding-bottom: 2mm; }
  td.head-left { width: {{ $orientation === 'landscape' ? '96mm' : '108mm' }}; }
  table.logo-row { border-collapse: collapse; }
  table.logo-row > td { vertical-align: top; }
  .logo {
    width: {{ $orientation === 'landscape' ? '16mm' : '17mm' }};
    height: {{ $orientation === 'landscape' ? '16mm' : '17mm' }};
    border: 0.6pt dashed #555; border-radius: 1mm;
    text-align: center; vertical-align: middle;
    font-size: 6.2pt; letter-spacing: .4mm; color: #555;
    padding: 2mm 1mm;
  }
  .org-name { font-size: 10pt; font-weight: 700; letter-spacing: .2mm; }
  .org-line { font-size: 7.1pt; color: #555; }
  td.head-right { text-align: {{ $orientation === 'landscape' ? 'left' : 'right' }}; }
  .doc-title { font-size: {{ $orientation === 'landscape' ? '13.5pt' : '13pt' }}; font-weight: 700; letter-spacing: .8mm; }
  .doc-sub { font-size: 7.4pt; color: #555; margin-bottom: 1mm; }
  table.meta { width: {{ $orientation === 'landscape' ? '100%' : 'auto' }}; border-collapse: collapse; font-size: 7.7pt; {{ $orientation === 'landscape' ? '' : 'margin-left: auto;' }} }
  table.meta th, table.meta td { border: 0.4pt solid #4a4a4a; padding: 0.8mm 1.5mm; }
  table.meta th { background: #eef0f2; text-align: left; font-weight: 600; white-space: nowrap; width: {{ $orientation === 'landscape' ? '21mm' : 'auto' }}; }
  table.meta td.strong { font-weight: 700; }

  /* ===== Pita penanda jenis nilai (hanya MSP) ===== */
  table.basis-band { width: 100%; border-collapse: collapse; border: 0.9pt solid #111; background: #e6e6e6; margin-top: 1.8mm; }
  table.basis-band td { padding: 1mm 2.4mm; font-size: 8pt; font-weight: 700; letter-spacing: .4mm; vertical-align: baseline; }
  td.band-note { font-weight: 400; letter-spacing: 0; font-size: 7.1pt; color: #222; text-align: right; }

  /* ===== Blok info (tabel 3 kolom) ===== */
  table.info-grid { width: 100%; border-collapse: collapse; border: 0.4pt solid #4a4a4a; background: #fafbfc; margin-top: 1.8mm; }
  table.info-grid td { padding: 1.4mm 2mm; vertical-align: top; width: 33%; }
  .info-item .lbl { display: block; color: #555; font-size: 6.8pt; text-transform: uppercase; letter-spacing: .2mm; }
  .info-item .val { display: block; font-weight: 600; font-size: 7.6pt; }

  /* ===== Size run ===== */
  table.size-wrap { width: 100%; border-collapse: collapse; margin-top: 1.8mm; }
  table.size-wrap td { vertical-align: middle; padding: 0; }
  td.size-title { font-size: 7.6pt; font-weight: 700; white-space: nowrap; padding-right: 4mm; }
  table.sizes { border-collapse: collapse; font-size: 7.6pt; }
  table.sizes th, table.sizes td { border: 0.4pt solid #4a4a4a; padding: 0.65mm 4mm; text-align: center; }
  table.sizes th { background: #dfe3e7; font-weight: 700; }
  table.sizes td.strong { font-weight: 700; }
  td.size-note { font-size: 7.4pt; color: #555; padding-left: 4mm; }

  /* ===== Tabel utama ===== */
  table.grid { width: 100%; border-collapse: collapse; font-size: 7.6pt; margin-top: 1.8mm; table-layout: fixed; }
  table.grid th, table.grid td { border: 0.4pt solid #4a4a4a; padding: 1mm 1.5mm; vertical-align: top; }
  table.grid thead th { background: #dfe3e7; font-weight: 700; text-align: left; }
  table.grid tbody tr:nth-child(even) td { background: #f3f4f5; }
  table.grid tfoot td { background: #e9ecef; font-weight: 700; }
  table.grid .num { text-align: right; }
  table.grid .ctr { text-align: center; }
  table.grid .code { font-family: monospace; font-size: 7.8pt; }
  table.grid .muted { color: #555; }
  table.grid .lbl-total { text-align: right; }

  /* ===== Dua kolom bawah (rekap + catatan) ===== */
  table.bottom-grid { width: 100%; border-collapse: collapse; margin-top: 1.8mm; }
  table.bottom-grid > td { vertical-align: top; }
  td.bottom-rekap { width: 82mm; }
  td.bottom-notes { padding-left: 5mm; }
  table.rekap { width: 100%; border-collapse: collapse; font-size: 7.1pt; }
  table.rekap th, table.rekap td { border: 0.4pt solid #4a4a4a; padding: 0.5mm 1.6mm; }
  table.rekap th { background: #dfe3e7; font-weight: 700; text-align: center; }
  table.rekap th:first-child, table.rekap td:first-child { text-align: left; }
  table.rekap td.rowlabel { font-weight: 600; background: #e9ecef; }
  .rekap-note { font-size: 6.9pt; color: #555; padding-top: 0.6mm; }

  .notes { font-size: 7pt; color: #222; }
  .notes ol { margin: 0; padding-left: 4.2mm; }
  .notes li { margin-bottom: 0.2mm; }

  /* ===== Tanda tangan (tabel 3 kolom) ===== */
  table.sign { width: 100%; border-collapse: collapse; margin-top: 2.5mm; }
  table.sign > td { width: 33%; vertical-align: top; }
  table.sign td.sign-col { border: 0.4pt solid #4a4a4a; padding: 1.2mm 2mm 1.4mm; }
  .sign-title { font-size: 7.6pt; font-weight: 700; text-align: center; text-transform: uppercase; letter-spacing: .3mm; }
  .sign-space { height: {{ $orientation === 'landscape' ? '11mm' : '13mm' }}; }
  .sign-line { border-bottom: 0.5pt solid #111; margin: 0 3mm; }
  .sign-name { font-size: 7.2pt; text-align: center; margin-top: 0.7mm; }
  .sign-role { font-size: 6.8pt; color: #555; text-align: center; }

  /* ===== Watermark (MSP) ===== */
  .wm {
    position: absolute; top: 60mm; left: 20mm;
    font-size: 46pt; font-weight: 700; color: #d9d9d9;
    transform: rotate(-24deg); z-index: 0;
    white-space: nowrap; letter-spacing: 3mm;
  }

  /* ===== Master list ===== */
  table.master-list { width: 100%; border-collapse: collapse; font-size: 7.8pt; margin-top: 1.8mm; table-layout: fixed; }
  table.master-list th, table.master-list td { border: 0.4pt solid #4a4a4a; padding: 0.9mm 1.5mm; vertical-align: top; }
  table.master-list thead th { background: #dfe3e7; font-weight: 700; text-align: left; }
  table.master-list tbody tr:nth-child(even) td { background: #f3f4f5; }
  .bool-yes { color: #111; font-weight: 700; }
  .bool-no { color: #555; }

  /* ===== Master detail / kartu stok (label-nilai) ===== */
  table.kv { width: 100%; border-collapse: collapse; font-size: 8pt; margin-top: 1.8mm; }
  table.kv th, table.kv td { border: 0.4pt solid #4a4a4a; padding: 1mm 2mm; }
  table.kv th { background: #eef0f2; text-align: left; font-weight: 600; width: 40mm; }

  /* ===== Ringkasan PO ===== */
  table.ringkasan { border-collapse: collapse; font-size: 7.4pt; }
  table.ringkasan th, table.ringkasan td { border: 0.4pt solid #4a4a4a; padding: 0.7mm 1.4mm; }
  table.ringkasan th { background: #eef0f2; text-align: left; font-weight: 600; }
  table.ringkasan td.num { text-align: right; }
  table.ringkasan tr.grand td { background: #e9ecef; font-weight: 700; font-size: 8.2pt; }
  .terbilang { font-size: 6.9pt; font-style: italic; margin-top: 0.8mm; }
</style>
