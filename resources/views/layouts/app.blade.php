<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0f766e">
  <title>@yield('judul', 'Beranda') · {{ $bimbel->nama_bimbel }}</title>
  @if ($bimbel->logo)<link rel="icon" href="{{ $bimbel->urlBerkas($bimbel->logo) }}">@endif
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php
  $u = auth()->user();
  $menu = [
    ['dashboard', 'Beranda', 'beranda', true],
    ['siswa.index', 'Data Siswa', 'siswa', $u->isAdmin()],
    ['jadwal.index', $u->isAdmin() ? 'Jadwal' : 'Jadwal Saya', 'jadwal', true],
    ['absensi.index', 'Absensi', 'absensi', true],
    ['spp.index', 'Bayar SPP', 'spp', $u->isAdmin()],
    ['kas.index', 'Kas', 'kas', $u->isAdmin()],
    ['rapor.index', 'Rapor', 'rapor', true],
  ];
  $aktif = fn ($rute) => request()->routeIs(\Illuminate\Support\Str::before($rute, '.').'*') ? 'aktif' : '';
@endphp
<header class="topbar">
  <button class="tombol-menu" type="button" data-buka-menu aria-label="Buka menu"><x-ikon n="menu" /></button>
  <a class="merek" href="{{ route('dashboard') }}">
    @if ($bimbel->logo)<img src="{{ $bimbel->urlBerkas($bimbel->logo) }}" alt="">@endif
    <b>{{ $bimbel->nama_bimbel }}</b>
  </a>
</header>

<div class="tirai"></div>
<aside class="menu-samping" aria-label="Menu utama">
  <div class="kepala">
    @if ($bimbel->logo)<img src="{{ $bimbel->urlBerkas($bimbel->logo) }}" alt="">@endif
    <div><b>{{ $bimbel->nama_bimbel }}</b><span class="kecil redup">{{ $bimbel->tagline }}</span></div>
  </div>
  <nav>
    @foreach ($menu as [$rute, $label, $ikon, $tampil])
      @if ($tampil)
        <a href="{{ route($rute) }}" class="{{ $rute === 'dashboard' ? (request()->routeIs('dashboard') ? 'aktif' : '') : $aktif($rute) }}"><x-ikon :n="$ikon" /> {{ $label }}</a>
      @endif
    @endforeach
    <div class="pemisah"></div>
    @if ($u->isAdmin())
      <a href="{{ route('pengaturan.index') }}" class="{{ $aktif('pengaturan.') }}"><x-ikon n="pengaturan" /> Pengaturan</a>
    @endif
    <a href="{{ route('akun') }}" class="{{ request()->routeIs('akun') ? 'aktif' : '' }}"><x-ikon n="pengguna" /> Akun Saya</a>
    <form method="post" action="{{ route('logout') }}">@csrf
      <button type="submit"><x-ikon n="keluar" /> Keluar</button>
    </form>
  </nav>
  <div class="pengguna">Masuk sebagai <b>{{ $u->name }}</b> ({{ $u->isAdmin() ? 'Admin' : 'Tentor' }})</div>
</aside>

<main class="konten">
  @include('partials.pesan')
  @yield('isi')
</main>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
