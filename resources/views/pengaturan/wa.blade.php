@extends('layouts.app')
@section('judul', 'Pesan WA Tagihan')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal"><h1>Template Pesan WA Tagihan</h1></div>
@php
  $contoh = ['nama_siswa' => 'Aisyah Putri', 'bulan' => bulan_label(now()->format('Y-m')), 'nominal' => rupiah(150000), 'nama_bimbel' => $p->nama_bimbel];
@endphp
<form class="kartu" method="post" action="{{ route('pengaturan.update', 'wa') }}">
  @csrf @method('put')
  <div class="field">
    <span class="label">Ketuk untuk menyisipkan data otomatis:</span>
    @foreach (array_keys($contoh) as $v)<button type="button" class="chip-var" data-sisip="{{ '{'.$v.'}' }}">{{ '{'.$v.'}' }}</button>@endforeach
  </div>
  <div class="field">
    <label for="template_wa">Isi pesan</label>
    <textarea id="template_wa" name="template_wa" rows="9" maxlength="1000" required data-template-wa data-contoh='@json($contoh)'>{{ old('template_wa', $p->template_wa) }}</textarea>
    <div class="bantuan">Tulis *teks* untuk huruf tebal di WhatsApp.</div>
  </div>
  <div class="field">
    <span class="label">Contoh hasil pesan:</span>
    <div class="gelembung-wa" data-pratinjau-wa></div>
  </div>
  <div class="bilah-bawah"><button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button></div>
</form>
@endsection
