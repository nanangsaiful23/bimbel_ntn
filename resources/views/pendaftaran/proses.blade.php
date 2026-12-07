@extends('layouts.app')
@section('judul', 'Proses Pendaftar')
@section('isi')
<a class="kembali" href="{{ route('pendaftar.index') }}"><x-ikon n="kiri" /> Pendaftar Baru</a>
<div class="kepala-hal">
  <div>
    <h1>{{ $p->nama }}</h1>
    <p class="redup kecil" style="margin:0">Mendaftar {{ tanggal_id($p->created_at) }} pukul {{ $p->created_at->format('H:i') }}</p>
  </div>
  <div class="aksi">
    <a class="tombol wa" href="https://wa.me/{{ wa_nomor($p->no_wa_ortu) }}" target="_blank" rel="noopener"><x-ikon n="wa" /> Chat ortu</a>
  </div>
</div>

<div class="kartu">
  <h2>Isian dari orang tua</h2>
  <dl class="rincian">
    <dt>Nama anak</dt><dd>{{ $p->nama }}</dd>
    <dt>Tanggal lahir</dt><dd>{{ $p->tanggal_lahir ? tanggal_id($p->tanggal_lahir) : '-' }}</dd>
    <dt>Asal sekolah</dt><dd>{{ $p->sekolah ?: '-' }}</dd>
    <dt>Kelas diminati</dt><dd>{{ $p->program?->nama ?? 'Belum tahu' }}</dd>
    <dt>Orang tua</dt><dd>{{ $p->nama_ortu ?: '-' }}</dd>
    <dt>No. WA</dt><dd>{{ $p->no_wa_ortu }}</dd>
    <dt>Alamat</dt><dd>{{ $p->alamat ?: '-' }}</dd>
    <dt>Catatan</dt><dd>{{ $p->catatan ?: '-' }}</dd>
  </dl>
</div>

<form class="kartu" method="post" action="{{ route('pendaftar.terima', $p) }}">
  @csrf
  <h2>Terima jadi siswa</h2>
  <p class="redup kecil">Data sudah terisi otomatis. Periksa, ubah bila perlu, lalu tekan <b>Terima</b>.</p>
  <div class="field">
    <label for="nama">Nama siswa <span class="wajib">*</span></label>
    <input id="nama" type="text" name="nama" value="{{ old('nama', $p->nama) }}" required maxlength="100" class="@error('nama') salah @enderror">
  </div>
  <div class="field">
    <label for="no_wa_ortu">No. WA orang tua <span class="wajib">*</span></label>
    <input id="no_wa_ortu" type="tel" inputmode="tel" name="no_wa_ortu" value="{{ old('no_wa_ortu', $p->no_wa_ortu) }}" required class="@error('no_wa_ortu') salah @enderror">
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="program_id">Kelas / program</label>
      <select id="program_id" name="program_id">
        <option value="">— Belum ada —</option>
        @foreach ($programs as $prog)
          <option value="{{ $prog->id }}" @selected(old('program_id', $p->program_id) == $prog->id)>{{ $prog->nama }} ({{ rupiah($prog->spp) }}/bln)</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="tanggal_masuk">Tanggal masuk</label>
      <input id="tanggal_masuk" type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', today()->toDateString()) }}">
    </div>
  </div>
  <div class="field">
    <label for="catatan">Catatan</label>
    <textarea id="catatan" name="catatan" maxlength="500" rows="5">{{ old('catatan', $p->catatanSiswa()) }}</textarea>
  </div>
  <div class="bilah-bawah">
    <a class="tombol garis" href="{{ route('pendaftar.index') }}">Nanti saja</a>
    <button class="tombol" type="submit"><x-ikon n="cek" /> Terima</button>
  </div>
</form>

<form class="kartu" method="post" action="{{ route('pendaftar.destroy', $p) }}"
      data-konfirmasi="Hapus pendaftaran {{ $p->nama }}? Data ini tidak masuk ke Data Siswa.">
  @csrf @method('delete')
  <h2>Tidak jadi / data salah</h2>
  <p class="redup kecil">Hapus jika calon siswa batal mendaftar atau isian ini dobel/iseng.</p>
  <button class="tombol bahaya" type="submit"><x-ikon n="hapus" /> Hapus pendaftaran</button>
</form>
@endsection
