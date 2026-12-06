<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    /** Tabel mingguan hari × jam. Tentor hanya melihat jadwal miliknya. */
    public function index(Request $request)
    {
        $user = $request->user();
        $semua = $this->semuaJadwal();
        $bentrok = $user->isAdmin() ? Jadwal::petaBentrok($semua) : [];

        $jadwals = $semua
            ->when(! $user->isAdmin(), fn ($c) => $c->where('user_id', $user->id))
            ->when($request->tentor, fn ($c, $id) => $c->where('user_id', (int) $id))
            ->when($request->ruangan, fn ($c, $id) => $c->where('ruangan_id', (int) $id))
            ->when($request->program, fn ($c, $id) => $c->where('program_id', (int) $id));

        $bimbel = Pengaturan::aktif();
        $hariTampil = collect($bimbel->hariBuka())->merge($jadwals->pluck('hari'))->unique()->sort()->values();

        // Rentang garis waktu: jam buka–tutup, diperlebar bila ada jadwal di luar itu; dibulatkan ke jam penuh.
        $menitAwal = min(Jadwal::keMenit($bimbel->jam_buka), ...$jadwals->map(fn ($j) => Jadwal::keMenit($j->mulai()))->push(24 * 60)->all());
        $menitAkhir = max(Jadwal::keMenit($bimbel->jam_tutup), ...$jadwals->map(fn ($j) => Jadwal::keMenit($j->selesai()))->push(0)->all());
        $menitAwal = intdiv($menitAwal, 60) * 60;
        $menitAkhir = (int) ceil($menitAkhir / 60) * 60;

        return view('jadwal.index', [
            'jadwals' => $jadwals,
            'perHari' => $jadwals->groupBy('hari')->sortKeys(),
            'tataLetak' => Jadwal::tataLetak($jadwals, $menitAwal, $menitAkhir),
            'jamAwal' => intdiv($menitAwal, 60),
            'jamAkhir' => intdiv($menitAkhir, 60),
            'hariTampil' => $hariTampil,
            'bentrok' => $bentrok,
            'tentors' => User::where('aktif', true)->orderBy('name')->get(),
            'ruangans' => Ruangan::orderBy('nama')->get(),
            'programs' => Program::orderBy('nama')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form(new Jadwal([
            'hari' => (int) $request->query('hari', 1),
            'jam_mulai' => $request->query('mulai', '14:00'),
            'jam_selesai' => $request->query('selesai', '15:30'),
        ]));
    }

    public function edit(Jadwal $jadwal)
    {
        return $this->form($jadwal);
    }

    public function store(Request $request)
    {
        $jadwal = Jadwal::create($this->validasi($request));

        return $this->kembali($jadwal, 'Jadwal berhasil ditambahkan.');
    }

    public function update(Request $request, Jadwal $jadwal)
    {
        $jadwal->update($this->validasi($request));

        return $this->kembali($jadwal, 'Jadwal berhasil disimpan.');
    }

    public function destroy(Jadwal $jadwal)
    {
        $jadwal->delete();

        return redirect()->route('jadwal.index')->with('sukses', 'Jadwal sudah dihapus.');
    }

    /**
     * Rekap: jam mengajar per tentor per minggu dan pemakaian ruangan,
     * untuk melihat apakah perlu tambah tentor / ruangan.
     */
    public function rekap()
    {
        $bimbel = Pengaturan::aktif();
        $jadwals = $this->semuaJadwal();
        $hariBuka = $bimbel->hariBuka();
        $buka = substr($bimbel->jam_buka, 0, 5);
        $tutup = substr($bimbel->jam_tutup, 0, 5);
        $kapasitasMingguan = count($hariBuka) * $bimbel->menitBukaPerHari();

        $tentors = User::where('aktif', true)->orderBy('name')->get()->map(function ($t) use ($jadwals) {
            $milik = $jadwals->where('user_id', $t->id);

            return (object) [
                'nama' => $t->name,
                'tentor' => $t->role === 'tentor',
                'sesi' => $milik->count(),
                'menit' => $milik->sum(fn ($j) => $j->durasiMenit()),
                'hari' => $milik->groupBy('hari')->sortKeys()->map(fn ($g) => $g->sum(fn ($j) => $j->durasiMenit())),
            ];
        })->filter(fn ($t) => $t->tentor || $t->sesi > 0)->sortByDesc('menit')->values();

        $ruangans = Ruangan::orderBy('nama')->get()->map(function ($r) use ($jadwals, $hariBuka, $buka, $tutup, $kapasitasMingguan) {
            $milik = $jadwals->where('ruangan_id', $r->id);
            $perHari = [];
            foreach ($hariBuka as $h) {
                $sibuk = $milik->where('hari', $h)->map(fn ($j) => [$j->mulai(), $j->selesai()])->values()->all();
                $perHari[$h] = [
                    'menit' => $milik->where('hari', $h)->sum(fn ($j) => $j->durasiMenit()),
                    'kosong' => self::jamKosong($sibuk, $buka, $tutup),
                ];
            }
            $menit = $milik->sum(fn ($j) => $j->durasiMenit());

            return (object) [
                'nama' => $r->nama,
                'menit' => $menit,
                'persen' => $kapasitasMingguan ? min(100, round($menit / $kapasitasMingguan * 100)) : 0,
                'perHari' => $perHari,
            ];
        });

        return view('jadwal.rekap', [
            'tentors' => $tentors,
            'ruangans' => $ruangans,
            'hariBuka' => $hariBuka,
            'kapasitasMingguan' => $kapasitasMingguan,
            'jumlahBentrok' => count(Jadwal::petaBentrok($jadwals)),
            'buka' => $buka,
            'tutup' => $tutup,
        ]);
    }

    /** Rentang jam kosong di antara jam buka–tutup. $sibuk = [[mulai, selesai], ...] format "HH:MM". */
    public static function jamKosong(array $sibuk, string $buka, string $tutup): array
    {
        usort($sibuk, fn ($a, $b) => strcmp($a[0], $b[0]));
        $kosong = [];
        $kursor = $buka;
        foreach ($sibuk as [$mulai, $selesai]) {
            if ($mulai > $kursor) {
                $kosong[] = $kursor.'–'.min($mulai, $tutup);
            }
            $kursor = max($kursor, $selesai);
            if ($kursor >= $tutup) {
                break;
            }
        }
        if ($kursor < $tutup) {
            $kosong[] = $kursor.'–'.$tutup;
        }

        return array_values(array_filter($kosong, fn ($k) => substr($k, 0, 5) < substr($k, -5)));
    }

    private function semuaJadwal()
    {
        return Jadwal::with(['program', 'tentor', 'ruangan'])->orderBy('hari')->orderBy('jam_mulai')->get();
    }

    private function form(Jadwal $jadwal)
    {
        // Data semua jadwal dikirim ke halaman supaya peringatan bentrok muncul langsung saat memilih.
        $lain = Jadwal::with(['program', 'tentor', 'ruangan'])->where('id', '!=', $jadwal->id ?? 0)->get()
            ->map(fn ($j) => [
                'hari' => $j->hari, 'mulai' => $j->mulai(), 'selesai' => $j->selesai(),
                'tentor' => $j->user_id, 'ruangan' => $j->ruangan_id,
                'label' => $j->program?->nama.' ('.$j->jam().')',
                'namaTentor' => $j->tentor?->name, 'namaRuangan' => $j->ruangan?->nama,
            ]);

        return view('jadwal.form', [
            'jadwal' => $jadwal,
            'programs' => Program::orderBy('nama')->get(),
            'tentors' => User::where('aktif', true)->orderBy('name')->get(),
            'ruangans' => Ruangan::orderBy('nama')->get(),
            'jadwalLain' => $lain,
        ]);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'hari' => ['required', 'integer', 'between:1,7'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'program_id' => ['required', 'exists:programs,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'ruangan_id' => ['nullable', 'exists:ruangans,id'],
        ], [
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ], [
            'program_id' => 'kelas', 'user_id' => 'tentor', 'ruangan_id' => 'ruangan',
            'jam_mulai' => 'jam mulai', 'jam_selesai' => 'jam selesai',
        ]);
    }

    private function kembali(Jadwal $jadwal, string $pesan)
    {
        $jadwal->load(['program', 'tentor', 'ruangan']);
        $bentrok = $jadwal->pesanBentrok($this->semuaJadwal());

        $redirect = redirect()->route('jadwal.index')->with('sukses', $pesan);
        if ($bentrok) {
            $redirect->with('peringatan', 'Perhatian, jadwal '.$jadwal->program->nama.' hari '.$jadwal->namaHari()
                .' '.$jadwal->jam().' BENTROK: '.implode('; ', $bentrok).'.');
        }

        return $redirect;
    }
}
