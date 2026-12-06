@extends('layouts.app')
@section('judul', 'Catat Pembayaran SPP')
@section('isi')
<a class="kembali" href="{{ route('spp.index', ['bulan' => $bulan]) }}"><x-ikon n="kiri" /> Bayar SPP</a>
<div class="kepala-hal"><h1>Catat Pembayaran SPP</h1></div>

<form class="kartu" method="post" action="{{ route('spp.store') }}">
  @csrf
  <div class="field">
    <label for="siswa_id">Siswa <span class="wajib">*</span></label>
    <select id="siswa_id" name="siswa_id" required data-pilih-siswa>
      <option value="">— Pilih siswa —</option>
      @foreach ($programs as $p)
        @if ($p->siswaAktif->isNotEmpty())
          <optgroup label="{{ $p->nama }}">
            @foreach ($p->siswaAktif as $s)
              <option value="{{ $s->id }}" data-spp="{{ $p->spp }}" @selected(old('siswa_id', $pilihSiswa) == $s->id)>{{ $s->nama }}</option>
            @endforeach
          </optgroup>
        @endif
      @endforeach
      @if ($tanpaKelas->isNotEmpty())
        <optgroup label="Tanpa kelas">
          @foreach ($tanpaKelas as $s)<option value="{{ $s->id }}" data-spp="0" @selected(old('siswa_id', $pilihSiswa) == $s->id)>{{ $s->nama }}</option>@endforeach
        </optgroup>
      @endif
    </select>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="bulan">Untuk bulan</label>
      <input id="bulan" type="month" name="bulan" value="{{ old('bulan', $bulan) }}" required>
    </div>
    <div class="field">
      <label for="jumlah_bulan">Berapa bulan</label>
      <select id="jumlah_bulan" name="jumlah_bulan" data-jumlah-bulan>
        @for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected(old('jumlah_bulan', 1) == $i)>{{ $i }} bulan{{ $i > 1 ? ' (sekaligus)' : '' }}</option>@endfor
      </select>
    </div>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="nominal">Nominal per bulan (Rp)</label>
      <input id="nominal" type="number" inputmode="numeric" min="1" step="1" name="nominal" value="{{ old('nominal') }}" required data-nominal>
      <div class="bantuan">Otomatis terisi sesuai SPP kelas; boleh diubah.</div>
    </div>
    <div class="field">
      <label for="tanggal_bayar">Tanggal bayar</label>
      <input id="tanggal_bayar" type="date" name="tanggal_bayar" value="{{ old('tanggal_bayar', today()->toDateString()) }}" required>
    </div>
  </div>
  <div class="field">
    <label for="keterangan">Keterangan</label>
    <input id="keterangan" type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="Mis. tunai / transfer / diskon saudara">
  </div>
  <div class="pesan sukses"><x-ikon n="kas" /><div>Total: <b data-total>Rp 0</b> — otomatis dicatat sebagai pemasukan di Kas.</div></div>
  <div class="bilah-bawah">
    <a class="tombol garis" href="{{ route('spp.index', ['bulan' => $bulan]) }}">Batal</a>
    <button class="tombol" type="submit"><x-ikon n="cek" /> Simpan Pembayaran</button>
  </div>
</form>
@endsection
