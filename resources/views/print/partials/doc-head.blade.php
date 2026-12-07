{{--
  Kepala dokumen: logo + identitas perusahaan (kiri) dan judul + meta (kanan).
  Variabel:
  - $title      judul dokumen (mis. "BILL OF MATERIAL")
  - $subtitle   baris kecil di bawah judul
  - $meta       array baris meta; tiap baris = [['label','nilai'], ...] (2 pasang/baris)
--}}
<table class="doc-head">
  <tr>
    <td class="head-left">
      <table class="logo-row">
        <tr>
          <td class="logo">LOGO<br>PERUSAHAAN</td>
          <td>
            <div class="org-name">{{ config('print.company.name') }}</div>
            <div class="org-line">{{ config('print.company.address') }}</div>
            <div class="org-line">{{ config('print.company.phone') }} &middot; {{ config('print.company.email') }}</div>
            @if ($orientation === 'portrait')
              <div class="org-line">NPWP {{ config('print.company.npwp') }}</div>
            @endif
          </td>
        </tr>
      </table>
    </td>
    <td class="head-right">
      <div class="doc-title">{{ $title }}</div>
      <div class="doc-sub">{{ $subtitle }}</div>
      <table class="meta">
        @foreach ($meta as $row)
          @php
              // Dua bentuk dipakai view: satu baris = daftar pasangan
              // [['label','nilai'], ...] atau satu pasangan tunggal ['label','nilai'].
              $pairs = isset($row[0]) && is_array($row[0]) ? $row : [$row];
          @endphp
          <tr>
            @foreach ($pairs as $pair)
              @php [$label, $value] = $pair; $strong = $pair[2] ?? false; @endphp
              <th scope="row">{{ $label }}</th>
              <td @if ($strong) class="strong" @endif>{{ $value }}</td>
            @endforeach
          </tr>
        @endforeach
      </table>
    </td>
  </tr>
</table>
