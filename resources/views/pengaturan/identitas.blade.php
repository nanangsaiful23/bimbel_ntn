@extends('layouts.app')
@section('judul', 'Identitas Bimbel')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal"><h1>Identitas Bimbel</h1></div>
<form class="kartu" method="post" enctype="multipart/form-data" action="{{ route('pengaturan.update', 'identitas') }}">
  @csrf @method('put')
  <div class="field">
    <label for="nama_bimbel">Nama bimbel <span class="wajib">*</span></label>
    <input id="nama_bimbel" type="text" name="nama_bimbel" value="{{ old('nama_bimbel', $p->nama_bimbel) }}" required maxlength="100">
  </div>
  <div class="field">
    <label for="tagline">Tagline / motto</label>
    <input id="tagline" type="text" name="tagline" value="{{ old('tagline', $p->tagline) }}" maxlength="150">
  </div>
  <div class="field">
    <label for="alamat">Alamat</label>
    <textarea id="alamat" name="alamat" maxlength="300" style="min-height:72px">{{ old('alamat', $p->alamat) }}</textarea>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="telepon">No. telepon / WA</label>
      <input id="telepon" type="tel" name="telepon" value="{{ old('telepon', $p->telepon) }}" maxlength="30">
    </div>
    <div class="field">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" value="{{ old('email', $p->email) }}" maxlength="100">
    </div>
  </div>
  @include('pengaturan._gambar', ['field' => 'logo', 'label' => 'Logo', 'nilai' => $p->logo, 'bantuan' => 'PNG/JPG maks. 2 MB. Sebaiknya persegi dengan latar putih/transparan.'])
  <div class="bilah-bawah"><button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button></div>
</form>
@endsection
