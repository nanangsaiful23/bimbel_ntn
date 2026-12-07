<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0f766e">
  <title>@yield('judul') · {{ $bimbel->nama_bimbel }}</title>
  @if ($bimbel->logo)<link rel="icon" href="{{ $bimbel->urlBerkas($bimbel->logo) }}">@endif
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="halaman-masuk halaman-publik">
  <div class="kotak-masuk kotak-publik">
    <div class="merek">
      @if ($bimbel->logo)<img src="{{ $bimbel->urlBerkas($bimbel->logo) }}" alt="Logo {{ $bimbel->nama_bimbel }}">@endif
      <h1>{{ $bimbel->nama_bimbel }}</h1>
      @if ($bimbel->tagline)<p class="redup">{{ $bimbel->tagline }}</p>@endif
    </div>
    @yield('isi')
    @if ($bimbel->alamat || $bimbel->telepon)
      <p class="redup kecil tengah">
        {{ $bimbel->alamat }}@if ($bimbel->alamat && $bimbel->telepon) · @endif{{ $bimbel->telepon }}
      </p>
    @endif
  </div>
</div>
</body>
</html>
