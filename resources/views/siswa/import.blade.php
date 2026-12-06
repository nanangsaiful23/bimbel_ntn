@extends('layouts.app')
@section('judul', 'Import Siswa')
@section('isi')
<a class="kembali" href="{{ route('siswa.index') }}"><x-ikon n="kiri" /> Data Siswa</a>
<div class="kepala-hal"><h1>Import Data Siswa dari Excel</h1></div>

<div class="kartu">
  <h2>1. Siapkan file Excel</h2>
  <p>Baris pertama berisi judul kolom. Urutan kolom bebas, yang wajib hanya <b>Nama</b> dan <b>No WA Ortu</b>.</p>
  <div class="tabel-wrap" style="margin-bottom:1rem">
    <table class="tabel">
      <thead><tr><th>Nama</th><th>Kelas</th><th>No WA Ortu</th><th>Tanggal Masuk</th><th>Status</th></tr></thead>
      <tbody><tr><td>Aisyah Putri</td><td>Calistung</td><td>081234567890</td><td>15/07/2025</td><td>aktif</td></tr></tbody>
    </table>
  </div>
  <ul class="kecil redup" style="padding-left:1.1rem">
    <li>Nama kelas yang belum ada akan dibuat otomatis (nominal SPP-nya bisa diatur di Pengaturan).</li>
    <li>Siswa dengan nama dan no. WA yang sama dengan data yang sudah ada akan dilewati.</li>
    <li>Kolom Status: isi "keluar" untuk siswa yang sudah berhenti; selain itu dianggap aktif.</li>
  </ul>
  <a class="tombol garis" href="{{ route('siswa.contoh') }}"><x-ikon n="unduh" /> Unduh contoh file Excel</a>
</div>

<form class="kartu" method="post" enctype="multipart/form-data" action="{{ route('siswa.import') }}">
  @csrf
  <h2>2. Unggah file</h2>
  <div class="field">
    <label for="berkas">File Excel (.xlsx, .xls) atau .csv</label>
    <input id="berkas" type="file" name="berkas" accept=".xlsx,.xls,.csv" required>
  </div>
  <button class="tombol blok besar" type="submit"><x-ikon n="unggah" /> Import Sekarang</button>
</form>
@endsection
