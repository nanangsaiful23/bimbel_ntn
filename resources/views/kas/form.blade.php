@extends('layouts.app')
@php $masuk = old('jenis', $kas->jenis) === 'masuk'; @endphp
@section('judul', $kas->exists ? 'Ubah Catatan Kas' : ($masuk ? 'Uang Masuk' : 'Uang Keluar'))
@section('isi')
<a class="kembali" href="{{ route('kas.index') }}"><x-ikon n="kiri" /> Kas</a>
<div class="kepala-hal"><h1>{{ $kas->exists ? 'Ubah Catatan Kas' : ($masuk ? 'Catat Uang Masuk' : 'Catat Uang Keluar') }}</h1></div>

<form class="kartu" method="post" action="{{ $kas->exists ? route('kas.update', $kas) : route('kas.store') }}">
  @csrf
  @if ($kas->exists) @method('put') @endif
  <div class="field">
    <span class="label">Jenis</span>
    <div class="pilihan">
      <label><input type="radio" name="jenis" value="masuk" @checked($masuk)> Uang masuk</label>
      <label><input type="radio" name="jenis" value="keluar" @checked(! $masuk)> Uang keluar</label>
    </div>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="nominal">Nominal (Rp) <span class="wajib">*</span></label>
      <input id="nominal" type="number" inputmode="numeric" min="1" step="1" name="nominal" value="{{ old('nominal', $kas->nominal) }}" required data-rupiah autofocus>
    </div>
    <div class="field">
      <label for="tanggal">Tanggal</label>
      <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $kas->tanggal?->format('Y-m-d')) }}" required>
    </div>
  </div>
  <div class="field">
    <label for="kategori">Kategori <span class="wajib">*</span></label>
    <input id="kategori" type="text" name="kategori" list="daftar-kategori" value="{{ old('kategori', $kas->kategori) }}" required maxlength="50" placeholder="Ketik atau pilih…">
    <datalist id="daftar-kategori">
      @foreach (array_unique(array_merge(\App\Models\Kas::KATEGORI_KELUAR, \App\Models\Kas::KATEGORI_MASUK)) as $k)
        @if ($k !== 'SPP')<option value="{{ $k }}">@endif
      @endforeach
    </datalist>
    <div class="bantuan">Pembayaran SPP tidak perlu dicatat di sini — sudah otomatis dari menu Bayar SPP.</div>
  </div>
  <div class="field">
    <label for="keterangan">Keterangan</label>
    <input id="keterangan" type="text" name="keterangan" value="{{ old('keterangan', $kas->keterangan) }}" maxlength="255" placeholder="Mis. Token listrik Desember">
  </div>
  <div class="bilah-bawah">
    <a class="tombol garis" href="{{ route('kas.index') }}">Batal</a>
    <button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button>
  </div>
</form>

@if ($kas->exists)
  <form method="post" action="{{ route('kas.destroy', $kas) }}" data-konfirmasi="Hapus catatan kas ini?">
    @csrf @method('delete')
    <button class="tombol bahaya" type="submit"><x-ikon n="hapus" /> Hapus catatan</button>
  </form>
@endif
@endsection
