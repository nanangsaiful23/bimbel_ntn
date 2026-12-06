<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Rapor;
use App\Models\Siswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RaporController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $bimbel = Pengaturan::aktif();

        $programs = Program::withCount(['siswas' => fn ($q) => $q->where('status', 'aktif')])
            ->with('siswaAktif:id,program_id,nama')
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('id', $user->programDiajar()))
            ->orderBy('nama')->get();

        $terisi = Rapor::join('siswas', 'siswas.id', '=', 'rapors.siswa_id')
            ->where('rapors.tahun_ajaran', $bimbel->tahun_ajaran)->where('rapors.semester', $bimbel->semester)
            ->where('siswas.status', 'aktif')
            ->selectRaw('siswas.program_id, COUNT(*) as jml')->groupBy('siswas.program_id')->pluck('jml', 'program_id');

        return view('rapor.index', compact('programs', 'terisi'));
    }

    /** Tabel isi nilai: baris = siswa, kolom = kolom nilai dari Pengaturan + catatan. */
    public function nilai(Program $program)
    {
        $this->cekAkses($program);
        $bimbel = Pengaturan::aktif();
        $siswas = $program->siswaAktif()->get();
        $rapor = Rapor::whereIn('siswa_id', $siswas->pluck('id'))
            ->where('tahun_ajaran', $bimbel->tahun_ajaran)->where('semester', $bimbel->semester)
            ->get()->keyBy('siswa_id');

        $linkWa = $siswas->mapWithKeys(function ($s) use ($bimbel) {
            $url = URL::signedRoute('rapor.publik', ['siswa' => $s->id, 'ta' => $bimbel->tahun_ajaran, 'sem' => $bimbel->semester]);
            $pesan = "Yth. Bapak/Ibu wali dari *{$s->nama}*,\n\nBerikut rapor semester {$bimbel->semester} tahun ajaran {$bimbel->tahun_ajaran}. "
                ."Silakan unduh di tautan berikut:\n{$url}\n\nTerima kasih.\n{$bimbel->nama_bimbel}";

            return [$s->id => wa_link($s->no_wa_ortu, $pesan)];
        });

        return view('rapor.nilai', [
            'program' => $program,
            'siswas' => $siswas,
            'rapor' => $rapor,
            'kolom' => $bimbel->kolomNilai(),
            'linkWa' => $linkWa,
        ]);
    }

    public function simpanNilai(Request $request, Program $program)
    {
        $this->cekAkses($program);
        $bimbel = Pengaturan::aktif();
        $kolom = $bimbel->kolomNilai();

        $request->validate([
            'nilai' => ['array'],
            'nilai.*' => ['array'],
            'nilai.*.*' => ['nullable', 'integer', 'between:0,100'],
            'catatan' => ['array'],
            'catatan.*' => ['nullable', 'string', 'max:500'],
        ], [
            'nilai.*.*.between' => 'Nilai harus antara 0 sampai 100.',
            'nilai.*.*.integer' => 'Nilai harus berupa angka bulat.',
            'catatan.*.max' => 'Catatan maksimal 500 huruf supaya rapor tetap muat 1 halaman.',
        ]);

        $idSiswa = $program->siswaAktif()->pluck('id');
        $disimpan = 0;
        foreach ($idSiswa as $id) {
            $isi = $request->input("nilai.$id", []);
            $nilai = [];
            foreach ($kolom as $i => $nama) {
                $v = $isi[$i] ?? null;
                $nilai[$nama] = ($v === null || $v === '') ? null : (int) $v;
            }
            $catatan = trim((string) $request->input("catatan.$id", ''));
            $ada = Rapor::where('siswa_id', $id)->where('tahun_ajaran', $bimbel->tahun_ajaran)->where('semester', $bimbel->semester)->first();

            if (! $ada && $catatan === '' && ! array_filter($nilai, fn ($v) => $v !== null)) {
                continue; // baris kosong, tidak perlu dibuat
            }
            Rapor::updateOrCreate(
                ['siswa_id' => $id, 'tahun_ajaran' => $bimbel->tahun_ajaran, 'semester' => $bimbel->semester],
                // Nilai kolom lama yang tidak lagi dipakai tetap disimpan.
                ['program_id' => $program->id, 'nilai' => array_merge($ada?->nilai ?? [], $nilai), 'catatan' => $catatan ?: null, 'user_id' => $request->user()->id]
            );
            $disimpan++;
        }

        return redirect()->route('rapor.nilai', $program)->with('sukses', "Nilai {$disimpan} siswa tersimpan.");
    }

    /** Satu PDF, satu halaman per siswa. */
    public function cetakKelas(Program $program)
    {
        $this->cekAkses($program);
        $bimbel = Pengaturan::aktif();

        return $this->kirimPdf($program->siswaAktif()->with('program')->get(), $bimbel->tahun_ajaran, $bimbel->semester,
            'Rapor '.Str::slug($program->nama).' '.Str::slug($bimbel->semester.' '.$bimbel->tahun_ajaran).'.pdf');
    }

    public function cetakSiswa(Siswa $siswa)
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || ($siswa->program_id && $user->bolehAksesProgram($siswa->program_id)), 403);
        $bimbel = Pengaturan::aktif();

        return $this->kirimPdf(collect([$siswa->load('program')]), $bimbel->tahun_ajaran, $bimbel->semester,
            'Rapor '.Str::slug($siswa->nama).'.pdf');
    }

    /** Dibuka orang tua dari link WA (link bertanda tangan, tidak bisa diubah-ubah). */
    public function unduhPublik(Request $request, Siswa $siswa)
    {
        $ta = (string) $request->query('ta');
        $sem = (string) $request->query('sem');

        return $this->kirimPdf(collect([$siswa->load('program')]), $ta, $sem, 'Rapor '.Str::slug($siswa->nama).'.pdf', unduh: true);
    }

    /**
     * Buat PDF lalu kirim ke browser. Jika server belum siap (ekstensi PHP belum aktif, dll.)
     * tampilkan halaman penjelasan, bukan "500 Server Error" kosong.
     */
    private function kirimPdf(Collection $siswas, string $tahunAjaran, string $semester, string $namaFile, bool $unduh = false)
    {
        $kurang = array_values(array_filter(['dom', 'mbstring'], fn ($e) => ! extension_loaded($e)));

        try {
            if ($kurang) {
                throw new RuntimeException('Ekstensi PHP untuk membuat PDF belum aktif: '.implode(', ', $kurang).'.');
            }
            $pdf = $this->pdf($siswas, $tahunAjaran, $semester);

            return $unduh ? $pdf->download($namaFile) : $pdf->stream($namaFile);
        } catch (Throwable $e) {
            report($e);

            return response()->view('rapor.gagal', [
                'kurang' => $kurang,
                'tanpaGd' => ! extension_loaded('gd'),
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    private function pdf(Collection $siswas, string $tahunAjaran, string $semester)
    {
        $bimbel = Pengaturan::aktif();
        $tmp = clone $bimbel;
        $tmp->tahun_ajaran = $tahunAjaran;
        $tmp->semester = $semester;
        [$awal, $akhir] = $tmp->periodeSemester();

        $rapor = Rapor::whereIn('siswa_id', $siswas->pluck('id'))
            ->where('tahun_ajaran', $tahunAjaran)->where('semester', $semester)->get()->keyBy('siswa_id');

        $hadir = Absensi::whereIn('siswa_id', $siswas->pluck('id'))
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('siswa_id, status, COUNT(*) as jml')->groupBy('siswa_id', 'status')->get()
            ->groupBy('siswa_id')->map(fn ($g) => $g->pluck('jml', 'status'));

        return Pdf::loadView('rapor.pdf', [
            'siswas' => $siswas,
            'rapor' => $rapor,
            'kehadiran' => $hadir,
            'kolom' => $bimbel->kolomNilai(),
            'tahunAjaran' => $tahunAjaran,
            'semester' => $semester,
            // Tanpa ekstensi gd, dompdf tidak bisa membaca gambar PNG: rapor tetap dicetak tanpa logo/ttd.
            'logo' => extension_loaded('gd') ? $bimbel->dataUri($bimbel->logo) : null,
            'ttd' => extension_loaded('gd') ? $bimbel->dataUri($bimbel->ttd) : null,
        ])->setPaper('a4', 'portrait')
            ->setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false]); // PDF lebih kecil untuk dikirim via WA
    }

    private function cekAkses(Program $program): void
    {
        abort_unless(auth()->user()->bolehAksesProgram($program->id), 403, 'Kelas ini bukan jadwal Anda.');
    }
}
