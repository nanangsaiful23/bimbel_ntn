@extends('layouts.app')
@section('judul', 'Pendaftar Baru')
@section('isi')
<a class="kembali" href="{{ route('siswa.index') }}"><x-ikon n="kiri" /> Data Siswa</a>
<div class="kepala-hal"><h1>Pendaftar Baru</h1></div>

@php
  $linkDaftar = route('daftar');
  $pesanBagikan = "Formulir pendaftaran {$bimbel->nama_bimbel}. Silakan isi data anak lewat link berikut:\n{$linkDaftar}";
@endphp
<div class="kartu">
  <h2>Link formulir pendaftaran</h2>
  <p class="redup kecil">Kirim link ini ke calon orang tua siswa. Data yang mereka isi akan muncul di bawah, tidak perlu diketik ulang.</p>
  <input class="kotak-link" type="text" value="{{ $linkDaftar }}" readonly aria-label="Link formulir pendaftaran" data-link-daftar>
  <div class="pilihan" style="margin-top:.6rem">
    <button class="tombol garis" type="button" data-salin="[data-link-daftar]"><x-ikon n="buku" /> <span>Salin link</span></button>
    <a class="tombol wa" href="https://wa.me/?text={{ rawurlencode($pesanBagikan) }}" target="_blank" rel="noopener"><x-ikon n="wa" /> Bagikan ke WA</a>
    <a class="tombol garis" href="{{ $linkDaftar }}" target="_blank" rel="noopener"><x-ikon n="kanan" /> Lihat formulir</a>
  </div>
</div>

<div class="kartu rapat">
  <h2 style="padding-bottom:.75rem">Menunggu diproses <span class="badge {{ $pendaftars->isEmpty() ? '' : 'kuning' }}">{{ $pendaftars->count() }}</span></h2>
  @if ($pendaftars->isEmpty())
    <div class="kosong">Belum ada pendaftar baru.</div>
  @else
    <ul class="daftar">
      @foreach ($pendaftars as $p)
        <li>
          <a class="isi baris" href="{{ route('pendaftar.show', $p) }}">
            <b>{{ $p->nama }}</b>
            <span class="kecil redup">{{ $p->program?->nama ?? 'Kelas belum dipilih' }} · {{ $p->no_wa_ortu }} · daftar {{ $p->created_at->diffForHumans() }}</span>
          </a>
          <div class="aksi">
            <a class="tombol garis kecil" href="https://wa.me/{{ wa_nomor($p->no_wa_ortu) }}" target="_blank" rel="noopener" aria-label="Chat WA ortu {{ $p->nama }}"><x-ikon n="wa" /></a>
            <a class="tombol kecil" href="{{ route('pendaftar.show', $p) }}">Proses</a>
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</div>
@endsection
