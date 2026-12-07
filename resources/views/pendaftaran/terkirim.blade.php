@extends('layouts.publik')
@section('judul', 'Pendaftaran Terkirim')
@section('isi')
<div class="kartu tengah">
  <div class="lingkar-sukses"><x-ikon n="cek" /></div>
  <h2>Terima kasih!</h2>
  <p>Pendaftaran <b>{{ $nama }}</b> sudah kami terima.<br>
    Admin {{ $bimbel->nama_bimbel }} akan segera menghubungi Bapak/Ibu lewat WhatsApp.</p>
  @if ($bimbel->telepon)
    <a class="tombol wa blok" href="{{ wa_link($bimbel->telepon, "Halo {$bimbel->nama_bimbel}, saya sudah mengisi formulir pendaftaran untuk {$nama}.") }}" target="_blank" rel="noopener">
      <x-ikon n="wa" /> Kabari admin lewat WhatsApp
    </a>
  @endif
  <p style="margin:1rem 0 0"><a class="kecil" href="{{ route('daftar') }}">Daftarkan anak lain</a></p>
</div>
@endsection
