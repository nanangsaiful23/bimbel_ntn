@extends('layouts.app')
@section('judul', 'Rapor')
@section('isi')
<div class="kepala-hal">
  <div>
    <h1>Rapor</h1>
    <p class="redup" style="margin:0">Semester {{ $bimbel->semester }} · Tahun ajaran {{ $bimbel->tahun_ajaran }}</p>
  </div>
  @if (auth()->user()->isAdmin())
    <div class="aksi"><a class="tombol garis" href="{{ route('pengaturan.edit', 'rapor') }}"><x-ikon n="pengaturan" /> Atur template rapor</a></div>
  @endif
</div>

<div class="kartu rapat">
  @if ($programs->isEmpty())
    <div class="kosong">Belum ada kelas{{ auth()->user()->isAdmin() ? '' : ' yang Anda ajar' }}.</div>
  @else
    <ul class="daftar">
      @foreach ($programs as $p)
        @php $isi = $terisi[$p->id] ?? 0; @endphp
        <li>
          <div class="isi">
            <b>{{ $p->nama }}</b>
            <span class="kecil redup">{{ $p->siswas_count }} siswa aktif ·
              <span class="badge {{ $p->siswas_count && $isi >= $p->siswas_count ? 'hijau' : ($isi ? 'kuning' : '') }}">nilai terisi {{ $isi }}/{{ $p->siswas_count }}</span></span>
          </div>
          <div class="aksi">
            <a class="tombol kecil" href="{{ route('rapor.nilai', $p) }}"><x-ikon n="ubah" /> Isi Nilai</a>
            <a class="tombol garis kecil" href="{{ route('rapor.cetak', $p) }}" target="_blank"><x-ikon n="cetak" /> Cetak semua</a>
          </div>
          @if ($p->siswaAktif->isNotEmpty())
            <details class="per-siswa">
              <summary>Cetak per siswa ({{ $p->siswaAktif->count() }})</summary>
              <ul class="daftar">
                @foreach ($p->siswaAktif as $s)
                  <li>
                    <span class="isi">{{ $s->nama }}</span>
                    <a class="tombol garis kecil" href="{{ route('rapor.siswa', $s) }}" target="_blank" aria-label="Cetak rapor {{ $s->nama }}"><x-ikon n="cetak" /> Cetak</a>
                  </li>
                @endforeach
              </ul>
            </details>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</div>
<p class="redup kecil">"Cetak semua" menghasilkan 1 file PDF berisi 1 halaman A4 per siswa. Untuk rapor satu anak saja, buka "Cetak per siswa".</p>
@endsection
