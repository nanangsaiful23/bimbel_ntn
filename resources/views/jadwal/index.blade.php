@extends('layouts.app')
@section('judul', 'Jadwal')
@section('isi')
@php $admin = auth()->user()->isAdmin(); @endphp
<div class="kepala-hal">
  <h1>{{ $admin ? 'Jadwal Mingguan' : 'Jadwal Mengajar Saya' }}</h1>
  @if ($admin)
    <div class="aksi">
      <a class="tombol garis" href="{{ route('jadwal.rekap') }}"><x-ikon n="grafik" /> Rekap</a>
      <a class="tombol" href="{{ route('jadwal.create') }}"><x-ikon n="tambah" /> Tambah Jadwal</a>
    </div>
  @endif
</div>

@if ($admin && count($bentrok))
  <div class="pesan galat"><x-ikon n="awas" />
    <div><b>Ada {{ count($bentrok) }} jadwal bentrok</b> (tentor atau ruangan dipakai di jam yang sama). Kotak merah di bawah — ketuk untuk memperbaiki.
      <details><summary class="kecil">Lihat rincian</summary>
      <ul class="kecil" style="margin-top:.35rem">
        @foreach ($jadwals->whereIn('id', array_keys($bentrok)) as $j)
          <li>{{ $j->namaHari() }} {{ $j->jam() }} · {{ $j->program?->nama }}: {{ implode('; ', $bentrok[$j->id]) }}</li>
        @endforeach
      </ul>
      </details>
    </div>
  </div>
@endif

@if ($admin)
  <form class="filter" method="get">
    <select name="tentor" data-kirim-otomatis aria-label="Tentor">
      <option value="">Semua tentor</option>
      @foreach ($tentors as $t)<option value="{{ $t->id }}" @selected(request('tentor') == $t->id)>{{ $t->name }}</option>@endforeach
    </select>
    <select name="ruangan" data-kirim-otomatis aria-label="Ruangan">
      <option value="">Semua ruangan</option>
      @foreach ($ruangans as $r)<option value="{{ $r->id }}" @selected(request('ruangan') == $r->id)>{{ $r->nama }}</option>@endforeach
    </select>
    <select name="program" data-kirim-otomatis aria-label="Kelas">
      <option value="">Semua kelas</option>
      @foreach ($programs as $p)<option value="{{ $p->id }}" @selected(request('program') == $p->id)>{{ $p->nama }}</option>@endforeach
    </select>
    @if (request()->hasAny(['tentor', 'ruangan', 'program']))<a class="tombol garis" href="{{ route('jadwal.index') }}">Reset</a>@endif
  </form>
@endif

@if ($jadwals->isEmpty())
  <div class="kartu kosong">Belum ada jadwal.</div>
@else
  {{-- Layar lebar: tabel hari × jam --}}
  <div class="kartu rapat tampil-lebar">
    <div class="tabel-wrap">
      <table class="tabel grid-jadwal">
        <thead><tr><th>Jam</th>@foreach ($hariTampil as $h)<th>{{ \App\Models\Jadwal::HARI[$h] }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach ($slots as $slot)
            <tr>
              <td class="jam">{{ $slot }}</td>
              @foreach ($hariTampil as $h)
                <td>@foreach ($grid[$slot][$h] ?? [] as $j) @include('jadwal._slot') @endforeach</td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  {{-- HP: daftar per hari --}}
  <div class="tampil-hp">
    @foreach ($perHari as $hari => $daftar)
      <div class="kartu rapat hari-blok">
        <h3>{{ \App\Models\Jadwal::HARI[$hari] }} <span class="redup kecil">· {{ $daftar->count() }} kelas</span></h3>
        <ul class="daftar">
          @foreach ($daftar as $j)
            <li>
              <div class="nowrap tebal angka" style="width:4.2rem">{{ $j->mulai() }}<br><span class="redup kecil">{{ $j->selesai() }}</span></div>
              <div class="isi">@include('jadwal._slot')</div>
            </li>
          @endforeach
        </ul>
      </div>
    @endforeach
  </div>
@endif
@endsection
