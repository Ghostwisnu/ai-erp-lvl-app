@php
    use App\Support\Print\PrintFormatter;

    /**
     * Satu view untuk dua jenis cetak (D1/D16):
     *   $nilai = 'spk' → dokumen nilai SPK (dasar kebutuhan produksi)
     *   $nilai = 'msp' → dokumen nilai MSP (dasar pembelian, ada harga & watermark)
     *
     * Rumus TIDAK bercabang: semua nilai diambil dari snapshot spk_msp_lines
     * (total_spk, total_msp, kebutuhan_spk, kebutuhan_msp), kolom yang tampil
     * dan perhitungan nilai uang saja yang berbeda.
     */
    $isMsp = $nilai === 'msp';
    $spk = $spk;
    $fg = $spk->fgItem;
    $brand = $spk->brand;
    $bom = $spk->bom;
    $sizes = $spk->sizes;
    $lines = $spk->lines;

    // Harga satuan per baris: dari master item (snapshot harga tidak ada di
    // spk_msp_lines), mata uang mengikuti item.
    $currencyCode = 'IDR';
    $rows = $lines->map(function ($line) use (&$currencyCode) {
        $item = $line->item;
        $price = (float) ($item?->price ?? 0);
        $currencyCode = $item?->currency?->code ?? $currencyCode;
        $totalMsp = (float) $line->total_msp;

        return [
            'line' => $line,
            'price' => $price,
            'total_nilai' => round($totalMsp * $price, 2),
        ];
    });

    $subtotalMsp = round($rows->sum('total_nilai'), 2);
    $taxPct = 11.0;
    $taxAmount = round($subtotalMsp * $taxPct / 100, 2);

    // Rekap per satuan (tidak menjumlah lintas satuan — D18).
    $rekap = [];
    foreach ($rows as $row) {
        $unit = $row['line']->item?->unit?->code ?? '—';
        $rekap[$unit] ??= ['total_spk' => 0.0, 'kebutuhan_spk' => 0.0, 'total_msp' => 0.0, 'kebutuhan_msp' => 0.0, 'nilai' => 0.0];
        $rekap[$unit]['total_spk'] += (float) $row['line']->total_spk;
        $rekap[$unit]['kebutuhan_spk'] += (float) $row['line']->kebutuhan_spk;
        $rekap[$unit]['total_msp'] += (float) $row['line']->total_msp;
        $rekap[$unit]['kebutuhan_msp'] += (float) $row['line']->kebutuhan_msp;
        $rekap[$unit]['nilai'] += (float) $row['total_nilai'];
    }
    ksort($rekap);
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $spk->spk_msp_no }} — {{ $isMsp ? 'Nilai MSP' : 'Nilai SPK' }}</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">
  @if ($isMsp)
    <div class="wm">MSP DASAR PEMBELIAN</div>
  @endif

@include('print.partials.doc-head', [
    'title' => 'SURAT PERINTAH KERJA — '.($isMsp ? 'NILAI MSP' : 'NILAI SPK'),
    'subtitle' => $isMsp
        ? 'Dokumen dasar pembelian (PO); nilai dihitung dari qty MSP dan harga satuan material'
        : 'Dokumen perintah produksi; kebutuhan material dihitung otomatis dari BOM yang dirujuk',
    'meta' => [
        [['No. SPK', $spk->spk_msp_no, true], ['Tanggal', PrintFormatter::dateLong($spk->date)]],
        [['Brand', $brand ? $brand->name.' ('.$brand->code.')' : '—', false], ['Status', PrintFormatter::status($spk->status), true]],
        [['BOM Dirujuk', $bom ? $bom->bom_no.' Rev. '.($bom->revision ?? '0') : '—', false], ['Item FG', $fg?->item_code ?? '—']],
    ],
])

<table class="basis-band">
  <tr>
    <td>{{ $isMsp ? 'NILAI MSP — DASAR PEMBELIAN (PO)' : 'NILAI SPK — DASAR KEBUTUHAN PRODUKSI' }}</td>
    <td class="band-note">
      @if ($isMsp)
        Dokumen pasangan: {{ $spk->spk_msp_no }} versi SPK (dasar produksi) diterbitkan terpisah melalui tombol cetak kedua.
      @else
        Dokumen pasangan: {{ $spk->spk_msp_no }} versi MSP (dasar pembelian) diterbitkan terpisah melalui tombol cetak kedua.
      @endif
    </td>
  </tr>
</table>

<table class="info-grid">
  <tr>
    <td><div class="info-item"><span class="lbl">Item Barang Jadi</span><span class="val">{{ $fg?->item_code }} — {{ $fg?->description }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Total Size Run</span><span class="val">{{ PrintFormatter::qty($spk->total_size_run) }} PCS</span></div></td>
    <td><div class="info-item"><span class="lbl">{{ $isMsp ? 'Dasar Nilai' : 'Dasar Kebutuhan' }}</span><span class="val">{{ $isMsp ? 'Qty MSP × harga satuan item' : 'Qty SPK × size run (+lost)' }}</span></div></td>
  </tr>
  <tr>
    <td><div class="info-item"><span class="lbl">Revisi BOM</span><span class="val">Rev. {{ $bom?->revision ?? '0' }} — snapshot {{ PrintFormatter::dateLong($spk->date) }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Disusun Oleh</span><span class="val">{{ $spk->creator?->name ?? '—' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Baris Material</span><span class="val">{{ $lines->count() }} baris</span></div></td>
  </tr>
</table>

@if ($sizes->isNotEmpty())
<table class="size-wrap">
  <tr>
    <td class="size-title">Size Run SPK</td>
    <td>
      <table class="sizes">
        <thead><tr>@foreach ($sizes as $sz)<th>{{ $sz->sizeRun?->size_name ?? '?' }}</th>@endforeach<th>Total Size Run</th></tr></thead>
        <tbody><tr>@foreach ($sizes as $sz)<td>{{ PrintFormatter::qty($sz->qty) }}</td>@endforeach<td class="strong">{{ PrintFormatter::qty($spk->total_size_run) }}</td></tr></tbody>
      </table>
    </td>
    <td class="size-note">Material dengan range sizerun khusus hanya dihitung dari ukuran dalam range tersebut (lihat kolom Dasar Hitung).</td>
  </tr>
</table>
@endif

@if ($isMsp)
<table class="grid">
  <colgroup>
    <col style="width:4%"><col style="width:8.5%"><col style="width:19%"><col style="width:7%"><col style="width:5%">
    <col style="width:7%"><col style="width:8%"><col style="width:11%"><col style="width:5.5%"><col style="width:12.5%">
    <col style="width:13.5%">
  </colgroup>
  <thead>
    <tr>
      <th class="ctr">No</th><th>Item Code</th><th>Deskripsi</th><th>Kategori</th><th>Unit</th>
      <th class="num">Qty/FG MSP</th><th>Tipe / Range Sizerun</th><th class="num">Total MSP</th>
      <th class="num">Lost (%)</th><th class="num">Harga Satuan ({{ $currencyCode }})</th>
      <th class="num">Total Nilai ({{ $currencyCode }})</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($rows as $i => $row)
      @php
          $line = $row['line'];
          $rangeNames = $line->sizeRangeNames();
          $rangeLabel = empty($rangeNames) ? 'Normal — semua ukuran' : 'Khusus — '.implode('–', $rangeNames);
      @endphp
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        <td class="code">{{ $line->item?->item_code ?? '—' }}</td>
        <td>{{ $line->item?->description ?? '—' }}</td>
        <td>{{ $line->item?->category?->name ?? $line->item?->category?->code ?? '—' }}</td>
        <td class="ctr">{{ $line->item?->unit?->code ?? '—' }}</td>
        <td class="num">{{ PrintFormatter::qty($line->qty_msp_bom) }}</td>
        <td>{{ $rangeLabel }}</td>
        <td class="num">{{ PrintFormatter::qty($line->total_msp) }}</td>
        <td class="num">{{ PrintFormatter::qty($line->lost_pct) }}</td>
        <td class="num">{{ PrintFormatter::money($row['price']) }}</td>
        <td class="num">{{ PrintFormatter::money($row['total_nilai']) }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="10" class="lbl-total">Subtotal — {{ $lines->count() }} baris material · belum termasuk PPN {{ PrintFormatter::qty($taxPct) }}%</td>
      <td class="num">{{ PrintFormatter::money($subtotalMsp) }} {{ $currencyCode }}</td>
    </tr>
  </tfoot>
</table>
@else
<table class="grid">
  <colgroup>
    <col style="width:4%"><col style="width:8%"><col style="width:20%"><col style="width:7.5%"><col style="width:5%">
    <col style="width:7%"><col style="width:11%"><col style="width:5.5%"><col style="width:11%"><col style="width:10%">
    <col style="width:11%">
  </colgroup>
  <thead>
    <tr>
      <th class="ctr">No</th><th>Item Code</th><th>Deskripsi</th><th>Kategori</th><th>Unit</th>
      <th class="num">Qty/FG</th><th>Tipe / Range Sizerun</th><th class="num">Lost (%)</th>
      <th>Dasar Hitung</th><th class="num">Total SPK</th><th class="num">Kebutuhan (+lost)</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($rows as $i => $row)
      @php
          $line = $row['line'];
          $rangeNames = $line->sizeRangeNames();
          $rangeIds = $line->sizeRangeIds();

          if (empty($rangeNames)) {
              $rangeLabel = 'Normal — semua ukuran';
              $baseCalc = PrintFormatter::qty($line->qty_spk_bom).' × '.PrintFormatter::qty($spk->total_size_run);
          } else {
              $rangeLabel = 'Khusus — '.implode('–', $rangeNames);
              $rangeQty = $sizes->filter(fn ($s) => in_array((int) $s->size_run_id, $rangeIds, true))->sum(fn ($s) => (float) $s->qty);
              $baseCalc = PrintFormatter::qty($line->qty_spk_bom).' × ('.PrintFormatter::qty($rangeQty).')';
          }
      @endphp
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        <td class="code">{{ $line->item?->item_code ?? '—' }}</td>
        <td>{{ $line->item?->description ?? '—' }}</td>
        <td>{{ $line->item?->category?->name ?? $line->item?->category?->code ?? '—' }}</td>
        <td class="ctr">{{ $line->item?->unit?->code ?? '—' }}</td>
        <td class="num">{{ PrintFormatter::qty($line->qty_spk_bom) }}</td>
        <td>{{ $rangeLabel }}</td>
        <td class="num">{{ PrintFormatter::qty($line->lost_pct) }}</td>
        <td class="muted">{{ $baseCalc }}</td>
        <td class="num">{{ PrintFormatter::qty($line->total_spk) }} {{ $line->item?->unit?->code }}</td>
        <td class="num">{{ PrintFormatter::qty($line->kebutuhan_spk) }} {{ $line->item?->unit?->code }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="11">Jumlah baris material: {{ $lines->count() }} &middot; rekap per satuan tercantum pada blok Rekap di bawah &middot; total antar-satuan tidak dijumlahkan</td>
    </tr>
  </tfoot>
</table>
@endif

<table class="bottom-grid">
  <tr>
    <td class="bottom-rekap">
      <table class="rekap">
        <thead>
          <tr>
            <th>Rekap per Satuan</th>
            @foreach (array_keys($rekap) as $unit)<th>{{ $unit }}</th>@endforeach
          </tr>
        </thead>
        <tbody>
          @if ($isMsp)
            <tr><td class="rowlabel">Total MSP</td>@foreach ($rekap as $agg)<td class="num">{{ PrintFormatter::qty($agg['total_msp']) }}</td>@endforeach</tr>
            <tr><td class="rowlabel">Kebutuhan MSP (+lost)</td>@foreach ($rekap as $agg)<td class="num">{{ PrintFormatter::qty($agg['kebutuhan_msp']) }}</td>@endforeach</tr>
            <tr><td class="rowlabel">Nilai ({{ $currencyCode }})</td>@foreach ($rekap as $agg)<td class="num">{{ PrintFormatter::money($agg['nilai']) }}</td>@endforeach</tr>
          @else
            <tr><td class="rowlabel">Total SPK</td>@foreach ($rekap as $agg)<td class="num">{{ PrintFormatter::qty($agg['total_spk']) }}</td>@endforeach</tr>
            <tr><td class="rowlabel">Kebutuhan (+lost)</td>@foreach ($rekap as $agg)<td class="num">{{ PrintFormatter::qty($agg['kebutuhan_spk']) }}</td>@endforeach</tr>
          @endif
        </tbody>
      </table>
      <div class="rekap-note">Rekap hanya menjumlahkan satuan yang sama; nilai rupiah ada pada versi MSP dan PO.</div>
    </td>
    <td class="bottom-notes">
      <div class="notes">
        <ol>
          @if ($isMsp)
            <li><strong>Total MSP</strong> = qty MSP per FG &times; size run (atau jumlah ukuran dalam range untuk material sizerun khusus); dipakai sebagai dasar qty PO.</li>
            <li><strong>Total Nilai</strong> = Total MSP &times; harga satuan item saat dokumen dicetak (snapshot harga belum disimpan pada baris SPK).</li>
            <li><strong>Subtotal</strong> menjumlahkan nilai uang lintas satuan; qty tetap tidak dijumlahkan lintas satuan.</li>
            <li>PPN {{ PrintFormatter::qty($taxPct) }}% dan total akhir dihitung pada dokumen Purchase Order.</li>
          @else
            <li><strong>Total SPK</strong> = qty per FG &times; size run (atau &times; jumlah ukuran dalam range untuk material sizerun khusus).</li>
            <li><strong>Kebutuhan (+lost)</strong> = Total SPK &times; (1 + lost/100), dipakai sebagai dasar pengambilan material gudang untuk produksi.</li>
            <li>Angka qty ditampilkan maksimal 3 desimal tanpa nol di belakang; nilai uang tidak dibulatkan ke atas.</li>
            <li>Nilai uang hanya muncul pada versi MSP dan dokumen PO.</li>
          @endif
        </ol>
      </div>
    </td>
  </tr>
</table>

@include('print.partials.signatures', ['signKey' => $isMsp ? 'msp' : 'spk'])

</div>
</body></html>
