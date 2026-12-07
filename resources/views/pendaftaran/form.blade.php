@extends('layouts.publik')
@section('judul', 'Formulir Pendaftaran')
@section('isi')
<form class="kartu" method="post" action="{{ route('daftar') }}">
  @csrf
  <h2>Formulir Pendaftaran Siswa</h2>
  <p class="redup kecil">Isi data anak di bawah ini. Setelah dikirim, admin {{ $bimbel->nama_bimbel }} akan menghubungi Bapak/Ibu lewat WhatsApp.</p>
  @include('partials.pesan')

  {{-- Kolom jebakan robot spam: disembunyikan dari manusia. --}}
  <div class="jebakan" aria-hidden="true">
    <label for="situs">Jangan diisi</label>
    <input id="situs" type="text" name="situs" tabindex="-1" autocomplete="off">
  </div>

  <h3 class="sub-judul">Data anak</h3>
  <div class="field">
    <label for="nama">Nama lengkap anak <span class="wajib">*</span></label>
    <input id="nama" type="text" name="nama" value="{{ old('nama') }}" required maxlength="100" autocomplete="off" class="@error('nama') salah @enderror">
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="tanggal_lahir">Tanggal lahir</label>
      <input id="tanggal_lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" max="{{ today()->subDay()->toDateString() }}" class="@error('tanggal_lahir') salah @enderror">
    </div>
    <div class="field">
      <label for="sekolah">Asal sekolah &amp; kelas</label>
      <input id="sekolah" type="text" name="sekolah" value="{{ old('sekolah') }}" maxlength="100" placeholder="Mis. SD Negeri 1, kelas 3">
    </div>
  </div>
  @if ($programs->isNotEmpty())
    <div class="field">
      <label for="program_id">Kelas yang ingin diikuti</label>
      <select id="program_id" name="program_id">
        <option value="">— Belum tahu, mohon dibantu admin —</option>
        @foreach ($programs as $prog)
          <option value="{{ $prog->id }}" @selected(old('program_id') == $prog->id)>{{ $prog->nama }}</option>
        @endforeach
      </select>
    </div>
  @endif

  <h3 class="sub-judul">Data orang tua / wali</h3>
  <div class="field">
    <label for="nama_ortu">Nama orang tua / wali</label>
    <input id="nama_ortu" type="text" name="nama_ortu" value="{{ old('nama_ortu') }}" maxlength="100">
  </div>
  <div class="field">
    <label for="no_wa_ortu">No. WhatsApp orang tua <span class="wajib">*</span></label>
    <input id="no_wa_ortu" type="tel" inputmode="tel" name="no_wa_ortu" value="{{ old('no_wa_ortu') }}" required placeholder="08xxxxxxxxxx" class="@error('no_wa_ortu') salah @enderror">
    <div class="bantuan">Info jadwal, SPP, dan rapor akan dikirim ke nomor ini.</div>
  </div>
  <div class="field">
    <label for="alamat">Alamat rumah</label>
    <textarea id="alamat" name="alamat" maxlength="300" rows="2">{{ old('alamat') }}</textarea>
  </div>
  <div class="field">
    <label for="catatan">Catatan untuk kami</label>
    <textarea id="catatan" name="catatan" maxlength="300" rows="2" placeholder="Mis. nama panggilan, alergi, hari yang diinginkan…">{{ old('catatan') }}</textarea>
  </div>

  <button class="tombol blok besar" type="submit"><x-ikon n="cek" /> Kirim Pendaftaran</button>
  <p class="redup kecil tengah" style="margin:.75rem 0 0">Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>
</form>
@endsection
