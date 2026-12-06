{{-- Satu kotak jadwal. Variabel: $j, $bentrok, $denganJam (opsional) --}}
@php
  $isBentrok = isset($bentrok[$j->id]);
  $judul = $j->namaHari().' '.$j->jam().' · '.$j->program?->nama.' · '.($j->tentor?->name ?? 'Tanpa tentor').' · '.($j->ruangan?->nama ?? 'Tanpa ruangan')
    .($isBentrok ? ' — BENTROK: '.implode('; ', $bentrok[$j->id]) : '');
  $tag = auth()->user()->isAdmin() ? 'a' : 'div';
@endphp
<{{ $tag }} class="slot {{ $isBentrok ? 'bentrok' : '' }}" title="{{ $judul }}"
  @if ($tag === 'a') href="{{ route('jadwal.edit', $j) }}" @endif>
  @if ($denganJam ?? false)<span class="slot-jam">{{ $j->jam() }}</span>@endif
  <b>{{ $j->program?->nama }}</b>
  <span class="slot-detail">{{ $j->tentor?->name ?? 'Tanpa tentor' }}<br>
  <span class="redup">{{ $j->ruangan?->nama ?? 'Tanpa ruangan' }}</span></span>
  @if ($isBentrok)<span class="badge merah slot-detail"><x-ikon n="awas" /> Bentrok</span>@endif
</{{ $tag }}>
