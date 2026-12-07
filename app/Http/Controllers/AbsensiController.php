<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Materi;
use App\Models\Program;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AbsensiController extends Controller
{
    /** Kelas pada tanggal terpilih (default hari ini), otomatis dari jadwal. */
    public function index(Request $request)
    {
        $user = $request->user();
        $tanggal = $this->tanggal($request->query('tanggal'));

        $kelas = Jadwal::with(['program' => fn ($q) => $q->withCount(['siswas' => fn ($s) => $s->where('status', 'aktif')]), 'tentor', 'ruangan'])
            ->where('hari', $tanggal->dayOfWeekIso)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('jam_mulai')->get()
            ->unique('program_id');

        $rekap = Absensi::whereDate('tanggal', $tanggal)
            ->selectRaw('program_id, status, COUNT(*) as jml')->groupBy('program_id', 'status')->get()
            ->groupBy('program_id')->map(fn ($g) => $g->pluck('jml', 'status'));

        $kelasLain = Program::orderBy('nama')
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->programDiajar()))
            ->whereNotIn('id', $kelas->pluck('program_id'))->get();

        $materi = Materi::with('program')->whereDate('tanggal', $tanggal)->get()->keyBy('program_id');

        return view('absensi.index', compact('tanggal', 'kelas', 'rekap', 'kelasLain', 'materi'));
    }

    public function isi(Request $request, Program $program)
    {
        $this->cekAkses($program);
        $tanggal = $this->tanggal($request->query('tanggal'));

        $siswas = $program->siswaAktif()
            ->where(fn ($q) => $q->whereNull('tanggal_masuk')->orWhereDate('tanggal_masuk', '<=', $tanggal))
            ->get();
        $status = Absensi::where('program_id', $program->id)->whereDate('tanggal', $tanggal)->pluck('status', 'siswa_id');
        $jadwal = Jadwal::with(['tentor', 'ruangan'])->where('program_id', $program->id)
            ->where('hari', $tanggal->dayOfWeekIso)->orderBy('jam_mulai')->first();

        // Materi pertemuan ini + pertemuan sebelumnya, supaya tentor tahu harus lanjut dari mana.
        $materi = Materi::where('program_id', $program->id)->whereDate('tanggal', $tanggal)->first();
        $materiLalu = Materi::where('program_id', $program->id)->whereDate('tanggal', '<', $tanggal)
            ->orderByDesc('tanggal')->first();

        return view('absensi.isi', compact('program', 'tanggal', 'siswas', 'status', 'jadwal', 'materi', 'materiLalu'));
    }

    public function simpan(Request $request, Program $program)
    {
        $this->cekAkses($program);
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'siswa' => ['array'],
            'siswa.*' => ['integer'],
            'hadir' => ['array'],
            'izin' => ['array'],
            'materi' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal.before_or_equal' => 'Absensi tidak bisa diisi untuk tanggal yang akan datang.',
            'materi.max' => 'Catatan materi maksimal 1000 huruf.',
        ]);

        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $idSiswa = $program->siswas()->whereIn('id', $data['siswa'] ?? [])->pluck('id');
        $hitung = ['hadir' => 0, 'izin' => 0, 'alpa' => 0];
        $baris = [];

        foreach ($idSiswa as $id) {
            $st = isset($data['hadir'][$id]) ? 'hadir' : (isset($data['izin'][$id]) ? 'izin' : 'alpa');
            $hitung[$st]++;
            $baris[] = [
                'tanggal' => $tanggal, 'program_id' => $program->id, 'siswa_id' => $id,
                'status' => $st, 'user_id' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        Absensi::upsert($baris, ['tanggal', 'program_id', 'siswa_id'], ['status', 'user_id', 'updated_at']);
        $materi = $request->has('materi') ? $this->simpanMateri($program, $tanggal, $data['materi'] ?? null) : null;

        return redirect()->route('absensi.index', ['tanggal' => $tanggal])
            ->with('sukses', "Absensi {$program->nama} tersimpan: {$hitung['hadir']} hadir, {$hitung['izin']} izin, {$hitung['alpa']} alpa."
                .($materi ? ' Materi pertemuan ikut tercatat.' : ''))
            ->with('wa_materi', $materi?->linkWa());
    }

    /** Kotak materi dikosongkan = catatan materi tanggal itu dihapus. */
    private function simpanMateri(Program $program, string $tanggal, ?string $isi): ?Materi
    {
        $isi = trim((string) $isi);
        if ($isi === '') {
            Materi::where('program_id', $program->id)->whereDate('tanggal', $tanggal)->delete();

            return null;
        }

        return Materi::updateOrCreate(
            ['program_id' => $program->id, 'tanggal' => $tanggal],
            ['isi' => $isi, 'user_id' => auth()->id()],
        );
    }

    /** Rekap bulanan satu kelas: siswa × tanggal pertemuan. */
    public function rekap(Request $request, Program $program)
    {
        $this->cekAkses($program);
        $bulan = bulan_valid($request->query('bulan'));
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        $absensi = Absensi::where('program_id', $program->id)
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])->get();
        $tanggalList = $absensi->pluck('tanggal')->map->toDateString()->unique()->sort()->values();
        $peta = $absensi->groupBy('siswa_id')->map(fn ($g) => $g->mapWithKeys(fn ($a) => [$a->tanggal->toDateString() => $a->status]));

        // Siswa yang tercatat di bulan itu + siswa aktif kelas ini (yang belum pernah diabsen).
        $siswas = Siswa::where(fn ($q) => $q->whereIn('id', $peta->keys())
            ->orWhere(fn ($w) => $w->where('program_id', $program->id)->where('status', 'aktif')))
            ->orderBy('nama')->get();

        $materi = Materi::where('program_id', $program->id)
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])->orderBy('tanggal')->get();

        return view('absensi.rekap', compact('program', 'bulan', 'tanggalList', 'peta', 'siswas', 'materi'));
    }

    private function tanggal(?string $input): Carbon
    {
        try {
            $t = $input ? Carbon::parse($input)->startOfDay() : today();
        } catch (\Throwable) {
            $t = today();
        }

        return $t->isFuture() ? today() : $t;
    }

    private function cekAkses(Program $program): void
    {
        abort_unless(auth()->user()->bolehAksesProgram($program->id), 403, 'Kelas ini bukan jadwal Anda.');
    }
}
