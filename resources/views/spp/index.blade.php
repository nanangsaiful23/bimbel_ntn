@extends('layouts.app')
@section('judul', 'Bayar SPP')
@section('isi')
<div class="kepala-hal">
  <h1>Bayar SPP</h1>
  <div class="aksi"><a class="tombol" href="{{ route('spp.create', ['bulan' => $bulan]) }}"><x-ikon n="tambah" /> Catat Pembayaran</a></div>
</div>

@include('partials.nav-bulan', ['rute' => 'spp.index'])

<div class="stat-grid">
  <div class="stat merah"><div class="label">Belum bayar</div><div class="nilai">{{ $belum->count() }} <span class="kecil redup" style="font-weight:500">siswa</span></div></div>
  <div class="stat"><div class="label">Perkiraan tunggakan</div><div class="nilai" style="font-size:1.15rem">{{ rupiah($totalTunggakan) }}</div></div>
  <div class="stat hijau"><div class="label">Sudah bayar</div><div class="nilai">{{ $sudah->count() }} <span class="kecil redup" style="font-weight:500">siswa</span></div></div>
  <div class="stat hijau"><div class="label">SPP diterima</div><div class="nilai" style="font-size:1.15rem">{{ rupiah($totalMasuk) }}</div></div>
</div>

<div class="tab">
  <a href="{{ route('spp.index', ['bulan' => $bulan, 'tab' => 'belum', 'q' => request('q')]) }}" class="{{ $tab === 'belum' ? 'aktif' : '' }}">Belum bayar <span class="badge merah">{{ $belum->count() }}</span></a>
  <a href="{{ route('spp.index', ['bulan' => $bulan, 'tab' => 'sudah', 'q' => request('q')]) }}" class="{{ $tab === 'sudah' ? 'aktif' : '' }}">Sudah bayar <span class="badge hijau">{{ $sudah->count() }}</span></a>
</div>

<form class="filter" method="get">
  <input type="hidden" name="bulan" value="{{ $bulan }}"><input type="hidden" name="tab" value="{{ $tab }}">
  <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa…" aria-label="Cari">
  <button class="tombol garis" type="submit"><x-ikon n="cari" /> Cari</button>
</form>

<div class="kartu rapat">
  @if ($tab === 'belum')
    @if ($belum->isEmpty())
      <div class="kosong">🎉 Semua siswa aktif sudah membayar SPP {{ bulan_label($bulan) }}.</div>
    @else
      <ul class="daftar">
        @foreach ($belum as $s)
          <li>
            <div class="isi">
              <b>{{ $s->nama }}</b>
              <span class="kecil redup">{{ $s->program?->nama ?? 'Tanpa kelas' }} · {{ rupiah($s->nominalSpp()) }}</span>
            </div>
            <div class="aksi">
              <a class="tombol wa kecil" href="{{ $s->link_wa }}" target="_blank" rel="noopener"><x-ikon n="wa" /> Kirim WA tagihan</a>
              <a class="tombol kecil" href="{{ route('spp.create', ['siswa' => $s->id, 'bulan' => $bulan]) }}">Bayar</a>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  @else
    @if ($sudah->isEmpty())
      <div class="kosong">Belum ada pembayaran untuk {{ bulan_label($bulan) }}.</div>
    @else
      <ul class="daftar">
        @foreach ($sudah as $p)
          <li>
            <div class="isi">
              <b>{{ $p->siswa?->nama }}</b>
              <span class="kecil redup">{{ $p->siswa?->program?->nama }} · dibayar {{ tanggal_id($p->tanggal_bayar) }}@if ($p->keterangan) · {{ $p->keterangan }}@endif</span>
            </div>
            <div class="tebal angka nowrap">{{ rupiah($p->nominal) }}</div>
            <div class="aksi">
              <a class="tombol garis kecil" href="{{ route('spp.kuitansi', $p->no_kuitansi) }}"><x-ikon n="cetak" /> Kuitansi</a>
              <form method="post" action="{{ route('spp.destroy', $p) }}" data-konfirmasi="Batalkan pembayaran SPP {{ $p->siswa?->nama }} untuk {{ bulan_label($p->bulan) }}? Catatan di Kas ikut terhapus.">
                @csrf @method('delete')
                <button class="tombol-teks bahaya" type="submit" aria-label="Batalkan"><x-ikon n="hapus" /></button>
              </form>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  @endif
</div>
@endsection
