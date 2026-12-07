@extends('layouts.app')
@section('judul', 'Data Siswa')
@section('isi')
<div class="kepala-hal">
  <h1>Data Siswa</h1>
  <div class="aksi">
    <a class="tombol garis" href="{{ route('pendaftar.index') }}"><x-ikon n="pesan" /> Pendaftar Online
      @if ($jumlahPendaftar)<span class="badge kuning">{{ $jumlahPendaftar }}</span>@endif</a>
    <a class="tombol garis" href="{{ route('siswa.import') }}"><x-ikon n="unggah" /> Import Excel</a>
    <a class="tombol" href="{{ route('siswa.create') }}"><x-ikon n="tambah" /> Tambah Siswa</a>
  </div>
</div>

<div class="tab">
  <a href="{{ route('siswa.index', ['status' => 'aktif'] + request()->only('program', 'q')) }}" class="{{ $status === 'aktif' ? 'aktif' : '' }}">Aktif <span class="badge hijau">{{ $jumlah['aktif'] }}</span></a>
  <a href="{{ route('siswa.index', ['status' => 'keluar'] + request()->only('program', 'q')) }}" class="{{ $status === 'keluar' ? 'aktif' : '' }}">Keluar <span class="badge">{{ $jumlah['keluar'] }}</span></a>
  <a href="{{ route('siswa.index', ['status' => 'semua'] + request()->only('program', 'q')) }}" class="{{ $status === 'semua' ? 'aktif' : '' }}">Semua</a>
</div>

<form class="filter" method="get">
  <input type="hidden" name="status" value="{{ $status }}">
  <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama / no. WA…" aria-label="Cari">
  <select name="program" data-kirim-otomatis aria-label="Kelas">
    <option value="">Semua kelas</option>
    @foreach ($programs as $p)
      <option value="{{ $p->id }}" @selected(request('program') == $p->id)>{{ $p->nama }}</option>
    @endforeach
  </select>
  <button class="tombol garis" type="submit"><x-ikon n="cari" /> Cari</button>
</form>

<div class="kartu rapat">
  @if ($siswas->isEmpty())
    <div class="kosong">Belum ada data siswa{{ request('q') ? ' yang cocok' : '' }}.</div>
  @else
    <ul class="daftar">
      @foreach ($siswas as $s)
        <li>
          <a class="isi baris" href="{{ route('siswa.edit', $s) }}">
            <b>{{ $s->nama }} @if ($s->status === 'keluar')<span class="badge">Keluar</span>@endif</b>
            <span class="kecil redup">{{ $s->program?->nama ?? 'Belum ada kelas' }} · {{ $s->no_wa_ortu }}
              @if ($s->tanggal_masuk) · masuk {{ tanggal_id($s->tanggal_masuk) }}@endif</span>
          </a>
          <div class="aksi">
            <a class="tombol garis kecil" href="https://wa.me/{{ wa_nomor($s->no_wa_ortu) }}" target="_blank" rel="noopener" aria-label="Chat WA ortu {{ $s->nama }}"><x-ikon n="wa" /></a>
            <a class="tombol garis kecil" href="{{ route('siswa.edit', $s) }}" aria-label="Ubah {{ $s->nama }}"><x-ikon n="ubah" /></a>
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</div>
<p class="redup kecil">{{ $siswas->count() }} siswa ditampilkan.</p>
@endsection
