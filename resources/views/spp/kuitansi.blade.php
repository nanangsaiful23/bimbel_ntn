{{-- Kuitansi SPP: dibuka admin (dari menu Bayar SPP) dan orang tua (dari link WA). Bisa dicetak / disimpan PDF. --}}
@php $siswa = $k->siswa(); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0f766e">
  <meta name="robots" content="noindex">
  <title>Kuitansi {{ $k->nomor }} · {{ $bimbel->nama_bimbel }}</title>
  @if ($bimbel->logo)<link rel="icon" href="{{ $bimbel->urlBerkas($bimbel->logo) }}">@endif
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="halaman-kuitansi">
<div class="bilah-kuitansi">
  @if ($admin)
    <a class="tombol garis kecil" href="{{ route('spp.index', ['bulan' => $k->pembayaran->first()->bulan, 'tab' => 'sudah']) }}"><x-ikon n="kiri" /> Bayar SPP</a>
    <a class="tombol wa kecil" href="{{ $k->linkWa() }}" target="_blank" rel="noopener"><x-ikon n="wa" /> Kirim ke WA ortu</a>
  @endif
  <button class="tombol garis kecil" type="button" onclick="window.print()"><x-ikon n="cetak" /> Cetak / Simpan PDF</button>
</div>

<article class="kuitansi">
  <header class="kop">
    @if ($bimbel->logo)<img src="{{ $bimbel->urlBerkas($bimbel->logo) }}" alt="Logo {{ $bimbel->nama_bimbel }}">@endif
    <div>
      <b class="nama">{{ $bimbel->nama_bimbel }}</b>
      @if ($bimbel->alamat)<div>{{ $bimbel->alamat }}</div>@endif
      @if ($bimbel->telepon || $bimbel->email)
        <div>{{ $bimbel->telepon }}@if ($bimbel->telepon && $bimbel->email) · @endif{{ $bimbel->email }}</div>
      @endif
    </div>
  </header>

  <div class="judul">
    <h1>Kuitansi Pembayaran</h1>
    <span>No. <b>{{ $k->nomor }}</b></span>
  </div>

  <dl class="rincian">
    <dt>Tanggal bayar</dt><dd>{{ tanggal_id($k->tanggal(), true) }}</dd>
    <dt>Sudah terima dari</dt><dd>Orang tua/wali <b>{{ $siswa->nama }}</b></dd>
    <dt>Kelas</dt><dd>{{ $siswa->program?->nama ?? '-' }}</dd>
    @if ($k->keterangan())<dt>Keterangan</dt><dd>{{ $k->keterangan() }}</dd>@endif
  </dl>

  <table class="tabel">
    <thead><tr><th>Untuk pembayaran</th><th class="kanan">Jumlah</th></tr></thead>
    <tbody>
      @foreach ($k->pembayaran as $p)
        <tr><td>SPP {{ bulan_label($p->bulan) }}</td><td class="kanan angka nowrap">{{ rupiah($p->nominal) }}</td></tr>
      @endforeach
    </tbody>
    <tfoot><tr><td>Total</td><td class="kanan angka nowrap">{{ rupiah($k->total()) }}</td></tr></tfoot>
  </table>

  <p class="terbilang"><span class="redup">Terbilang:</span> <i>{{ ucfirst(terbilang($k->total())) }} rupiah</i></p>

  <footer class="kaki">
    <div class="cap-lunas" aria-label="Lunas">LUNAS</div>
    <div class="penerima">
      {{ $bimbel->kota ? $bimbel->kota.', ' : '' }}{{ tanggal_id($k->tanggal()) }}<br>Penerima,
      <b>{{ $k->penerima() }}</b>
    </div>
  </footer>
  <p class="catatan-kaki">Kuitansi ini dibuat otomatis oleh sistem {{ $bimbel->nama_bimbel }} dan sah tanpa tanda tangan.</p>
</article>
</body>
</html>
