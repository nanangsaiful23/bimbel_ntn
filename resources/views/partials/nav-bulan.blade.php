{{-- Navigasi bulan: ‹ [Desember 2026] › . Variabel: $bulan ("Y-m"), $rute, $param (opsional) --}}
@php
  $b = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $bulan.'-01');
  $param = $param ?? [];
@endphp
<div class="nav-bulan">
  <a class="tombol garis" href="{{ route($rute, $param + ['bulan' => $b->copy()->subMonth()->format('Y-m')]) }}" aria-label="Bulan sebelumnya"><x-ikon n="kiri" /></a>
  <form method="get" action="{{ route($rute, $param) }}">
    @foreach (request()->except(['bulan', 'page']) as $k => $v)
      @if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
    @endforeach
    <input type="month" name="bulan" value="{{ $bulan }}" data-kirim-otomatis aria-label="Pilih bulan">
  </form>
  <a class="tombol garis" href="{{ route($rute, $param + ['bulan' => $b->copy()->addMonth()->format('Y-m')]) }}" aria-label="Bulan berikutnya"><x-ikon n="kanan" /></a>
</div>
<p class="redup kecil" style="margin-top:-.5rem">Menampilkan: <b>{{ bulan_label($bulan) }}</b></p>
