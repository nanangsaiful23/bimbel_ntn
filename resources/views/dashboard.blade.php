@extends('layouts.app')
@section('judul', 'Beranda')
@section('isi')
<div class="kepala-hal">
  <div>
    <h1>Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }} 👋</h1>
    <p class="redup" style="margin:0">{{ tanggal_id(today(), true) }}</p>
  </div>
</div>

@if (auth()->user()->isAdmin())
  @if ($pendaftarBaru)
    <div class="pesan peringatan" role="status"><x-ikon n="pesan" />
      <div>Ada <b>{{ $pendaftarBaru }} pendaftar baru</b> dari formulir online.
        <div><a class="tombol kecil" href="{{ route('pendaftar.index') }}">Lihat pendaftar</a></div>
      </div>
    </div>
  @endif
  <div class="stat-grid">
    <a class="stat" href="{{ route('siswa.index') }}"><div class="label">Siswa aktif</div><div class="nilai">{{ $siswaAktif }}</div></a>
    <a class="stat {{ $belumBayar ? 'merah' : 'hijau' }}" href="{{ route('spp.index') }}"><div class="label">Belum bayar {{ nama_bulan(now()->month) }}</div><div class="nilai">{{ $belumBayar }} <span class="kecil redup" style="font-weight:500">siswa</span></div></a>
    <a class="stat hijau" href="{{ route('kas.index') }}"><div class="label">Pemasukan bulan ini</div><div class="nilai" style="font-size:1.2rem">{{ rupiah($pemasukan) }}</div></a>
    <a class="stat" href="{{ route('kas.index') }}"><div class="label">Saldo kas</div><div class="nilai" style="font-size:1.2rem">{{ rupiah($saldo) }}</div></a>
  </div>
@endif

<div class="kartu rapat">
  <h2 style="display:flex;justify-content:space-between;align-items:center;padding-bottom:.75rem">
    <span>Kelas hari ini</span>
    <span class="badge biru">{{ $kelasHariIni->count() }} kelas</span>
  </h2>
  @if ($kelasHariIni->isEmpty())
    <div class="kosong">Tidak ada kelas terjadwal hari ini.</div>
  @else
    <ul class="daftar">
      @foreach ($kelasHariIni as $j)
        <li>
          <div class="isi">
            <b>{{ $j->program->nama }}</b>
            <span class="kecil redup"><x-ikon n="jam" /> {{ $j->jam() }} · {{ $j->ruangan?->nama ?? 'Tanpa ruangan' }} · {{ $j->tentor?->name ?? 'Belum ada tentor' }}</span>
          </div>
          <div class="aksi">
            @if (in_array($j->program_id, $sudahAbsen))
              <a class="tombol garis kecil" href="{{ route('absensi.isi', $j->program) }}"><x-ikon n="cek" /> Sudah absen</a>
            @else
              <a class="tombol kecil" href="{{ route('absensi.isi', $j->program) }}">Isi absen</a>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</div>

<h2 style="margin:1.25rem 0 .75rem">Menu</h2>
<div class="menu-ubin">
  @if (auth()->user()->isAdmin())
    <a class="ubin" href="{{ route('siswa.index') }}"><x-ikon n="siswa" /> Data Siswa</a>
  @endif
  <a class="ubin" href="{{ route('jadwal.index') }}"><x-ikon n="jadwal" /> Jadwal</a>
  <a class="ubin" href="{{ route('absensi.index') }}"><x-ikon n="absensi" /> Absensi</a>
  @if (auth()->user()->isAdmin())
    <a class="ubin" href="{{ route('spp.index') }}"><x-ikon n="spp" /> Bayar SPP</a>
    <a class="ubin" href="{{ route('kas.index') }}"><x-ikon n="kas" /> Kas</a>
  @endif
  <a class="ubin" href="{{ route('rapor.index') }}"><x-ikon n="rapor" /> Rapor</a>
</div>
@endsection
