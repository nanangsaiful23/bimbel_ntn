@extends('layouts.app')
@section('judul', 'Nilai '.$program->nama)
@section('isi')
<a class="kembali" href="{{ route('rapor.index') }}"><x-ikon n="kiri" /> Rapor</a>
<div class="kepala-hal">
  <div>
    <h1>Nilai Rapor · {{ $program->nama }}</h1>
    <p class="redup" style="margin:0">Semester {{ $bimbel->semester }} · {{ $bimbel->tahun_ajaran }} · nilai 0–100</p>
  </div>
  <div class="aksi"><a class="tombol garis" href="{{ route('rapor.cetak', $program) }}" target="_blank"><x-ikon n="cetak" /> Cetak semua rapor kelas ini</a></div>
</div>

@if ($siswas->isEmpty())
  <div class="kartu kosong">Belum ada siswa aktif di kelas ini.</div>
@elseif (! $kolom)
  <div class="kartu kosong">Kolom nilai belum diatur. Admin dapat mengaturnya di Pengaturan › Rapor.</div>
@else
  <form method="post" action="{{ route('rapor.simpan', $program) }}">
    @csrf
    <div class="kartu rapat">
      <div class="tabel-wrap">
        <table class="tabel tabel-nilai">
          <thead>
            <tr>
              <th class="lengket">Nama</th>
              @foreach ($kolom as $k)<th class="tengah" style="white-space:normal;min-width:80px">{{ $k }}</th>@endforeach
              <th>Catatan tentor</th>
              <th>Rapor</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($siswas as $s)
              @php $r = $rapor[$s->id] ?? null; @endphp
              <tr>
                <td class="lengket tebal">{{ $s->nama }}</td>
                @foreach ($kolom as $i => $k)
                  <td class="tengah">
                    <input type="number" inputmode="numeric" min="0" max="100" step="1" aria-label="{{ $k }} {{ $s->nama }}"
                           name="nilai[{{ $s->id }}][{{ $i }}]" value="{{ old("nilai.$s->id.$i", $r?->nilai[$k] ?? '') }}">
                  </td>
                @endforeach
                <td><textarea name="catatan[{{ $s->id }}]" maxlength="500" aria-label="Catatan {{ $s->nama }}" placeholder="Perkembangan, saran untuk orang tua…">{{ old("catatan.$s->id", $r?->catatan) }}</textarea></td>
                <td class="nowrap">
                  <a class="tombol garis kecil" href="{{ route('rapor.siswa', $s) }}" target="_blank" aria-label="Cetak rapor {{ $s->nama }}"><x-ikon n="cetak" /> Cetak</a>
                  <a class="tombol wa kecil" href="{{ $linkWa[$s->id] }}" target="_blank" rel="noopener" aria-label="Kirim rapor {{ $s->nama }} ke WA"><x-ikon n="wa" /></a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    <p class="redup kecil">Tombol WA mengirim link unduhan rapor PDF ke orang tua (link hanya bisa dibuka jika aplikasi sudah online/di-hosting). Simpan nilai dulu sebelum mengirim.</p>
    <div class="bilah-bawah">
      <button class="tombol besar" type="submit"><x-ikon n="cek" /> Simpan Nilai</button>
    </div>
  </form>
@endif
@endsection
