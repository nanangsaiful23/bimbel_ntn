@extends('layouts.app')
@section('judul', 'Absensi')
@section('isi')
<div class="kepala-hal"><h1>Absensi</h1></div>

<form class="nav-bulan" method="get">
  <a class="tombol garis" href="{{ route('absensi.index', ['tanggal' => $tanggal->copy()->subDay()->toDateString()]) }}" aria-label="Hari sebelumnya"><x-ikon n="kiri" /></a>
  <div style="flex:1"><input type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" max="{{ today()->toDateString() }}" data-kirim-otomatis aria-label="Tanggal"></div>
  @if ($tanggal->lt(today()))
    <a class="tombol garis" href="{{ route('absensi.index', ['tanggal' => $tanggal->copy()->addDay()->toDateString()]) }}" aria-label="Hari berikutnya"><x-ikon n="kanan" /></a>
  @endif
</form>
<p class="redup" style="margin-top:-.5rem"><b>{{ tanggal_id($tanggal, true) }}</b>{{ $tanggal->isToday() ? ' (hari ini)' : '' }}</p>

<div class="kartu rapat">
  <h2 style="padding-bottom:.75rem">Kelas {{ $tanggal->isToday() ? 'hari ini' : 'hari itu' }}</h2>
  @if ($kelas->isEmpty())
    <div class="kosong">Tidak ada kelas terjadwal pada hari {{ \App\Models\Jadwal::HARI[$tanggal->dayOfWeekIso] }}.</div>
  @else
    <ul class="daftar">
      @foreach ($kelas as $j)
        @php $r = $rekap[$j->program_id] ?? null; $m = $materi[$j->program_id] ?? null; @endphp
        <li>
          <div class="isi">
            <b>{{ $j->program->nama }}</b>
            <span class="kecil redup">{{ $j->jam() }} · {{ $j->ruangan?->nama ?? '-' }} · {{ $j->tentor?->name ?? '-' }} · {{ $j->program->siswas_count }} siswa</span>
            @if ($r)
              <span class="kecil"><span class="badge hijau">{{ $r['hadir'] ?? 0 }} hadir</span> <span class="badge kuning">{{ $r['izin'] ?? 0 }} izin</span> <span class="badge merah">{{ $r['alpa'] ?? 0 }} alpa</span></span>
            @endif
            @if ($m)
              <span class="materi-ringkas kecil"><x-ikon n="buku" /> {{ \Illuminate\Support\Str::limit($m->isi, 90) }}</span>
            @elseif ($r)
              <span class="kecil redup"><x-ikon n="buku" /> Materi belum diisi</span>
            @endif
          </div>
          <div class="aksi">
            @if ($m)
              <a class="tombol wa kecil" href="{{ $m->linkWa() }}" target="_blank" rel="noopener" aria-label="Kirim info materi {{ $j->program->nama }} ke grup WA ortu"><x-ikon n="wa" /> Info materi</a>
            @endif
            <a class="tombol {{ $r ? 'garis' : '' }}" href="{{ route('absensi.isi', [$j->program, 'tanggal' => $tanggal->toDateString()]) }}">{{ $r ? 'Ubah' : 'Isi Absen' }}</a>
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</div>

@if ($kelasLain->isNotEmpty())
  <form class="kartu" method="get" onsubmit="if(this.program.value){location.href=this.program.value+'?tanggal={{ $tanggal->toDateString() }}';}return false;">
    <h2>Kelas lain (di luar jadwal)</h2>
    <div class="filter" style="margin:0">
      <select name="program" aria-label="Kelas lain">
        <option value="">— Pilih kelas —</option>
        @foreach ($kelasLain as $p)<option value="{{ route('absensi.isi', $p) }}">{{ $p->nama }}</option>@endforeach
      </select>
      <button class="tombol garis" type="submit">Buka</button>
    </div>
  </form>
@endif

<div class="kartu">
  <h2>Rekap bulanan</h2>
  <div class="pilihan">
    @foreach ($kelas->pluck('program')->merge($kelasLain)->sortBy('nama') as $p)
      <a class="tombol garis kecil" href="{{ route('absensi.rekap', $p) }}">{{ $p->nama }}</a>
    @endforeach
  </div>
</div>
@endsection
