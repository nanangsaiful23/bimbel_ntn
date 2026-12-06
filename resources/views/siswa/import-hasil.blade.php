@extends('layouts.app')
@section('judul', 'Hasil Import')
@section('isi')
<div class="kepala-hal"><h1>Hasil Import</h1></div>
<div class="pesan {{ $masuk ? 'sukses' : 'peringatan' }}"><x-ikon n="{{ $masuk ? 'cek' : 'awas' }}" />
  <div><b>{{ $masuk }} siswa</b> berhasil ditambahkan.
    @if ($lewati) {{ count($lewati) }} baris dilewati. @endif</div>
</div>
@if ($programBaru)
  <div class="pesan peringatan"><x-ikon n="awas" />
    <div>Kelas baru dibuat: <b>{{ implode(', ', $programBaru) }}</b>. Jangan lupa atur nominal SPP-nya di
      <a href="{{ route('pengaturan.program.index') }}">Pengaturan › Kelas & SPP</a>.</div>
  </div>
@endif
@if ($lewati)
  <div class="kartu">
    <h2>Baris yang dilewati</h2>
    <ul class="kecil">@foreach ($lewati as $l)<li>{{ $l }}</li>@endforeach</ul>
  </div>
@endif
<div class="aksi" style="display:flex;gap:.5rem">
  <a class="tombol" href="{{ route('siswa.index') }}">Lihat Data Siswa</a>
  <a class="tombol garis" href="{{ route('siswa.import') }}">Import file lain</a>
</div>
@endsection
