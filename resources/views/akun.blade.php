@extends('layouts.app')
@section('judul', 'Akun Saya')
@section('isi')
<div class="kepala-hal"><h1>Akun Saya</h1></div>
<form class="kartu" method="post" action="{{ route('akun') }}">
  @csrf @method('put')
  <div class="field"><span class="label">Email login</span><div>{{ $user->email }}</div></div>
  <div class="dua-kolom">
    <div class="field">
      <label for="name">Nama</label>
      <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
    </div>
    <div class="field">
      <label for="no_wa">No. WA</label>
      <input id="no_wa" type="tel" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" maxlength="20">
    </div>
  </div>
  <h2 style="margin-top:.5rem">Ganti kata sandi</h2>
  <p class="redup kecil">Kosongkan jika tidak ingin mengganti.</p>
  <div class="field">
    <label for="password_lama">Kata sandi lama</label>
    <input id="password_lama" type="password" name="password_lama" autocomplete="current-password">
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="password">Kata sandi baru</label>
      <input id="password" type="password" name="password" autocomplete="new-password" minlength="6">
    </div>
    <div class="field">
      <label for="password_confirmation">Ulangi kata sandi baru</label>
      <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
    </div>
  </div>
  <div class="bilah-bawah"><button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button></div>
</form>
@endsection
