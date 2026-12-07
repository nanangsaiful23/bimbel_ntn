<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kas;
use App\Models\Pendaftaran;
use App\Models\Siswa;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $bulan = now()->format('Y-m');

        $kelasHariIni = Jadwal::with(['program', 'tentor', 'ruangan'])
            ->where('hari', now()->dayOfWeekIso)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('jam_mulai')->get();

        $sudahAbsen = Absensi::whereDate('tanggal', today())->distinct()->pluck('program_id')->all();

        $data = compact('kelasHariIni', 'sudahAbsen', 'bulan');

        if ($user->isAdmin()) {
            $data['siswaAktif'] = Siswa::aktif()->count();
            $data['pendaftarBaru'] = Pendaftaran::count();
            $data['belumBayar'] = Siswa::belumBayar($bulan)->count();
            $data['pemasukan'] = (int) Kas::where('jenis', 'masuk')
                ->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('nominal');
            $data['saldo'] = Kas::saldoTotal();
        }

        return view('dashboard', $data);
    }
}
