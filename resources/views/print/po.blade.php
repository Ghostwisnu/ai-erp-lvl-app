@php
    use App\Support\Print\PrintFormatter;
    use App\Support\Print\PrintService;

    $po = $po;
    $currency = $po->currency;
    $currencyCode = $currency?->code ?? 'IDR';
    $isBase = (float) $po->exchange_rate === 1.0;
    $supplier = $po->supplier;

    // Subtotal per SPK asal (kunci "per SPK" pada ringkasan — spesifikasi §8.3).
    $spkGroups = [];
    foreach ($po->lines as $line) {
        $key = $line->spkMsp?->spk_msp_no ?? 'Tanpa SPK';
        $spkGroups[$key] ??= 0.0;
        $spkGroups[$key] += (float) $line->subtotal;
    }
    arsort($spkGroups);
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $po->po_no }} — Purchase Order</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">

@include('print.partials.doc-head', [
    'title' => 'PURCHASE ORDER',
    'subtitle' => 'Dokumen pemesanan pembelian material',
    'meta' => [
        [['No. PO', $po->po_no, true]],
        [['Tanggal', PrintFormatter::dateLong($po->date)]],
        [['Status', PrintFormatter::status($po->status), true]],
    ],
])

<table class="info-grid" style="border: none; background: #fff;">
  <tr>
    <td style="border: 0.4pt solid #4a4a4a; background: #fafbfc; width: 50%;">
      <div class="info-item">
        <span class="lbl" style="font-weight:700; border-bottom: 0.4pt solid #999; padding-bottom: 0.6mm; margin-bottom: 0.8mm;">Diterbitkan Kepada (Supplier)</span>
        <span class="val" style="font-size:8.4pt;">{{ $supplier?->supplier_name ?? '—' }}</span>
        <span class="val" style="font-weight:400;">Kode: {{ $supplier?->supplier_code ?? '—' }}</span>
        <span class="val" style="font-weight:400;">{{ $supplier?->address ?? 'Alamat belum diisi' }}</span>
        <span class="val" style="font-weight:400;">{{ $supplier?->phone ?? '—' }} &middot; {{ $supplier?->email ?? '—' }}</span>
      </div>
    </td>
    <td style="border: 0.4pt solid #4a4a4a; background: #fafbfc; width: 50%;">
      <div class="info-item">
        <span class="lbl" style="font-weight:700; border-bottom: 0.4pt solid #999; padding-bottom: 0.6mm; margin-bottom: 0.8mm;">Ketentuan Pembelian</span>
        <span class="val">Mata Uang: {{ $currencyCode }} — {{ $currency?->name ?? '' }}</span>
        <span class="val" style="font-weight:400;">Exchange Rate: {{ PrintFormatter::money($po->exchange_rate) }} (disimpan saat PO dibuat)</span>
        <span class="val" style="font-weight:400;">Terms of Payment: {{ $po->payment_term ?: ($supplier?->payment_term ?: '—') }}</span>
        <span class="val" style="font-weight:400;">Delivery Date: {{ PrintFormatter::dateLong($po->delivery_date) }}</span>
        <span class="val" style="font-weight:400;">Lokasi Kirim: Gudang Utama</span>
        <span class="val" style="font-weight:400;">Status: {{ PrintFormatter::status($po->status) }}</span>
      </div>
    </td>
  </tr>
</table>

<table class="grid">
  <colgroup>
    <col style="width:4.5%"><col style="width:9.5%"><col style="width:23%"><col style="width:6%"><col style="width:10%">
    <col style="width:13%"><col style="width:14%"><col style="width:10%"><col style="width:10%">
  </colgroup>
  <thead>
    <tr>
      <th class="ctr">No</th><th>Item Code</th><th>Deskripsi</th><th>Unit</th><th class="num">Qty MSP</th>
      <th class="num">Harga ({{ $currencyCode }})</th><th class="num">Subtotal ({{ $currencyCode }})</th>
      <th>SPK Asal</th><th>Foto / Material Ref</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($po->lines as $i => $line)
      @php
          $photos = $line->photos ?? collect();
          $photoLabel = $photos->isNotEmpty()
              ? $photos->pluck('original_name')->implode(', ')
              : '—';
      @endphp
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        <td class="code">{{ $line->item?->item_code ?? '—' }}</td>
        <td>{{ $line->description_snapshot ?: ($line->item?->description ?? '—') }}</td>
        <td class="ctr">{{ $line->unit?->code ?? '—' }}</td>
        <td class="num">{{ PrintFormatter::qty($line->qty) }}</td>
        <td class="num">{{ PrintFormatter::money($line->price) }}</td>
        <td class="num">{{ PrintFormatter::money($line->subtotal) }}</td>
        <td>{{ $line->spkMsp?->spk_msp_no ?? '—' }}</td>
        <td class="muted">{{ $photoLabel }}</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="6" class="num">Jumlah item {{ $po->lines->count() }} baris &mdash; subtotal seluruh item</td>
      <td class="num">{{ PrintFormatter::money($po->subtotal) }} {{ $currencyCode }}</td>
      <td colspan="2"></td>
    </tr>
  </tfoot>
</table>

{{-- Foto material per baris (bila ada): dompdf menerima data URI base64. --}}
@php
    $photoLines = $po->lines->filter(fn ($l) => ($l->photos ?? collect())->isNotEmpty());
@endphp
@if ($photoLines->isNotEmpty())
  <div class="notes" style="margin-top:1.8mm;">
    <div style="font-weight:700; font-size:7.2pt; text-transform:uppercase; letter-spacing:.3mm; border-bottom:0.4pt solid #999; padding-bottom:0.6mm; margin-bottom:1mm;">Lampiran Foto Material</div>
    <table style="width:100%; border-collapse:collapse; font-size:6.8pt;">
      <tr>
        @foreach ($photoLines as $line)
          @foreach ($line->photos as $photo)
            @php $dataUri = PrintService::imageDataUri($photo->path); @endphp
            @if ($dataUri)
              <td style="border:0.4pt solid #4a4a4a; padding:1mm; vertical-align:top; width:1%; text-align:center;">
                <img src="{{ $dataUri }}" style="width:24mm; height:24mm;">
                <div class="muted">{{ $line->item?->item_code }} · {{ $photo->original_name }}</div>
              </td>
            @endif
          @endforeach
        @endforeach
      </tr>
    </table>
  </div>
@endif

<table class="bottom-grid">
  <tr>
    <td class="bottom-notes" style="width:auto; padding-left:0;">
      <div class="notes">
        <div style="font-weight:700; font-size:7.2pt; text-transform:uppercase; letter-spacing:.3mm; border-bottom:0.4pt solid #999; padding-bottom:0.6mm; margin-bottom:1mm;">Ketentuan &amp; Catatan</div>
        <ol>
          <li>Harga sudah termasuk biaya kirim ke Gudang Utama; PPN {{ PrintFormatter::qty($po->tax_pct) }}% dihitung dari subtotal.</li>
          <li>Qty diambil dari nilai MSP masing-masing SPK; nilai SPK tidak dipakai pada dokumen ini.</li>
          <li>Kurs disimpan saat PO dibuat; perubahan kurs berikutnya tidak mengubah nilai dokumen ini.</li>
          <li>Barang diterima oleh Gudang Utama dengan dokumen Goods Receipt sebagai bukti penerimaan.</li>
          @if ($po->notes)
            <li>{{ $po->notes }}</li>
          @endif
        </ol>
      </div>
    </td>
    <td style="width:92mm; vertical-align:top; padding-left:4mm;">
      <table class="ringkasan">
        @foreach ($spkGroups as $spkNo => $spkSubtotal)
          <tr><th>Subtotal &mdash; {{ $spkNo }}</th><td class="num">{{ PrintFormatter::money($spkSubtotal) }}</td></tr>
        @endforeach
        <tr><th>Subtotal ({{ $currencyCode }})</th><td class="num">{{ PrintFormatter::money($po->subtotal) }}</td></tr>
        <tr><th>PPN {{ PrintFormatter::qty($po->tax_pct) }}% ({{ $currencyCode }})</th><td class="num">{{ PrintFormatter::money($po->tax_amount) }}</td></tr>
        <tr class="grand"><th>Total ({{ $currencyCode }})</th><td class="num">{{ PrintFormatter::money($po->total) }}</td></tr>
        @if (! $isBase)
          <tr><th>Total (IDR @ kurs {{ PrintFormatter::money($po->exchange_rate) }})</th><td class="num">{{ PrintFormatter::money($po->total_idr) }}</td></tr>
        @endif
      </table>
      <div class="terbilang">Terbilang: {{ PrintFormatter::terbilang($po->total) }} {{ strtolower($currency?->name ?? 'rupiah') }}.</div>
    </td>
  </tr>
</table>

@include('print.partials.signatures', ['signKey' => 'po'])

</div>
</body></html>
