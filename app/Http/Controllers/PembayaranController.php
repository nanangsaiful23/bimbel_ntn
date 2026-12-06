<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Bayar SPP. Setiap pembayaran otomatis tercatat sebagai pemasukan di Kas (lihat model Pembayaran). */
class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $bulan = bulan_valid($request->query('bulan'));
        $tab = $request->query('tab') === 'sudah' ? 'sudah' : 'belum';
        $cari = $request->query('q');
        $bimbel = Pengaturan::aktif();

        $belum = Siswa::with('program')->belumBayar($bulan)
            ->when($cari, fn ($q) => $q->where('nama', 'like', "%{$cari}%"))
            ->orderBy('program_id')->orderBy('nama')->get()
            ->each(function ($s) use ($bimbel, $bulan) {
                $s->link_wa = wa_link($s->no_wa_ortu, $bimbel->pesanTagihan($s->nama, $bulan, $s->nominalSpp()));
            });

        $sudah = Pembayaran::with('siswa.program')->where('bulan', $bulan)
            ->when($cari, fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('nama', 'like', "%{$cari}%")))
            ->orderByDesc('tanggal_bayar')->orderByDesc('id')->get();

        return view('spp.index', [
            'bulan' => $bulan,
            'tab' => $tab,
            'belum' => $belum,
            'sudah' => $sudah,
            'totalMasuk' => Pembayaran::where('bulan', $bulan)->sum('nominal'),
            'totalTunggakan' => $belum->sum(fn ($s) => $s->nominalSpp()),
        ]);
    }

    public function create(Request $request)
    {
        return view('spp.form', [
            'programs' => Program::with('siswaAktif')->orderBy('nama')->get(),
            'tanpaKelas' => Siswa::aktif()->whereNull('program_id')->orderBy('nama')->get(),
            'pilihSiswa' => $request->integer('siswa') ?: null,
            'bulan' => bulan_valid($request->query('bulan')),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswas,id'],
            'bulan' => ['required', 'date_format:Y-m'],
            'jumlah_bulan' => ['nullable', 'integer', 'between:1,12'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal_bayar' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [], [
            'siswa_id' => 'siswa', 'nominal' => 'nominal per bulan', 'tanggal_bayar' => 'tanggal bayar',
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);
        $mulai = Carbon::createFromFormat('Y-m-d', $data['bulan'].'-01');
        $tercatat = [];
        $dilewati = [];

        for ($i = 0; $i < ($data['jumlah_bulan'] ?? 1); $i++) {
            $bulan = $mulai->copy()->addMonths($i)->format('Y-m');
            if (Pembayaran::where('siswa_id', $siswa->id)->where('bulan', $bulan)->exists()) {
                $dilewati[] = bulan_label($bulan);

                continue;
            }
            Pembayaran::create([
                'siswa_id' => $siswa->id,
                'bulan' => $bulan,
                'nominal' => $data['nominal'],
                'tanggal_bayar' => $data['tanggal_bayar'],
                'keterangan' => $data['keterangan'] ?? null,
                'user_id' => $request->user()->id,
            ]);
            $tercatat[] = bulan_label($bulan);
        }

        $redirect = redirect()->route('spp.index', ['bulan' => $data['bulan']]);
        if (! $tercatat) {
            return $redirect->with('peringatan', "{$siswa->nama} sudah membayar SPP untuk ".implode(', ', $dilewati).'.');
        }

        $total = rupiah($data['nominal'] * count($tercatat));
        $bimbel = Pengaturan::aktif();
        $pesanKuitansi = "Yth. Bapak/Ibu wali dari *{$siswa->nama}*,\n\nPembayaran SPP bulan *".implode(', ', $tercatat)
            ."* sebesar *{$total}* sudah kami terima pada ".tanggal_id($data['tanggal_bayar']).".\n\nTerima kasih.\n{$bimbel->nama_bimbel}";

        return $redirect
            ->with('sukses', "SPP {$siswa->nama} untuk ".implode(', ', $tercatat)." ({$total}) tercatat dan otomatis masuk ke Kas.")
            ->with('peringatan', $dilewati ? 'Dilewati karena sudah dibayar: '.implode(', ', $dilewati).'.' : null)
            ->with('wa_kuitansi', wa_link($siswa->no_wa_ortu, $pesanKuitansi));
    }

    public function destroy(Pembayaran $pembayaran)
    {
        $pembayaran->load('siswa');
        $bulan = $pembayaran->bulan;
        $pembayaran->delete();

        return redirect()->route('spp.index', ['bulan' => $bulan, 'tab' => 'sudah'])
            ->with('sukses', 'Pembayaran SPP '.$pembayaran->siswa?->nama.' '.bulan_label($bulan).' dibatalkan (catatan Kas ikut terhapus).');
    }
}
