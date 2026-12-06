@extends('layouts.app')
@section('judul', $jadwal->exists ? 'Ubah Jadwal' : 'Tambah Jadwal')
@section('isi')
<a class="kembali" href="{{ route('jadwal.index') }}"><x-ikon n="kiri" /> Jadwal</a>
<div class="kepala-hal"><h1>{{ $jadwal->exists ? 'Ubah Jadwal' : 'Tambah Jadwal' }}</h1></div>

<form class="kartu" method="post" action="{{ $jadwal->exists ? route('jadwal.update', $jadwal) : route('jadwal.store') }}"
      data-form-jadwal data-jadwal-lain='@json($jadwalLain)'>
  @csrf
  @if ($jadwal->exists) @method('put') @endif

  <div class="field">
    <span class="label">Hari</span>
    <div class="pilihan">
      @foreach (\App\Models\Jadwal::HARI as $no => $nama)
        <label><input type="radio" name="hari" value="{{ $no }}" @checked(old('hari', $jadwal->hari) == $no)> {{ $nama }}</label>
      @endforeach
    </div>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="jam_mulai">Jam mulai</label>
      <input id="jam_mulai" type="time" name="jam_mulai" value="{{ old('jam_mulai', substr((string) $jadwal->jam_mulai, 0, 5)) }}" required>
    </div>
    <div class="field">
      <label for="jam_selesai">Jam selesai</label>
      <input id="jam_selesai" type="time" name="jam_selesai" value="{{ old('jam_selesai', substr((string) $jadwal->jam_selesai, 0, 5)) }}" required>
    </div>
  </div>
  <div class="field">
    <label for="program_id">Kelas <span class="wajib">*</span></label>
    <select id="program_id" name="program_id" required>
      <option value="">— Pilih kelas —</option>
      @foreach ($programs as $p)<option value="{{ $p->id }}" @selected(old('program_id', $jadwal->program_id) == $p->id)>{{ $p->nama }}</option>@endforeach
    </select>
  </div>
  <div class="dua-kolom">
    <div class="field">
      <label for="user_id">Tentor</label>
      <select id="user_id" name="user_id">
        <option value="">— Belum ditentukan —</option>
        @foreach ($tentors as $t)<option value="{{ $t->id }}" @selected(old('user_id', $jadwal->user_id) == $t->id)>{{ $t->name }}</option>@endforeach
      </select>
    </div>
    <div class="field">
      <label for="ruangan_id">Ruangan</label>
      <select id="ruangan_id" name="ruangan_id">
        <option value="">— Belum ditentukan —</option>
        @foreach ($ruangans as $r)<option value="{{ $r->id }}" @selected(old('ruangan_id', $jadwal->ruangan_id) == $r->id)>{{ $r->nama }}</option>@endforeach
      </select>
    </div>
  </div>

  <div class="pesan galat sembunyi" data-peringatan-bentrok><x-ikon n="awas" /><div data-isi></div></div>

  <div class="bilah-bawah">
    <a class="tombol garis" href="{{ route('jadwal.index') }}">Batal</a>
    <button class="tombol" type="submit"><x-ikon n="cek" /> Simpan</button>
  </div>
</form>

@if ($jadwal->exists)
  <form method="post" action="{{ route('jadwal.destroy', $jadwal) }}" data-konfirmasi="Hapus jadwal ini?">
    @csrf @method('delete')
    <button class="tombol bahaya" type="submit"><x-ikon n="hapus" /> Hapus jadwal</button>
  </form>
@endif
@endsection
