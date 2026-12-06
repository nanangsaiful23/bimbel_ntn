@extends('layouts.app')
@section('judul', 'Kelas & SPP')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal"><h1>Kelas & SPP</h1></div>

<form class="kartu" method="post" action="{{ $ubah ? route('pengaturan.program.update', $ubah) : route('pengaturan.program.store') }}">
  @csrf
  @if ($ubah) @method('put') @endif
  <h2>{{ $ubah ? 'Ubah kelas: '.$ubah->nama : 'Tambah kelas/program' }}</h2>
  <div class="dua-kolom">
    <div class="field">
      <label for="nama">Nama kelas</label>
      <input id="nama" type="text" name="nama" value="{{ old('nama', $ubah?->nama) }}" required maxlength="100" placeholder="Mis. Calistung, SD Kelas 4–6">
    </div>
    <div class="field">
      <label for="spp">SPP per bulan (Rp)</label>
      <input id="spp" type="number" inputmode="numeric" min="0" step="1" name="spp" value="{{ old('spp', $ubah?->spp) }}" required data-rupiah>
    </div>
  </div>
  <div style="display:flex;gap:.5rem">
    <button class="tombol" type="submit"><x-ikon n="cek" /> {{ $ubah ? 'Simpan' : 'Tambah' }}</button>
    @if ($ubah)<a class="tombol garis" href="{{ route('pengaturan.program.index') }}">Batal</a>@endif
  </div>
</form>

<div class="kartu rapat">
  <ul class="daftar">
    @forelse ($programs as $p)
      <li>
        <div class="isi"><b>{{ $p->nama }}</b><span class="kecil redup">{{ rupiah($p->spp) }}/bulan · {{ $p->siswas_count }} siswa aktif · {{ $p->jadwals_count }} jadwal</span></div>
        <div class="aksi">
          <a class="tombol garis kecil" href="{{ route('pengaturan.program.edit', $p) }}" aria-label="Ubah"><x-ikon n="ubah" /></a>
          <form method="post" action="{{ route('pengaturan.program.destroy', $p) }}" data-konfirmasi="Hapus kelas {{ $p->nama }}? Jadwal kelas ini ikut terhapus dan siswanya menjadi 'tanpa kelas'.">
            @csrf @method('delete')
            <button class="tombol bahaya kecil" type="submit" aria-label="Hapus"><x-ikon n="hapus" /></button>
          </form>
        </div>
      </li>
    @empty
      <li class="kosong">Belum ada kelas.</li>
    @endforelse
  </ul>
</div>
@endsection
