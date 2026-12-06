@extends('layouts.app')
@section('judul', $siswa->exists ? 'Ubah Siswa' : 'Tambah Siswa')
@section('isi')
<a class="kembali" href="{{ route('siswa.index') }}"><x-ikon n="kiri" /> Data Siswa</a>
<div class="kepala-hal"><h1>{{ $siswa->exists ? 'Ubah Data Siswa' : 'Tambah Siswa' }}</h1></div>

<form class="kartu" method="post" action="{{ $siswa->exists ? route('siswa.update', $siswa) : route('siswa.store') }}">
  @csrf
  @if ($siswa->exists) @method('put') @endif

  <div class="field">
    <label for="nama">Nama siswa <span class="wajib">*</span></label>
    <input id="nama" type="text" name="nama" value="{{ old('nama', $siswa->nama) }}" required maxlength="100" class="@error('nama') salah @enderror" @if (! $siswa->exists) autofocus @endif>
  </div>
  <div class="field">
    <label for="no_wa_ortu">No. WA orang tua <span class="wajib">*</span></label>
    <input id="no_wa_ortu" type="tel" inputmode="tel" name="no_wa_ortu" value="{{ old('no_wa_ortu', $siswa->no_wa_ortu) }}" required placeholder="08xxxxxxxxxx" class="@error('no_wa_ortu') salah @enderror">
  </div>

  <p class="redup kecil">Isian di bawah ini boleh dikosongkan.</p>
  <div class="dua-kolom">
    <div class="field">
      <label for="program_id">Kelas / program</label>
      <select id="program_id" name="program_id">
        <option value="">— Belum ada —</option>
        @foreach ($programs as $p)
          <option value="{{ $p->id }}" @selected(old('program_id', $siswa->program_id) == $p->id)>{{ $p->nama }} ({{ rupiah($p->spp) }}/bln)</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="tanggal_masuk">Tanggal masuk</label>
      <input id="tanggal_masuk" type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', $siswa->tanggal_masuk?->format('Y-m-d')) }}">
    </div>
  </div>
  <div class="field">
    <span class="label">Status</span>
    <div class="pilihan">
      <label><input type="radio" name="status" value="aktif" @checked(old('status', $siswa->status) === 'aktif')> Aktif</label>
      <label><input type="radio" name="status" value="keluar" @checked(old('status', $siswa->status) === 'keluar')> Keluar</label>
    </div>
  </div>
  <div class="field">
    <label for="catatan">Catatan</label>
    <textarea id="catatan" name="catatan" maxlength="500" placeholder="Mis. alergi, nama panggilan, sekolah asal…">{{ old('catatan', $siswa->catatan) }}</textarea>
  </div>

  <div class="bilah-bawah">
    <a class="tombol garis" href="{{ route('siswa.index') }}">Batal</a>
    <button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button>
  </div>
</form>

@if ($siswa->exists)
  <div class="kartu">
    <h2>Riwayat SPP 6 bulan terakhir</h2>
    <div class="pilihan">
      @foreach ($riwayatSpp as $bulan => $nominal)
        <span class="badge {{ $nominal ? 'hijau' : 'merah' }}" style="padding:.35rem .7rem">{{ bulan_label($bulan) }}: {{ $nominal ? rupiah($nominal) : 'belum' }}</span>
      @endforeach
    </div>
    <p style="margin:.75rem 0 0"><a class="tombol garis kecil" href="{{ route('spp.create', ['siswa' => $siswa->id]) }}"><x-ikon n="spp" /> Catat pembayaran</a></p>
  </div>

  <form class="kartu" method="post" action="{{ route('siswa.destroy', $siswa) }}"
        data-konfirmasi="Hapus {{ $siswa->nama }} beserta riwayat absensi, SPP, dan rapornya? Jika siswa hanya berhenti, cukup ubah status menjadi Keluar.">
    @csrf @method('delete')
    <h2>Hapus siswa</h2>
    <p class="redup kecil">Siswa yang berhenti sebaiknya diubah statusnya menjadi <b>Keluar</b>, bukan dihapus, supaya riwayatnya tetap ada.</p>
    <button class="tombol bahaya" type="submit"><x-ikon n="hapus" /> Hapus permanen</button>
  </form>
@endif
@endsection
