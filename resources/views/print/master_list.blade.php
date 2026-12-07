@php
    use App\Support\Print\PrintFormatter;

    /** Cetak daftar master generik (8 entitas fase 1) — kolom dari config('print.master'). */
    $label = $label;
    $columns = $columns;   // [[label, key, type], ...]
    $rows = $rows;         // Collection baris (model)
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Daftar {{ $label }}</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">

@include('print.partials.doc-head', [
    'title' => strtoupper($label),
    'subtitle' => 'Daftar data master '.$label,
    'meta' => [
        ['Total Baris', $rows->count().' baris', true],
        ['Dicetak', PrintFormatter::dateLong(now())],
        ['Oleh', auth()->user()?->name ?? '—'],
    ],
])

<table class="master-list">
  <thead>
    <tr>
      <th style="width:4%" class="ctr">No</th>
      @foreach ($columns as [$colLabel, $key, $type])
        <th @if (in_array($type, ['money', 'qty'], true)) class="num" @endif>{{ $colLabel }}</th>
      @endforeach
    </tr>
  </thead>
  <tbody>
    @forelse ($rows as $i => $row)
      @php
          $value = function (string $path) use ($row) {
              $segments = explode('.', $path);
              $cursor = $row;
              foreach ($segments as $segment) {
                  if ($cursor === null) { return null; }
                  $cursor = is_array($cursor) ? ($cursor[$segment] ?? null) : ($cursor->{$segment} ?? null);
              }
              return $cursor;
          };
      @endphp
      <tr>
        <td class="ctr">{{ $i + 1 }}</td>
        @foreach ($columns as [$colLabel, $key, $type])
          @php $raw = $value($key); @endphp
          <td @if (in_array($type, ['money', 'qty'], true)) class="num" @endif>
            @switch($type)
              @case('bool')
                {{ $raw ? 'Ya' : 'Tidak' }}
                @break
              @case('money')
                {{ PrintFormatter::money($raw) }}
                @break
              @case('qty')
                {{ PrintFormatter::qty($raw) }}
                @break
              @default
                {{ filled($raw) ? $raw : '—' }}
            @endswitch
          </td>
        @endforeach
      </tr>
    @empty
      <tr><td colspan="{{ count($columns) + 1 }}" class="ctr muted">Belum ada data.</td></tr>
    @endforelse
  </tbody>
</table>

@include('print.partials.signatures', ['signKey' => 'master'])

</div>
</body></html>