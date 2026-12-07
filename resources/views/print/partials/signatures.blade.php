{{--
  Blok tanda tangan 3 kolom. Variabel:
  - $signKey   key di config('print.signatures') — mis. 'bom', 'spk', 'msp', 'po'
--}}
@php
    $signers = config('print.signatures.'.$signKey, []);
@endphp
@if (!empty($signers))
<table class="sign">
  <tr>
    @foreach ($signers as [$title, $role])
      <td class="sign-col">
        <div class="sign-title">{{ $title }}</div>
        <div class="sign-space"></div>
        <div class="sign-line"></div>
        <div class="sign-name">( .................................. )</div>
        <div class="sign-role">{{ $role }} &middot; tanggal ................</div>
      </td>
    @endforeach
  </tr>
</table>
@endif
