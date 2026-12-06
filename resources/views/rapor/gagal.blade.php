<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rapor belum bisa dicetak · {{ $bimbel->nama_bimbel }}</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main style="max-width:640px;margin:2rem auto;padding:0 1rem">
  <div class="kartu">
    <h1 style="margin-top:0">Rapor belum bisa dicetak</h1>
    @if (auth()->check() && auth()->user()->isAdmin())
      @if ($kurang)
        <p>Server belum menyalakan ekstensi PHP yang dibutuhkan untuk membuat PDF:
          <b>{{ implode(', ', $kurang) }}</b>{{ $tanpaGd ? ', gd' : '' }}.</p>
      @else
        <p>Terjadi kesalahan saat membuat PDF rapor.</p>
      @endif
      <p><b>Cara memperbaiki di cPanel:</b> buka <i>Select PHP Version</i> › tab <i>Extensions</i>, lalu centang
        <b>dom</b>, <b>mbstring</b>, <b>gd</b>, dan <b>fileinfo</b>. Setelah itu coba cetak lagi.</p>
      <div class="pesan galat"><div><b>Keterangan teknis:</b> {{ $detail }}</div></div>
    @else
      <p>Mohon maaf, rapor sedang tidak bisa dibuat. Silakan hubungi {{ $bimbel->nama_bimbel }}{{ $bimbel->telepon ? ' di '.$bimbel->telepon : '' }}.</p>
    @endif
    @auth
      <a class="tombol garis" href="{{ route('rapor.index') }}">Kembali ke Rapor</a>
    @endauth
  </div>
</main>
</body>
</html>
