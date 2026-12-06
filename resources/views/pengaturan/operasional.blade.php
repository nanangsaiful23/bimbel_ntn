@extends('layouts.app')
@section('judul', 'Jam & Hari Buka')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal"><h1>Jam & Hari Buka</h1></div>
<form class="kartu" method="post" action="{{ route('pengaturan.update', 'operasional') }}">
  @csrf @method('put')
  <div class="field">
    <span class="label">Hari buka</span>
    <div class="pilihan">
      @foreach (\App\Models\Jadwal::HARI as $no => $nama)
        <label><input type="checkbox" name="hari_buka[]" value="{{ $no }}" @checked(in_array($no, old('hari_buka', $p->hariBuka())))> {{ $nama }}</label>
      @endforeach
    </div>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="jam_buka">Jam buka</label>
      <input id="jam_buka" type="time" name="jam_buka" value="{{ old('jam_buka', substr($p->jam_buka, 0, 5)) }}" required>
    </div>
    <div class="field">
      <label for="jam_tutup">Jam tutup</label>
      <input id="jam_tutup" type="time" name="jam_tutup" value="{{ old('jam_tutup', substr($p->jam_tutup, 0, 5)) }}" required>
    </div>
  </div>
  <p class="redup kecil">Dipakai di tabel jadwal dan rekap pemakaian ruangan (jam penuh/kosong).</p>
  <div class="bilah-bawah"><button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button></div>
</form>
@endsection
