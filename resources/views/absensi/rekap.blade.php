@extends('layouts.app')
@section('judul', 'Rekap Absensi '.$program->nama)
@section('isi')
<a class="kembali" href="{{ route('absensi.index') }}"><x-ikon n="kiri" /> Absensi</a>
<div class="kepala-hal"><h1>Rekap Absensi · {{ $program->nama }}</h1></div>
@include('partials.nav-bulan', ['rute' => 'absensi.rekap', 'param' => ['program' => $program->id]])

@if ($tanggalList->isEmpty())
  <div class="kartu kosong">Belum ada absensi di bulan ini.</div>
@else
  <div class="kartu rapat">
    <div class="tabel-wrap">
      <table class="tabel rekap-absen">
        <thead>
          <tr>
            <th class="lengket">Nama</th>
            @foreach ($tanggalList as $t)<th class="tengah">{{ (int) substr($t, 8, 2) }}</th>@endforeach
            <th class="tengah">H</th><th class="tengah">I</th><th class="tengah">A</th><th class="kanan">% Hadir</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($siswas as $s)
            @php
              $baris = $peta[$s->id] ?? collect();
              $h = $baris->filter(fn ($x) => $x === 'hadir')->count();
              $i = $baris->filter(fn ($x) => $x === 'izin')->count();
              $a = $baris->filter(fn ($x) => $x === 'alpa')->count();
              $tot = $h + $i + $a;
            @endphp
            <tr>
              <td class="lengket nowrap">{{ $s->nama }}</td>
              @foreach ($tanggalList as $t)
                @php $st = $baris[$t] ?? null; $kode = $st ? strtoupper($st[0]) : ''; @endphp
                <td class="tengah {{ $kode }}">{{ $kode ?: '·' }}</td>
              @endforeach
              <td class="tengah angka">{{ $h }}</td><td class="tengah angka">{{ $i }}</td><td class="tengah angka">{{ $a }}</td>
              <td class="kanan angka tebal">{{ $tot ? round($h / $tot * 100) : 0 }}%</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  <p class="redup kecil">H = hadir, I = izin, A = alpa, · = belum tercatat.</p>
@endif
@endsection
