@if (session('sukses'))
  <div class="pesan sukses" role="status"><x-ikon n="cek" /><div>{{ session('sukses') }}
    @if (session('wa_kuitansi'))
      <div><a class="tombol wa kecil" href="{{ session('wa_kuitansi') }}" target="_blank" rel="noopener"><x-ikon n="wa" /> Kirim bukti bayar ke WA ortu</a></div>
    @endif
  </div></div>
@endif
@if (session('peringatan'))
  <div class="pesan peringatan" role="alert"><x-ikon n="awas" /><div>{{ session('peringatan') }}</div></div>
@endif
@if ($errors->any())
  <div class="pesan galat" role="alert"><x-ikon n="awas" />
    <div><b>Mohon periksa lagi:</b>
      <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  </div>
@endif
