<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rapor</title>
<style>
  /* Layout terkunci untuk A4 portrait. Ukuran huruf & tinggi kotak tetap agar selalu 1 halaman. */
  @page { size: A4 portrait; margin: 16mm 16mm 14mm 16mm; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #111; margin: 0; }
  .halaman { page-break-after: always; height: 266mm; position: relative; overflow: hidden; }
  .halaman:last-child { page-break-after: auto; }
  .kop { width: 100%; border-collapse: collapse; }
  .kop td { vertical-align: middle; }
  .kop .logo { width: 22mm; }
  .kop .logo img { max-width: 20mm; max-height: 20mm; }
  .kop .nama { font-size: 16pt; font-weight: bold; text-transform: uppercase; letter-spacing: .5pt; }
  .kop .tagline { font-size: 9.5pt; font-style: italic; }
  .kop .kontak { font-size: 8.5pt; color: #333; }
  .garis-kop { border-top: 2.2pt solid #111; border-bottom: .8pt solid #111; height: 2.5pt; margin: 3mm 0 5mm; }
  h1 { text-align: center; font-size: 13pt; margin: 0 0 1mm; text-transform: uppercase; }
  .sub { text-align: center; font-size: 10pt; margin-bottom: 5mm; }
  table.identitas { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  table.identitas td { padding: 1mm 0; }
  table.identitas td.l { width: 32mm; }
  table.nilai { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  table.nilai th, table.nilai td { border: .6pt solid #333; padding: 1.6mm 2.2mm; }
  table.nilai th { background: #e9ecea; font-size: 9pt; }
  table.nilai td.c { text-align: center; }
  .judul-bagian { font-weight: bold; margin: 0 0 1.5mm; font-size: 10pt; }
  table.hadir { border-collapse: collapse; margin-bottom: 4mm; }
  table.hadir td { border: .6pt solid #333; padding: 1.4mm 4mm; }
  .catatan { border: .6pt solid #333; height: 30mm; padding: 2.5mm 3mm; font-size: 9.5pt; line-height: 1.45; overflow: hidden; }
  /* Tanda tangan dipaku dari ATAS (top), bukan bottom: dompdf salah menaruh bottom:0 di luar halaman. */
  .ttd { position: absolute; top: 230mm; left: 0; width: 100%; border-collapse: collapse; }
  .ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 9.5pt; }
  .ttd .ruang { height: 18mm; }
  .ttd .ruang img { max-height: 18mm; max-width: 50mm; }
  /* Kolom nilai banyak (8–12): baris tabel dirapatkan agar tidak menabrak tanda tangan. */
  .rapat table.nilai th, .rapat table.nilai td { padding: .5mm 2.2mm; font-size: 9pt; }
  .rapat .sub { margin-bottom: 3mm; }
  .rapat .catatan { height: 26mm; }
  .ttd .nama-ttd { font-weight: bold; text-decoration: underline; }
  .ket { font-size: 8pt; color: #444; }
</style>
</head>
<body>
@foreach ($siswas as $s)
  @php
    $r = $rapor[$s->id] ?? null;
    $h = $kehadiran[$s->id] ?? collect();
    $nilaiAda = collect($kolom)->map(fn ($k) => $r?->nilai[$k] ?? null)->filter(fn ($v) => $v !== null);
  @endphp
  <div class="halaman{{ count($kolom) > 7 ? ' rapat' : '' }}">
    <table class="kop">
      <tr>
        @if ($logo)<td class="logo"><img src="{{ $logo }}" alt=""></td>@endif
        <td style="text-align:{{ $logo ? 'left' : 'center' }}">
          <div class="nama">{{ $bimbel->nama_bimbel }}</div>
          @if ($bimbel->tagline)<div class="tagline">{{ $bimbel->tagline }}</div>@endif
          <div class="kontak">
            {{ $bimbel->alamat }}
            @if ($bimbel->telepon)<br>Telp/WA: {{ $bimbel->telepon }}@endif
            @if ($bimbel->email) · {{ $bimbel->email }}@endif
          </div>
        </td>
      </tr>
    </table>
    <div class="garis-kop"></div>

    <h1>{{ $bimbel->judul_rapor ?: 'Laporan Perkembangan Belajar' }}</h1>
    <div class="sub">Semester {{ $semester }} · Tahun Ajaran {{ $tahunAjaran }}</div>

    <table class="identitas">
      <tr><td class="l">Nama</td><td>: <b>{{ $s->nama }}</b></td></tr>
      <tr><td class="l">Kelas / Program</td><td>: {{ $s->program?->nama ?? '-' }}</td></tr>
    </table>

    <table class="nilai">
      <thead><tr><th style="width:9mm">No</th><th>Aspek Penilaian</th><th style="width:20mm">Nilai</th><th style="width:20mm">Predikat</th><th style="width:34mm">Keterangan</th></tr></thead>
      <tbody>
        @foreach ($kolom as $i => $k)
          @php $v = $r?->nilai[$k] ?? null; $p = \App\Models\Rapor::predikat($v); @endphp
          <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $k }}</td>
            <td class="c"><b>{{ $v ?? '-' }}</b></td>
            <td class="c">{{ $p }}</td>
            <td>{{ $v === null ? '-' : \App\Models\Rapor::keteranganPredikat($p) }}</td>
          </tr>
        @endforeach
        <tr>
          <td></td><td><b>Rata-rata</b></td>
          <td class="c"><b>{{ $nilaiAda->isEmpty() ? '-' : number_format($nilaiAda->avg(), 1, ',', '') }}</b></td>
          <td class="c">{{ $nilaiAda->isEmpty() ? '-' : \App\Models\Rapor::predikat((int) round($nilaiAda->avg())) }}</td><td></td>
        </tr>
      </tbody>
    </table>
    <div class="ket" style="margin:-2.5mm 0 4mm">Predikat: A = 90–100 (Sangat Baik), B = 80–89 (Baik), C = 70–79 (Cukup), D = di bawah 70 (Perlu Bimbingan)</div>

    <div class="judul-bagian">Kehadiran</div>
    <table class="hadir">
      <tr><td>Hadir</td><td><b>{{ $h['hadir'] ?? 0 }}</b> kali</td><td>Izin</td><td><b>{{ $h['izin'] ?? 0 }}</b> kali</td><td>Tanpa keterangan</td><td><b>{{ $h['alpa'] ?? 0 }}</b> kali</td></tr>
    </table>

    <div class="judul-bagian">Catatan Tentor</div>
    <div class="catatan">{{ \Illuminate\Support\Str::limit($r?->catatan ?? '', 600) }}</div>

    <table class="ttd">
      <tr>
        <td>Mengetahui,<br>Orang Tua / Wali</td>
        <td>{{ $bimbel->kota ? $bimbel->kota.', ' : '' }}{{ tanggal_id(today()) }}<br>{{ $bimbel->jabatan_pimpinan ?: 'Pimpinan' }}</td>
      </tr>
      <tr>
        <td class="ruang"></td>
        <td class="ruang">@if ($ttd)<img src="{{ $ttd }}" alt="">@endif</td>
      </tr>
      <tr>
        <td>( ..................................... )</td>
        <td><span class="nama-ttd">{{ $bimbel->nama_pimpinan ?: '.....................................' }}</span></td>
      </tr>
    </table>
  </div>
@endforeach
</body>
</html>
