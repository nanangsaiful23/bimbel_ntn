/* Sistem Bimbel — interaksi kecil tanpa framework. */
(function () {
  'use strict';
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // Menu samping di HP
  $$('[data-buka-menu]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.toggle('menu-terbuka'); });
  });
  $$('.tirai').forEach(function (t) {
    t.addEventListener('click', function () { document.body.classList.remove('menu-terbuka'); });
  });

  // Konfirmasi sebelum hapus: <form data-konfirmasi="Yakin?">
  $$('form[data-konfirmasi]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-konfirmasi'))) { e.preventDefault(); }
    });
  });

  // Filter yang langsung terkirim saat dipilih
  $$('[data-kirim-otomatis]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  // Salin teks ke clipboard: <button data-salin="[data-link-daftar]">
  $$('[data-salin]').forEach(function (b) {
    b.addEventListener('click', function () {
      var sumber = document.querySelector(b.getAttribute('data-salin'));
      if (!sumber) return;
      var label = b.querySelector('span') || b;
      var asli = label.textContent;
      var selesai = function () {
        label.textContent = 'Tersalin!';
        setTimeout(function () { label.textContent = asli; }, 2000);
      };
      // Cara lama sebagai cadangan bila browser menolak izin clipboard.
      var salinLama = function () {
        sumber.select();
        if (document.execCommand('copy')) { selesai(); } else { label.textContent = 'Tekan lama link di atas untuk menyalin'; }
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(sumber.value).then(selesai, salinLama);
      } else {
        salinLama();
      }
    });
  });

  // ---------- Absensi ----------
  $$('[data-centang-semua]').forEach(function (b) {
    b.addEventListener('click', function () {
      var kotak = $$('input[data-hadir]');
      var semua = kotak.every(function (k) { return k.checked; });
      kotak.forEach(function (k) { k.checked = !semua; k.dispatchEvent(new Event('change')); });
      hitungAbsen();
    });
  });
  $$('input[data-hadir]').forEach(function (k) {
    k.addEventListener('change', function () {
      if (k.checked) { var izin = document.getElementById('izin-' + k.value); if (izin) izin.checked = false; }
      hitungAbsen();
    });
  });
  $$('input[data-izin]').forEach(function (k) {
    k.addEventListener('change', function () {
      if (k.checked) { var hadir = document.getElementById('hadir-' + k.value); if (hadir) hadir.checked = false; }
      hitungAbsen();
    });
  });
  function hitungAbsen() {
    var el = document.querySelector('[data-hitung-absen]');
    if (!el) return;
    var h = $$('input[data-hadir]:checked').length, i = $$('input[data-izin]:checked').length;
    var total = $$('input[data-hadir]').length;
    el.textContent = h + ' hadir · ' + i + ' izin · ' + (total - h - i) + ' alpa';
  }
  hitungAbsen();

  // ---------- Bayar SPP: isi nominal otomatis sesuai kelas siswa ----------
  var pilihSiswa = document.querySelector('[data-pilih-siswa]');
  var nominal = document.querySelector('[data-nominal]');
  if (pilihSiswa && nominal) {
    var isiNominal = function () {
      var opsi = pilihSiswa.options[pilihSiswa.selectedIndex];
      if (opsi && opsi.dataset.spp && opsi.dataset.spp !== '0') { nominal.value = opsi.dataset.spp; }
      hitungTotal();
    };
    var jumlahBulan = document.querySelector('[data-jumlah-bulan]');
    var total = document.querySelector('[data-total]');
    var hitungTotal = function () {
      if (!total) return;
      var n = parseInt(nominal.value || '0', 10) * parseInt((jumlahBulan && jumlahBulan.value) || '1', 10);
      total.textContent = 'Rp ' + (isNaN(n) ? 0 : n).toLocaleString('id-ID');
    };
    pilihSiswa.addEventListener('change', isiNominal);
    nominal.addEventListener('input', hitungTotal);
    if (jumlahBulan) jumlahBulan.addEventListener('change', hitungTotal);
    if (!nominal.value) isiNominal(); else hitungTotal();
  }

  // ---------- Jadwal: peringatan bentrok langsung saat memilih ----------
  var formJadwal = document.querySelector('[data-form-jadwal]');
  if (formJadwal) {
    var lain = JSON.parse(formJadwal.getAttribute('data-jadwal-lain') || '[]');
    var kotakPeringatan = document.querySelector('[data-peringatan-bentrok]');
    var cek = function () {
      var hariEl = formJadwal.querySelector('input[name=hari]:checked');
      var hari = hariEl ? parseInt(hariEl.value, 10) : 0;
      var mulai = formJadwal.querySelector('[name=jam_mulai]').value;
      var selesai = formJadwal.querySelector('[name=jam_selesai]').value;
      var tentor = parseInt(formJadwal.querySelector('[name=user_id]').value || '0', 10);
      var ruangan = parseInt(formJadwal.querySelector('[name=ruangan_id]').value || '0', 10);
      var pesan = [];
      lain.forEach(function (j) {
        if (j.hari !== hari || !(mulai < j.selesai && j.mulai < selesai)) return;
        if (tentor && j.tentor === tentor) pesan.push('Tentor ' + j.namaTentor + ' sudah mengajar ' + j.label);
        if (ruangan && j.ruangan === ruangan) pesan.push(j.namaRuangan + ' sudah dipakai ' + j.label);
      });
      if (pesan.length) {
        kotakPeringatan.querySelector('[data-isi]').innerHTML = '<b>Bentrok!</b><ul><li>' + pesan.map(escapeHtml).join('</li><li>') + '</li></ul>';
        kotakPeringatan.classList.remove('sembunyi');
      } else {
        kotakPeringatan.classList.add('sembunyi');
      }
    };
    $$('input, select', formJadwal).forEach(function (el) { el.addEventListener('change', cek); el.addEventListener('input', cek); });
    cek();
  }

  // ---------- Template WA: sisipkan variabel + pratinjau ----------
  var templateWa = document.querySelector('[data-template-wa]');
  if (templateWa) {
    var pratinjau = document.querySelector('[data-pratinjau-wa]');
    var contoh = JSON.parse(templateWa.getAttribute('data-contoh'));
    var render = function () {
      var t = templateWa.value;
      Object.keys(contoh).forEach(function (k) { t = t.split('{' + k + '}').join(contoh[k]); });
      pratinjau.textContent = t;
    };
    $$('[data-sisip]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        var v = chip.getAttribute('data-sisip');
        var a = templateWa.selectionStart, b = templateWa.selectionEnd;
        templateWa.value = templateWa.value.slice(0, a) + v + templateWa.value.slice(b);
        templateWa.focus();
        templateWa.selectionStart = templateWa.selectionEnd = a + v.length;
        render();
      });
    });
    templateWa.addEventListener('input', render);
    render();
  }

  // Format angka rupiah saat mengetik: <input data-rupiah>
  $$('input[data-rupiah]').forEach(function (el) {
    var info = document.createElement('div');
    info.className = 'bantuan';
    el.parentNode.appendChild(info);
    var tampil = function () {
      var n = parseInt(el.value || '0', 10);
      info.textContent = n ? 'Rp ' + n.toLocaleString('id-ID') : '';
    };
    el.addEventListener('input', tampil);
    tampil();
  });

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
})();
