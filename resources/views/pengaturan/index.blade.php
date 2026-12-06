@extends('layouts.app')
@section('judul', 'Pengaturan')
@section('isi')
<div class="kepala-hal"><h1>Pengaturan Bimbel</h1></div>
<p class="redup">Semua nama, logo, dan teks yang tampil di aplikasi & rapor diatur di sini.</p>
@php
  $menu = [
    ['pengaturan.edit', 'identitas', 'rumah', 'Identitas Bimbel', 'Nama, logo, alamat, telepon, email, tagline'],
    ['pengaturan.program.index', null, 'buku', 'Kelas & SPP', 'Daftar kelas/program dan nominal SPP per bulan'],
    ['pengaturan.ruangan.index', null, 'pintu', 'Ruangan', 'Daftar ruangan belajar'],
    ['pengaturan.tentor.index', null, 'siswa', 'Tentor & Akun', 'Daftar tentor dan akun untuk masuk aplikasi'],
    ['pengaturan.edit', 'rapor', 'rapor', 'Rapor', 'Kop, kolom nilai, tanda tangan, tahun ajaran & semester'],
    ['pengaturan.edit', 'wa', 'pesan', 'Pesan WA Tagihan', 'Template pesan tagihan SPP'],
    ['pengaturan.edit', 'operasional', 'jam', 'Jam & Hari Buka', 'Dipakai untuk rekap pemakaian ruangan'],
  ];
@endphp
<div class="kartu rapat menu-pengaturan">
  <ul class="daftar">
    @foreach ($menu as [$rute, $param, $ikon, $judul, $ket])
      <li style="padding:0">
        <a class="baris" href="{{ $param ? route($rute, $param) : route($rute) }}" style="display:flex;gap:.9rem;align-items:center;padding:.9rem 1rem;width:100%">
          <span class="ikon-kotak"><x-ikon :n="$ikon" /></span>
          <span class="isi"><b>{{ $judul }}</b><span class="kecil redup">{{ $ket }}</span></span>
          <x-ikon n="kanan" class="ikon redup" />
        </a>
      </li>
    @endforeach
  </ul>
</div>
@endsection
