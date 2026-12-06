{{-- Input unggah gambar dengan pratinjau. Variabel: $field, $label, $nilai, $bantuan --}}
<div class="field">
  <label for="{{ $field }}">{{ $label }}</label>
  @if ($nilai)
    <div class="pratinjau-gambar">
      <img src="{{ $bimbel->urlBerkas($nilai) }}" alt="">
      <label class="centang kecil"><input type="checkbox" name="hapus_{{ $field }}" value="1"> Hapus gambar</label>
    </div>
  @endif
  <input id="{{ $field }}" type="file" name="{{ $field }}" accept="image/png,image/jpeg,image/webp">
  <div class="bantuan">{{ $bantuan }}</div>
</div>
