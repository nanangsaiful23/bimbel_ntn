@extends('layouts.app')
@section('judul', 'Kas')
@section('isi')
<div class="kepala-hal">
  <h1>Buku Kas</h1>
  <div class="aksi">
    <a class="tombol" href="{{ route('kas.create', ['jenis' => 'masuk']) }}"><x-ikon n="tambah" /> Uang Masuk</a>
    <a class="tombol bahaya" href="{{ route('kas.create', ['jenis' => 'keluar']) }}"><x-ikon n="kurang" /> Uang Keluar</a>
  </div>
</div>

@include('partials.nav-bulan', ['rute' => 'kas.index'])

<div class="stat-grid">
  <div class="stat"><div class="label">Saldo awal bulan</div><div class="nilai" style="font-size:1.1rem">{{ rupiah($saldoAwal) }}</div></div>
  <div class="stat hijau"><div class="label">Uang masuk</div><div class="nilai" style="font-size:1.1rem">+ {{ rupiah($masuk) }}</div></div>
  <div class="stat merah"><div class="label">Uang keluar</div><div class="nilai" style="font-size:1.1rem">− {{ rupiah($keluar) }}</div></div>
  <div class="stat"><div class="label">Saldo akhir</div><div class="nilai" style="font-size:1.1rem">{{ rupiah($saldoAkhir) }}</div></div>
</div>

<div class="kartu rapat">
  @if ($transaksi->isEmpty())
    <div class="kosong">Belum ada catatan kas di bulan ini.</div>
  @else
    <ul class="daftar">
      @foreach ($transaksi as $t)
        <li>
          <div class="isi">
            <b>{{ $t->keterangan ?: $t->kategori }}</b>
            <span class="kecil redup">{{ tanggal_id($t->tanggal) }} · <span class="badge {{ $t->jenis === 'masuk' ? 'hijau' : 'merah' }}">{{ $t->kategori }}</span>
              @if ($t->dariSpp()) · otomatis dari Bayar SPP @endif</span>
          </div>
          <div class="kanan nowrap">
            <div class="tebal angka" style="color:var({{ $t->jenis === 'masuk' ? '--hijau' : '--merah' }})">{{ $t->jenis === 'masuk' ? '+' : '−' }} {{ rupiah($t->nominal) }}</div>
            <div class="kecil redup angka">saldo {{ rupiah($t->saldo) }}</div>
          </div>
          @unless ($t->dariSpp())
            <a class="tombol-teks" href="{{ route('kas.edit', $t) }}" aria-label="Ubah"><x-ikon n="ubah" /></a>
          @endunless
        </li>
      @endforeach
    </ul>
  @endif
</div>

@if ($perKategori->isNotEmpty())
  <div class="kartu rapat">
    <h2>Ringkasan per kategori</h2>
    <div class="tabel-wrap" style="margin-top:.5rem">
      <table class="tabel">
        <tbody>
          @foreach ($perKategori as $kunci => $jumlah)
            @php [$jenis, $kategori] = explode('|', $kunci, 2); @endphp
            <tr><td>{{ $kategori }} <span class="badge {{ $jenis === 'masuk' ? 'hijau' : 'merah' }}">{{ $jenis }}</span></td><td class="kanan angka">{{ rupiah($jumlah) }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection
