@php
    use App\Support\Print\PrintFormatter;

    $item = $item;
    $stock = $stock;
    $opening = $openingBalance;
    $movements = $movements;
    $closing = $movements->isNotEmpty() ? (float) $movements->last()['balance_after'] : $opening;
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $item->item_code }} — Kartu Stok</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">

@include('print.partials.doc-head', [
    'title' => 'KARTU STOK',
    'subtitle' => 'Riwayat mutasi qty material per item',
    'meta' => [
        ['Item Code', $item->item_code, true],
        ['Deskripsi', $item->description],
        ['Satuan', $item->unit?->code ?? '—'],
        ['Min Stock', PrintFormatter::qty($item->min_stock)],
    ],
])

<table class="info-grid">
  <tr>
    <td><div class="info-item"><span class="lbl">Saldo Awal</span><span class="val">{{ PrintFormatter::qty($opening) }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Saldo Akhir</span><span class="val">{{ PrintFormatter::qty($closing) }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Qty On Hand</span><span class="val">{{ PrintFormatter::qty($stock?->qty_on_hand ?? 0) }}</span></div></td>
  </tr>
  <tr>
    <td><div class="info-item"><span class="lbl">Dari Tanggal</span><span class="val">{{ $filters['from'] ?: '—' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Sampai Tanggal</span><span class="val">{{ $filters['to'] ?: '—' }}</span></div></td>
    <td><div class="info-item"><span class="lbl">Jumlah Mutasi</span><span class="val">{{ $movements->count() }} baris</span></div></td>
  </tr>
</table>

<table class="grid">
  <colgroup>
    <col style="width:4%"><col style="width:10%"><col style="width:9%"><col style="width:9%"><col style="width:9%">
    <col style="width:11%"><col style="width:9%"><col style="width:11%"><col style="width:14%"><col style="width:14%">
  </colgroup>
  <thead>
    <tr>
      <th class="ctr">No</th><th>Tanggal</th><th>Ref Type</th><th>Ref No</th>
      <th class="num">Qty In</th><th class="num">Qty Out</th><th class="num">Saldo</th>
      <th>Catatan</th><th>Oleh</th>
    </tr>
  </thead>
  <tbody>
    @if ($opening != 0)
      <tr>
        <td class="ctr">0</td>
        <td class="muted">&mdash;</td>
        <td class="muted">Saldo Awal</td>
        <td class="muted">&mdash;</td>
        <td class="num">&mdash;</td>
        <td class="num">&mdash;</td>
        <td class="num">{{ PrintFormatter::qty($opening) }}</td>
        <td class="muted">Saldo sebelum periode</td>
        <td class="muted">&mdash;</td>
      </tr>
    @endif
    @foreach ($movements as $i => $movement)
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        <td>{{ \App\Support\Print\PrintFormatter::dateShort($movement['movement_date']) }}</td>
        <td>{{ $movement['ref_type'] }}</td>
        <td class="code">{{ $movement['ref_id'] ?: '—' }}</td>
        <td class="num">{{ PrintFormatter::qty($movement['qty_in']) }}</td>
        <td class="num">{{ PrintFormatter::qty($movement['qty_out']) }}</td>
        <td class="num">{{ PrintFormatter::qty($movement['balance_after']) }}</td>
        <td>{{ $movement['notes'] }}</td>
        <td>{{ $movement['created_by_name'] }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="6" class="lbl-total">Saldo Akhir</td>
      <td class="num">{{ PrintFormatter::qty($closing) }}</td>
      <td colspan="2"></td>
    </tr>
  </tfoot>
</table>

<div class="notes">
  <ol>
    <li>Qty tidak dijumlahkan lintas satuan (D18); setiap baris merupakan mutasi item yang sama.</li>
    <li>Saldo akhir diambil dari <em>balance_after</em> mutasi terakhir pada periode ini.</li>
  </ol>
</div>

@include('print.partials.signatures', ['signKey' => 'master'])

</div>
</body></html>