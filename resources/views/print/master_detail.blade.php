@php
    use App\Support\Print\PrintFormatter;

    /** Cetak detail satu baris master data: tabel label-nilai. */
    $label = $label;
    $columns = $columns;
    $record = $record;
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $label }} — Detail</title>
@include('print.partials.style')
</head>
<body>
<div class="sheet">

@include('print.partials.doc-head', [
    'title' => strtoupper($label),
    'subtitle' => 'Detail data master '.$label,
    'meta' => [
        ['ID', '#'.$record->getKey(), true],
        ['Dicetak', PrintFormatter::dateLong(now())],
        ['Oleh', auth()->user()?->name ?? '—'],
    ],
])

<table class="kv">
  <tbody>
    @foreach ($columns as [$colLabel, $key, $type])
      @php
          $raw = data_get($record, $key);
          $display = match ($type) {
              'bool' => $raw ? 'Ya' : 'Tidak',
              'money' => PrintFormatter::money($raw),
              'qty' => PrintFormatter::qty($raw),
              'date' => PrintFormatter::dateLong($raw),
              default => filled($raw) ? $raw : '—',
          };
      @endphp
      <tr>
        <th>{{ $colLabel }}</th>
        <td>{{ $display }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

@include('print.partials.signatures', ['signKey' => 'master'])

</div>
</body></html>
