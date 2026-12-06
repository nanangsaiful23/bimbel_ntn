@extends('layouts.app')
@section('judul', 'Tentor & Akun')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal">
  <h1>Tentor & Akun</h1>
  <div class="aksi"><a class="tombol" href="{{ route('pengaturan.tentor.create') }}"><x-ikon n="tambah" /> Tambah Tentor</a></div>
</div>
<div class="kartu rapat">
  <ul class="daftar">
    @foreach ($users as $u)
      <li>
        <a class="isi baris" href="{{ route('pengaturan.tentor.edit', $u) }}">
          <b>{{ $u->name }}
            @if ($u->isAdmin())<span class="badge biru">Admin</span>@endif
            @unless ($u->aktif)<span class="badge">Nonaktif</span>@endunless
          </b>
          <span class="kecil redup">{{ $u->jadwals_count }} jadwal · {{ $u->email ? 'bisa masuk: '.$u->email : 'tanpa akun login' }}</span>
        </a>
        <a class="tombol garis kecil" href="{{ route('pengaturan.tentor.edit', $u) }}" aria-label="Ubah"><x-ikon n="ubah" /></a>
      </li>
    @endforeach
  </ul>
</div>
@endsection
