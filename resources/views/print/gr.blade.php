@php
    use App\Support\Print\PrintFormatter;

    $gr = $gr;
    $po = $gr->po;
    $supplier = $gr->supplier;
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $gr->gr_no }} — Goods Receipt</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">

@include('print.partials.doc-head', [
    'title' => 'GOODS RECEIPT',
    'subtitle' => 'Dokumen bukti penerimaan barang',
    'meta' => [
        ['No. GR', $gr->gr_no, true],
        ['Tanggal', PrintFormatter::dateLong($gr->date)],
        ['No. PO', $po?->po_no ?? '—', true],
        ['Status PO', PrintFormatter::status($po?->status)],
    ],
])

<table class="info-grid">
  <tr>
    <td><div class="info-item"><span class="lbl">Supplier</span><span class="val">{{ $supplier?->supplier_name ?? '—' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Kode Supplier</span><span class="val">{{ $supplier?->supplier_code ?? '—' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Diterima Oleh</span><span class="val">{{ $gr->creator?->name ?? '—' }}</span></div></td>
  </tr>
</table>

<table class="grid">
  <colgroup>
    <col style="width:4%"><col style="width:11%"><col style="width:30%"><col style="width:7%">
    <col style="width:10%"><col style="width:11%"><col style="width:10%"><col style="width:17%">
  </colgroup>
  <thead>
    <tr>
      <th class="ctr">No</th><th>Item Code</th><th>Deskripsi</th><th>Unit</th>
      <th class="num">Qty Pesan</th><th class="num">Qty Diterima</th><th class="num">Selisih</th><th>Catatan</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($gr->lines as $i => $line)
      @php
          $qtyPesan = (float) ($line->poLine?->qty ?? 0);
          $qtyTerima = (float) $line->qty_received;
          $selisih = round($qtyTerima - $qtyPesan, 3);
      @endphp
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        <td class="code">{{ $line->item?->item_code ?? '—' }}</td>
        <td>{{ $line->item?->description ?? '—' }}</td>
        <td class="ctr">{{ $line->unit?->code ?? '—' }}</td>
        <td class="num">{{ PrintFormatter::qty($qtyPesan) }}</td>
        <td class="num">{{ PrintFormatter::qty($qtyTerima) }}</td>
        <td class="num">{{ PrintFormatter::qty($selisih) }}</td>
        <td>{{ $line->notes ?? '—' }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr><td colspan="8">Jumlah baris item: {{ $gr->lines->count() }} baris</td></tr>
  </tfoot>
</table>

<div class="notes">
  <ol>
    <li>Qty diterima adalah qty yang benar-benar diterima pada dokumen ini (parsial diizinkan, D8).</li>
    <li>Selisih = qty diterima − qty pesan pada baris PO terkait.</li>
    <li>Dokumen ini tidak dapat dihapus setelah diposting (D13).</li>
  </ol>
</div>

@include('print.partials.signatures', ['signKey' => 'gr'])

</div>
</body></html>