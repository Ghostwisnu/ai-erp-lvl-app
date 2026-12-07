@php
    use App\Support\Print\PrintFormatter;
    $company = config('print.company');
    $bom = $bom;                         // App\Models\Bom (dengan relasi eager-load)
    $fg = $bom->fgItem;
    $brand = $bom->brand;
    // Size run referensi: pakai SPK/MSP terkait bila ada, jika tidak pakai size run brand.
    $refSpk = $bom->spkMsps->sortByDesc('date')->first();
    $refSizes = $refSpk?->sizes?->load('sizeRun') ?? collect();
    $totalSizeRun = $refSpk ? (float) $refSpk->total_size_run : null;
    $fgSizes = $brand?->sizeRuns ?? collect();
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $bom->bom_no }} — BOM</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">

@include('print.partials.doc-head', [
    'title' => 'BILL OF MATERIAL',
    'subtitle' => 'Dokumen komposisi material per barang jadi (per 1 PCS FG)',
    'meta' => [
        [['No. BOM', $bom->bom_no, true], ['Tanggal', PrintFormatter::dateLong($bom->date)]],
        [['Brand', $brand ? $brand->name.' ('.$brand->code.')' : '—', false], ['Revisi', 'Rev. '.($bom->revision ?? '0').' — '.PrintFormatter::statusId($bom->status)]],
        [['Status', PrintFormatter::status($bom->status), true], ['Item FG', $fg?->item_code ?? '—']],
    ],
])

<table class="info-grid">
  <tr>
    <td><div class="info-item"><span class="lbl">Item Barang Jadi</span><span class="val">{{ $fg?->item_code }} — {{ $fg?->description }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Kategori FG</span><span class="val">{{ $fg?->category?->name ?? $fg?->category?->code ?? '—' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Satuan Jual</span><span class="val">{{ $fg?->unit?->code ?? '—' }}</span></div></td>
  </tr>
  <tr>
    <td><div class="info-item"><span class="lbl">Berlaku Untuk</span><span class="val">{{ $fgSizes->isNotEmpty() ? 'Size run brand '.$brand?->name.' ('.$fgSizes->pluck('size_name')->implode('–').')' : 'Semua ukuran' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Referensi SPK</span><span class="val">{{ $refSpk ? $refSpk->spk_msp_no.' (total size run '.PrintFormatter::qty($totalSizeRun).' PCS)' : 'Belum ada SPK yang merujuk BOM ini' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Disusun Oleh</span><span class="val">{{ $bom->creator?->name ?? '—' }}</span></div></td>
  </tr>
</table>

@if ($refSizes->isNotEmpty())
<table class="size-wrap">
  <tr>
    <td class="size-title">Size Run Referensi ({{ $refSpk->spk_msp_no }})</td>
    <td>
      <table class="sizes">
        <thead><tr>@foreach ($refSizes as $sz)<th>{{ $sz->sizeRun?->size_name ?? '?' }}</th>@endforeach<th>Total</th></tr></thead>
        <tbody><tr>@foreach ($refSizes as $sz)<td>{{ PrintFormatter::qty($sz->qty) }}</td>@endforeach<td class="strong">{{ PrintFormatter::qty($totalSizeRun) }}</td></tr></tbody>
      </table>
    </td>
    <td class="size-note">Qty material pada tabel adalah kebutuhan per 1 PCS barang jadi; total kebutuhan dihitung pada dokumen SPK.</td>
  </tr>
</table>
@endif

<table class="grid">
  <colgroup>
    <col style="width:4%"><col style="width:8.5%"><col style="width:22%"><col style="width:8%"><col style="width:5%">
    <col style="width:6.5%"><col style="width:6.5%"><col style="width:5%"><col style="width:7%"><col style="width:6%">
    <col style="width:8%"><col style="width:13.5%">
  </colgroup>
  <thead>
    <tr>
      <th class="ctr">No</th><th>Item Code</th><th>Deskripsi</th><th>Kategori</th><th>Unit</th>
      <th class="num">Qty SPK</th><th class="num">Qty MSP</th><th class="num">Lost (%)</th>
      <th>Range Sizerun</th><th>BSJ/HFG</th><th>Departement</th><th>Note</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($bom->lines as $i => $line)
      @php
          $sizeRanges = $line->sizeRanges ?? collect();
          $rangeLabel = $sizeRanges->isNotEmpty() ? $sizeRanges->pluck('size_name')->implode('–') : '—';
      @endphp
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        <td class="code">{{ $line->item?->item_code ?? '—' }}</td>
        <td>{{ $line->item?->description ?? '—' }}</td>
        <td>{{ $line->item?->category?->name ?? $line->item?->category?->code ?? '—' }}</td>
        <td class="ctr">{{ $line->item?->unit?->code ?? '—' }}</td>
        <td class="num">{{ PrintFormatter::qty($line->qty_spk) }}</td>
        <td class="num">{{ PrintFormatter::qty($line->qty_msp) }}</td>
        <td class="num">{{ PrintFormatter::qty($line->lost_pct) }}</td>
        <td class="muted">{{ $rangeLabel }}</td>
        <td>{{ $line->bsj_hfg !== null ? PrintFormatter::qty($line->bsj_hfg) : '—' }}</td>
        <td>{{ $line->department?->name ?? '—' }}</td>
        <td>{{ $line->note ?? '—' }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="5" class="lbl-total">Jumlah baris material</td>
      <td class="ctr">{{ $bom->lines->count() }} baris</td>
      <td colspan="6">Total qty tidak dijumlahkan lintas satuan; perhitungan total dilakukan di dokumen SPK.</td>
    </tr>
  </tfoot>
</table>

<div class="notes">
  <ol>
    <li><strong>Qty SPK</strong> = kebutuhan per 1 PCS barang jadi versi produksi; <strong>Qty MSP</strong> = kebutuhan per 1 PCS versi pembelian (dasar PO).</li>
    <li><strong>Lost (%)</strong> menambah kebutuhan: <em>qty_kebutuhan = total &times; (1 + lost/100)</em>, diterapkan pada dokumen SPK.</li>
    <li><strong>Range Sizerun</strong> bertanda &ldquo;—&rdquo; berarti material dipakai untuk seluruh ukuran dalam size run.</li>
    <li>Nilai tampilan qty tanpa nol di belakang koma (1,20 ditampilkan 1,2); nilai numerik tidak berubah.</li>
  </ol>
</div>

@include('print.partials.signatures', ['signKey' => 'bom'])

</div>
</body></html>
