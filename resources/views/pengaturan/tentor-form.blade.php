@extends('layouts.app')
@section('judul', $user->exists ? 'Ubah Tentor' : 'Tambah Tentor')
@section('isi')
<a class="kembali" href="{{ route('pengaturan.tentor.index') }}"><x-ikon n="kiri" /> Tentor & Akun</a>
<div class="kepala-hal"><h1>{{ $user->exists ? 'Ubah: '.$user->name : 'Tambah Tentor' }}</h1></div>
<form class="kartu" method="post" action="{{ $user->exists ? route('pengaturan.tentor.update', $user) : route('pengaturan.tentor.store') }}">
  @csrf
  @if ($user->exists) @method('put') @endif
  <div class="dua-kolom">
    <div class="field">
      <label for="name">Nama <span class="wajib">*</span></label>
      <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
    </div>
    <div class="field">
      <label for="no_wa">No. WA</label>
      <input id="no_wa" type="tel" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" maxlength="20">
    </div>
  </div>
  <div class="field">
    <span class="label">Hak akses</span>
    <div class="pilihan">
      <label><input type="radio" name="role" value="tentor" @checked(old('role', $user->role) === 'tentor')> Tentor <span class="kecil redup">(jadwal, absensi, nilai)</span></label>
      <label><input type="radio" name="role" value="admin" @checked(old('role', $user->role) === 'admin')> Admin <span class="kecil redup">(semua menu)</span></label>
    </div>
  </div>

  <h2 style="margin-top:.5rem">Akun login (opsional)</h2>
  <p class="redup kecil">Kosongkan email jika tentor tidak perlu masuk ke aplikasi.</p>
  <div class="dua-kolom">
    <div class="field">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="100" autocomplete="off">
    </div>
    <div class="field">
      <label for="password">{{ $user->password ? 'Kata sandi baru' : 'Kata sandi' }}</label>
      <input id="password" type="password" name="password" autocomplete="new-password" minlength="6">
      @if ($user->password)<div class="bantuan">Kosongkan jika tidak ingin mengganti.</div>@endif
    </div>
  </div>
  <label class="centang field"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $user->aktif))> Aktif (muncul di pilihan jadwal & bisa masuk)</label>

  <div class="bilah-bawah">
    <a class="tombol garis" href="{{ route('pengaturan.tentor.index') }}">Batal</a>
    <button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button>
  </div>
</form>
@if ($user->exists && ! $user->is(auth()->user()))
  <form method="post" action="{{ route('pengaturan.tentor.destroy', $user) }}" data-konfirmasi="Hapus {{ $user->name }}? Jadwalnya akan menjadi 'tanpa tentor'. Jika hanya berhenti mengajar, cukup hilangkan centang Aktif.">
    @csrf @method('delete')
    <button class="tombol bahaya" type="submit"><x-ikon n="hapus" /> Hapus</button>
  </form>
@endif
@endsection
