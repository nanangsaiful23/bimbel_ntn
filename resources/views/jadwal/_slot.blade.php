{{-- Satu kotak jadwal. Variabel: $j, $bentrok --}}
@php $isBentrok = isset($bentrok[$j->id]); @endphp
<{{ auth()->user()->isAdmin() ? 'a' : 'div' }} class="slot {{ $isBentrok ? 'bentrok' : '' }}"
  @if (auth()->user()->isAdmin()) href="{{ route('jadwal.edit', $j) }}" @endif
  @if ($isBentrok) title="{{ implode('; ', $bentrok[$j->id]) }}" @endif>
  <b>{{ $j->program?->nama }}</b>
  {{ $j->tentor?->name ?? 'Tanpa tentor' }}<br>
  <span class="redup">{{ $j->ruangan?->nama ?? 'Tanpa ruangan' }}</span>
  @if ($isBentrok)<br><span class="badge merah"><x-ikon n="awas" /> Bentrok</span>@endif
</{{ auth()->user()->isAdmin() ? 'a' : 'div' }}>
