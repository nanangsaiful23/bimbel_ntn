@extends('layouts.app')
@section('judul', 'Rekap Jadwal')
@section('isi')
@php $jamMenit = fn ($m) => rtrim(rtrim(number_format($m / 60, 1, ',', '.'), '0'), ',').' jam'; @endphp
<a class="kembali" href="{{ route('jadwal.index') }}"><x-ikon n="kiri" /> Jadwal</a>
<div class="kepala-hal"><h1>Rekap Jadwal per Minggu</h1></div>
<p class="redup">Jam buka {{ $buka }}–{{ $tutup }}, {{ count($hariBuka) }} hari seminggu
  (kapasitas {{ $jamMenit($kapasitasMingguan) }} per ruangan). Ubah di <a href="{{ route('pengaturan.edit', 'operasional') }}">Pengaturan › Jam Buka</a>.</p>

@if ($jumlahBentrok)
  <div class="pesan galat"><x-ikon n="awas" /><div>Ada {{ $jumlahBentrok }} jadwal bentrok. <a href="{{ route('jadwal.index') }}">Lihat di tabel jadwal</a>.</div></div>
@endif

<div class="kartu rapat">
  <h2>Jam mengajar per tentor</h2>
  <div class="tabel-wrap" style="margin-top:.75rem">
    <table class="tabel">
      <thead><tr><th>Tentor</th><th class="kanan">Sesi</th><th class="kanan">Total / minggu</th>
        @foreach ($hariBuka as $h)<th class="kanan">{{ mb_substr(\App\Models\Jadwal::HARI[$h], 0, 3) }}</th>@endforeach</tr></thead>
      <tbody>
        @foreach ($tentors as $t)
          <tr>
            <td class="tebal">{{ $t->nama }}</td>
            <td class="kanan angka">{{ $t->sesi }}</td>
            <td class="kanan angka tebal">{{ $jamMenit($t->menit) }}</td>
            @foreach ($hariBuka as $h)<td class="kanan angka redup">{{ isset($t->hari[$h]) ? $jamMenit($t->hari[$h]) : '–' }}</td>@endforeach
          </tr>
        @endforeach
      </tbody>
      <tfoot><tr><td>Total</td><td class="kanan">{{ $tentors->sum('sesi') }}</td><td class="kanan">{{ $jamMenit($tentors->sum('menit')) }}</td><td colspan="{{ count($hariBuka) }}"></td></tr></tfoot>
    </table>
  </div>
</div>

<div class="kartu rapat">
  <h2>Pemakaian ruangan</h2>
  <div class="tabel-wrap" style="margin-top:.75rem">
    <table class="tabel">
      <thead><tr><th>Ruangan</th><th>Terpakai</th><th class="kanan">Jam / minggu</th></tr></thead>
      <tbody>
        @foreach ($ruangans as $r)
          <tr>
            <td class="tebal">{{ $r->nama }}</td>
            <td style="min-width:140px"><div class="bar {{ $r->persen >= 85 ? 'penuh' : '' }}"><span style="width:{{ $r->persen }}%"></span></div><span class="kecil redup">{{ $r->persen }}%</span></td>
            <td class="kanan angka">{{ $jamMenit($r->menit) }} <span class="redup">/ {{ $jamMenit($kapasitasMingguan) }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="kartu rapat">
  <h2>Jam kosong ruangan</h2>
  <p class="redup kecil" style="padding:0 1rem">Waktu yang masih bisa dipakai untuk kelas baru.</p>
  <div class="tabel-wrap">
    <table class="tabel">
      <thead><tr><th>Hari</th>@foreach ($ruangans as $r)<th>{{ $r->nama }}</th>@endforeach</tr></thead>
      <tbody>
        @foreach ($hariBuka as $h)
          <tr>
            <td class="tebal">{{ \App\Models\Jadwal::HARI[$h] }}</td>
            @foreach ($ruangans as $r)
              <td class="kecil">
                @forelse ($r->perHari[$h]['kosong'] as $k)
                  <span class="badge hijau" style="margin:0 .2rem .2rem 0">{{ $k }}</span>
                @empty
                  <span class="badge merah">Penuh</span>
                @endforelse
              </td>
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
