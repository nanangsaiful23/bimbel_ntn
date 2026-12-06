<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0f766e">
  <title>Masuk · {{ $bimbel->nama_bimbel }}</title>
  @if ($bimbel->logo)<link rel="icon" href="{{ $bimbel->urlBerkas($bimbel->logo) }}">@endif
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="halaman-masuk">
  <div class="kotak-masuk">
    <div class="merek">
      @if ($bimbel->logo)<img src="{{ $bimbel->urlBerkas($bimbel->logo) }}" alt="Logo {{ $bimbel->nama_bimbel }}">@endif
      <h1>{{ $bimbel->nama_bimbel }}</h1>
      @if ($bimbel->tagline)<p class="redup">{{ $bimbel->tagline }}</p>@endif
    </div>
    <form class="kartu" method="post" action="{{ route('login') }}">
      @csrf
      @include('partials.pesan')
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
      </div>
      <label class="centang field"><input type="checkbox" name="ingat" value="1" checked> Tetap masuk di HP ini</label>
      <button class="tombol blok besar" type="submit">Masuk</button>
    </form>
  </div>
</div>
</body>
</html>
