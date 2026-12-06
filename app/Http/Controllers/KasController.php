<?php

namespace App\Http\Controllers;

use App\Models\Kas;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Buku kas: uang masuk & keluar, saldo dihitung otomatis. */
class KasController extends Controller
{
    public function index(Request $request)
    {
        $bulan = bulan_valid($request->query('bulan'));
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $saldoAwal = Kas::saldoSebelum($awal->toDateString());
        $transaksi = Kas::whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal')->orderBy('id')->get();

        $saldo = $saldoAwal;
        foreach ($transaksi as $t) {
            $saldo += $t->jenis === 'masuk' ? $t->nominal : -$t->nominal;
            $t->saldo = $saldo;
        }

        return view('kas.index', [
            'bulan' => $bulan,
            'saldoAwal' => $saldoAwal,
            'saldoAkhir' => $saldo,
            'masuk' => $transaksi->where('jenis', 'masuk')->sum('nominal'),
            'keluar' => $transaksi->where('jenis', 'keluar')->sum('nominal'),
            // Terbaru di atas supaya mudah dilihat di HP.
            'transaksi' => $transaksi->reverse()->values(),
            'perKategori' => $transaksi->groupBy(fn ($t) => $t->jenis.'|'.$t->kategori)
                ->map(fn ($g) => $g->sum('nominal'))->sortDesc(),
        ]);
    }

    public function create(Request $request)
    {
        $jenis = $request->query('jenis') === 'keluar' ? 'keluar' : 'masuk';

        return view('kas.form', ['kas' => new Kas(['jenis' => $jenis, 'tanggal' => today()])]);
    }

    public function store(Request $request)
    {
        $kas = Kas::create($this->validasi($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('kas.index', ['bulan' => $kas->tanggal->format('Y-m')])
            ->with('sukses', 'Uang '.$kas->jenis.' '.rupiah($kas->nominal).' tercatat.');
    }

    public function edit(Kas $kas)
    {
        abort_if($kas->dariSpp(), 403, 'Catatan dari SPP diubah lewat menu Bayar SPP.');

        return view('kas.form', compact('kas'));
    }

    public function update(Request $request, Kas $kas)
    {
        abort_if($kas->dariSpp(), 403);
        $kas->update($this->validasi($request));

        return redirect()->route('kas.index', ['bulan' => $kas->tanggal->format('Y-m')])->with('sukses', 'Catatan kas disimpan.');
    }

    public function destroy(Kas $kas)
    {
        abort_if($kas->dariSpp(), 403);
        $bulan = $kas->tanggal->format('Y-m');
        $kas->delete();

        return redirect()->route('kas.index', ['bulan' => $bulan])->with('sukses', 'Catatan kas dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'kategori' => ['required', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1'],
        ]);
    }
}
