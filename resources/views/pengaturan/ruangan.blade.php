@extends('layouts.app')
@section('judul', 'Ruangan')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal"><h1>Ruangan</h1></div>

<form class="kartu" method="post" action="{{ $ubah ? route('pengaturan.ruangan.update', $ubah) : route('pengaturan.ruangan.store') }}">
  @csrf
  @if ($ubah) @method('put') @endif
  <div class="field">
    <label for="nama">{{ $ubah ? 'Ubah nama ruangan' : 'Tambah ruangan' }}</label>
    <input id="nama" type="text" name="nama" value="{{ old('nama', $ubah?->nama) }}" required maxlength="100" placeholder="Mis. Ruang 1">
  </div>
  <div style="display:flex;gap:.5rem">
    <button class="tombol" type="submit"><x-ikon n="cek" /> {{ $ubah ? 'Simpan' : 'Tambah' }}</button>
    @if ($ubah)<a class="tombol garis" href="{{ route('pengaturan.ruangan.index') }}">Batal</a>@endif
  </div>
</form>

<div class="kartu rapat">
  <ul class="daftar">
    @forelse ($ruangans as $r)
      <li>
        <div class="isi"><b>{{ $r->nama }}</b><span class="kecil redup">{{ $r->jadwals_count }} jadwal</span></div>
        <div class="aksi">
          <a class="tombol garis kecil" href="{{ route('pengaturan.ruangan.edit', $r) }}" aria-label="Ubah"><x-ikon n="ubah" /></a>
          <form method="post" action="{{ route('pengaturan.ruangan.destroy', $r) }}" data-konfirmasi="Hapus {{ $r->nama }}? Jadwal di ruangan ini menjadi 'tanpa ruangan'.">
            @csrf @method('delete')
            <button class="tombol bahaya kecil" type="submit" aria-label="Hapus"><x-ikon n="hapus" /></button>
          </form>
        </div>
      </li>
    @empty
      <li class="kosong">Belum ada ruangan.</li>
    @endforelse
  </ul>
</div>
@endsection
