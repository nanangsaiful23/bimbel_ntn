@extends('layouts.app')
@section('judul', 'Pengaturan Rapor')
@section('isi')
@include('pengaturan._kembali')
<div class="kepala-hal"><h1>Template Rapor</h1></div>
<p class="redup">Tata letak rapor sudah dikunci agar selalu pas 1 halaman A4. Di sini Anda cukup mengatur isinya. Kop rapor memakai <a href="{{ route('pengaturan.edit', 'identitas') }}">Identitas Bimbel</a>.</p>
<form class="kartu" method="post" enctype="multipart/form-data" action="{{ route('pengaturan.update', 'rapor') }}">
  @csrf @method('put')
  <h2>Periode</h2>
  <div class="dua-kolom">
    <div class="field">
      <label for="tahun_ajaran">Tahun ajaran aktif</label>
      <input id="tahun_ajaran" type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran', $p->tahun_ajaran) }}" required placeholder="2026/2027">
    </div>
    <div class="field">
      <span class="label">Semester aktif</span>
      <div class="pilihan">
        @foreach (['Ganjil', 'Genap'] as $sem)
          <label><input type="radio" name="semester" value="{{ $sem }}" @checked(old('semester', $p->semester) === $sem)> {{ $sem }}</label>
        @endforeach
      </div>
    </div>
  </div>
  <p class="bantuan kecil redup" style="margin-top:-.5rem">Ganti semester saat mulai semester baru — nilai semester lama tetap tersimpan.</p>

  <h2 style="margin-top:1rem">Isi rapor</h2>
  <div class="field">
    <label for="judul_rapor">Judul rapor</label>
    <input id="judul_rapor" type="text" name="judul_rapor" value="{{ old('judul_rapor', $p->judul_rapor) }}" required maxlength="100">
  </div>
  <div class="field">
    <label for="kolom_nilai">Kolom nilai (satu per baris, maks. 12)</label>
    <textarea id="kolom_nilai" name="kolom_nilai" rows="7" required>{{ old('kolom_nilai', implode("\n", $p->kolomNilai())) }}</textarea>
    <div class="bantuan">Contoh: Pemahaman Materi, Keaktifan, Sikap. Bila nama kolom diubah, nilai lama untuk kolom itu tidak tampil lagi di rapor.</div>
  </div>

  <h2 style="margin-top:1rem">Tanda tangan</h2>
  <div class="dua-kolom">
    <div class="field">
      <label for="nama_pimpinan">Nama pimpinan</label>
      <input id="nama_pimpinan" type="text" name="nama_pimpinan" value="{{ old('nama_pimpinan', $p->nama_pimpinan) }}" maxlength="100">
    </div>
    <div class="field">
      <label for="jabatan_pimpinan">Jabatan</label>
      <input id="jabatan_pimpinan" type="text" name="jabatan_pimpinan" value="{{ old('jabatan_pimpinan', $p->jabatan_pimpinan) }}" maxlength="100" placeholder="Pimpinan / Kepala Bimbel">
    </div>
  </div>
  <div class="field">
    <label for="kota">Kota (untuk "Kota, tanggal")</label>
    <input id="kota" type="text" name="kota" value="{{ old('kota', $p->kota) }}" maxlength="50">
  </div>
  @include('pengaturan._gambar', ['field' => 'ttd', 'label' => 'Gambar tanda tangan / stempel (opsional)', 'nilai' => $p->ttd, 'bantuan' => 'PNG berlatar transparan paling bagus. Maks. 2 MB.'])
  <div class="bilah-bawah"><button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button></div>
</form>
@endsection
