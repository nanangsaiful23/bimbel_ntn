@extends('layouts.app')
@section('judul', 'Absensi '.$program->nama)
@section('isi')
<a class="kembali" href="{{ route('absensi.index', ['tanggal' => $tanggal->toDateString()]) }}"><x-ikon n="kiri" /> Absensi</a>
<div class="kepala-hal">
  <div>
    <h1>{{ $program->nama }}</h1>
    <p class="redup" style="margin:0">{{ tanggal_id($tanggal, true) }}
      @if ($jadwal) · {{ $jadwal->jam() }} · {{ $jadwal->ruangan?->nama }} · {{ $jadwal->tentor?->name }}@endif</p>
  </div>
  <div class="aksi"><a class="tombol garis kecil" href="{{ route('absensi.rekap', [$program, 'bulan' => $tanggal->format('Y-m')]) }}">Rekap bulan ini</a></div>
</div>

@if ($siswas->isEmpty())
  <div class="kartu kosong">Belum ada siswa aktif di kelas ini.</div>
@else
  <form method="post" action="{{ route('absensi.simpan', $program) }}">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
    <div class="pesan sukses" style="margin-bottom:.75rem"><x-ikon n="cek" />
      <div>Centang siswa yang <b>hadir</b>. Yang tidak dicentang dicatat <b>alpa</b>, kecuali ditandai <b>izin</b>.</div>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
      <button type="button" class="tombol garis kecil" data-centang-semua><x-ikon n="cek" /> Centang semua</button>
      <span class="kecil tebal" data-hitung-absen></span>
    </div>
    <div class="kartu rapat">
      @foreach ($siswas as $s)
        @php $st = $status[$s->id] ?? null; @endphp
        <div class="absen-siswa">
          <input type="hidden" name="siswa[]" value="{{ $s->id }}">
          <label class="hadir">
            <input type="checkbox" id="hadir-{{ $s->id }}" name="hadir[{{ $s->id }}]" value="{{ $s->id }}" data-hadir @checked($st === 'hadir')>
            <span>{{ $s->nama }}</span>
          </label>
          <label class="izin">
            <input type="checkbox" id="izin-{{ $s->id }}" name="izin[{{ $s->id }}]" value="{{ $s->id }}" data-izin @checked($st === 'izin')> Izin
          </label>
        </div>
      @endforeach
    </div>

    <div class="kartu">
      <div class="field" style="margin:0">
        <label for="materi"><x-ikon n="buku" /> Materi yang sudah disampaikan</label>
        @if ($materiLalu)
          <div class="materi-lalu kecil"><span class="redup">Pertemuan lalu ({{ tanggal_id($materiLalu->tanggal, true) }}):</span> {{ $materiLalu->isi }}</div>
        @endif
        <textarea id="materi" name="materi" maxlength="1000" rows="3"
          placeholder="Contoh: Perkalian 6–10, sampai hal. 24. PR latihan hal. 25.">{{ old('materi', $materi?->isi) }}</textarea>
        <div class="bantuan">Isi setelah sesi selesai: sampai bab/halaman berapa. Setelah disimpan, bisa langsung dikirim ke grup WA orang tua.</div>
      </div>
      @if ($materi)
        <a class="tombol wa kecil" style="margin-top:.75rem" href="{{ $materi->linkWa() }}" target="_blank" rel="noopener"><x-ikon n="wa" /> Kirim info materi ke grup WA ortu</a>
      @endif
    </div>

    <div class="bilah-bawah">
      <button class="tombol besar" type="submit"><x-ikon n="cek" /> Simpan Absensi</button>
    </div>
  </form>
@endif
@endsection
