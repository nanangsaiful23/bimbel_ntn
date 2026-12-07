<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Data Siswa (pengganti buku induk). */
class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['aktif', 'keluar', 'semua']) ? $request->status : 'aktif';

        $siswas = Siswa::with('program')
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->program, fn ($q, $p) => $q->where('program_id', $p))
            ->when($request->q, fn ($q, $cari) => $q->where(fn ($w) => $w
                ->where('nama', 'like', "%{$cari}%")->orWhere('no_wa_ortu', 'like', "%{$cari}%")))
            ->orderBy('nama')->get();

        return view('siswa.index', [
            'siswas' => $siswas,
            'programs' => Program::orderBy('nama')->get(),
            'status' => $status,
            'jumlahPendaftar' => Pendaftaran::count(),
            'jumlah' => [
                'aktif' => Siswa::where('status', 'aktif')->count(),
                'keluar' => Siswa::where('status', 'keluar')->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('siswa.form', [
            'siswa' => new Siswa(['status' => 'aktif', 'tanggal_masuk' => today()]),
            'programs' => Program::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $siswa = Siswa::create($this->validasi($request));

        return redirect()->route('siswa.index')->with('sukses', "Siswa {$siswa->nama} berhasil ditambahkan.");
    }

    public function edit(Siswa $siswa)
    {
        // Riwayat SPP 6 bulan terakhir untuk ditampilkan di halaman ubah.
        $bulanList = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i)->format('Y-m'));
        $sudahBayar = $siswa->pembayarans()->whereIn('bulan', $bulanList)->pluck('nominal', 'bulan');

        return view('siswa.form', [
            'siswa' => $siswa,
            'programs' => Program::orderBy('nama')->get(),
            'riwayatSpp' => $bulanList->mapWithKeys(fn ($b) => [$b => $sudahBayar[$b] ?? null]),
        ]);
    }

    public function update(Request $request, Siswa $siswa)
    {
        $siswa->update($this->validasi($request));

        return redirect()->route('siswa.index')->with('sukses', "Data {$siswa->nama} berhasil disimpan.");
    }

    public function destroy(Siswa $siswa)
    {
        $siswa->delete();

        return redirect()->route('siswa.index')->with('sukses', "Data {$siswa->nama} sudah dihapus.");
    }

    /** Dipakai juga saat menerima pendaftar online (PendaftaranController). */
    public static function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_wa_ortu' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{8,20}$/'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'tanggal_masuk' => ['nullable', 'date'],
            'status' => ['nullable', 'in:aktif,keluar'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'no_wa_ortu.regex' => 'No. WA hanya boleh berisi angka, contoh 081234567890.',
        ], [
            'no_wa_ortu' => 'no. WA ortu', 'program_id' => 'kelas/program',
        ]);
        $data['no_wa_ortu'] = self::rapikanNoWa($data['no_wa_ortu']);
        $data['status'] ??= 'aktif';

        return $data;
    }

    /** Simpan no. WA dalam bentuk 08xxxxxxxxxx. */
    public static function rapikanNoWa(string $no): string
    {
        $angka = preg_replace('/\D/', '', $no);
        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '0'.$angka;
        }

        return $angka;
    }

    // ------------------------------------------------------------------
    // Import dari Excel
    // ------------------------------------------------------------------

    public function importForm()
    {
        return view('siswa.import');
    }

    public function contohExcel()
    {
        $sheet = (new Spreadsheet)->getActiveSheet();
        $sheet->fromArray([
            ['Nama', 'Kelas', 'No WA Ortu', 'Tanggal Masuk', 'Status'],
            ['Contoh Nama Siswa', 'Calistung', '081234567890', '15/07/2025', 'aktif'],
            ['Contoh Siswa Kedua', 'SD Kelas 4-6', '085712345678', '03/01/2026', 'aktif'],
        ]);
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        $sheet->getStyle('C:C')->getNumberFormat()->setFormatCode('@');
        foreach (range('A', 'E') as $kol) {
            $sheet->getColumnDimension($kol)->setAutoSize(true);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($sheet->getParent()))->save('php://output'),
            'contoh-import-siswa.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt'],
        ], ['berkas.mimes' => 'File harus berformat Excel (.xlsx / .xls) atau .csv.'], ['berkas' => 'file']);

        try {
            $baris = IOFactory::load($request->file('berkas')->getRealPath())
                ->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->withErrors(['berkas' => 'File tidak bisa dibaca. Pastikan file Excel tidak rusak.']);
        }

        // Cari baris judul kolom (yang berisi "nama").
        $kolom = null;
        foreach ($baris as $i => $row) {
            $peta = $this->petakanKolom($row);
            if (isset($peta['nama'])) {
                $kolom = $peta;
                $baris = array_slice($baris, $i + 1);
                break;
            }
        }
        if (! $kolom) {
            return back()->withErrors(['berkas' => 'Tidak menemukan kolom "Nama". Baris pertama harus berisi judul kolom seperti pada contoh file.']);
        }

        $programs = Program::all()->keyBy(fn ($p) => Str::lower(trim($p->nama)));
        $sudahAda = Siswa::all()->map(fn ($s) => Str::lower(trim($s->nama)).'|'.wa_nomor($s->no_wa_ortu))->flip();
        $hasil = ['masuk' => 0, 'lewati' => [], 'programBaru' => []];

        foreach ($baris as $n => $row) {
            $nomorBaris = $n + 2;
            $nama = trim((string) ($row[$kolom['nama']] ?? ''));
            if ($nama === '') {
                continue;
            }
            $wa = isset($kolom['wa']) ? trim((string) ($row[$kolom['wa']] ?? '')) : '';
            if ($wa === '' || strlen(preg_replace('/\D/', '', $wa)) < 8) {
                $hasil['lewati'][] = "Baris {$nomorBaris} ({$nama}): no. WA kosong/tidak valid";

                continue;
            }
            $wa = self::rapikanNoWa(is_float($row[$kolom['wa']]) ? number_format($row[$kolom['wa']], 0, '', '') : $wa);
            $kunci = Str::lower($nama).'|'.wa_nomor($wa);
            if ($sudahAda->has($kunci)) {
                $hasil['lewati'][] = "Baris {$nomorBaris} ({$nama}): sudah ada di data siswa";

                continue;
            }

            $programId = null;
            $namaKelas = isset($kolom['kelas']) ? trim((string) ($row[$kolom['kelas']] ?? '')) : '';
            if ($namaKelas !== '') {
                $program = $programs[Str::lower($namaKelas)] ?? null;
                if (! $program) {
                    $program = Program::create(['nama' => $namaKelas, 'spp' => 0]);
                    $programs[Str::lower($namaKelas)] = $program;
                    $hasil['programBaru'][] = $namaKelas;
                }
                $programId = $program->id;
            }

            $statusTeks = isset($kolom['status']) ? Str::lower((string) ($row[$kolom['status']] ?? '')) : '';
            Siswa::create([
                'nama' => Str::limit($nama, 100, ''),
                'program_id' => $programId,
                'no_wa_ortu' => $wa,
                'tanggal_masuk' => isset($kolom['tanggal']) ? $this->bacaTanggal($row[$kolom['tanggal']] ?? null) : null,
                'status' => Str::contains($statusTeks, ['keluar', 'tidak', 'non', 'berhenti']) ? 'keluar' : 'aktif',
            ]);
            $sudahAda[$kunci] = true;
            $hasil['masuk']++;
        }

        return view('siswa.import-hasil', $hasil);
    }

    private function petakanKolom(array $row): array
    {
        $peta = [];
        foreach ($row as $i => $judul) {
            $j = Str::lower(trim((string) $judul));
            if ($j === '') {
                continue;
            }
            match (true) {
                ! isset($peta['nama']) && Str::startsWith($j, 'nama') && ! Str::contains($j, ['ortu', 'orang tua', 'wali', 'ayah', 'ibu']) => $peta['nama'] = $i,
                ! isset($peta['wa']) && preg_match('/\b(wa|hp|telp|telepon|whatsapp|kontak)\b/u', $j) === 1 => $peta['wa'] = $i,
                ! isset($peta['kelas']) && Str::contains($j, ['kelas', 'program']) => $peta['kelas'] = $i,
                ! isset($peta['tanggal']) && Str::contains($j, ['tanggal', 'tgl', 'masuk']) => $peta['tanggal'] = $i,
                ! isset($peta['status']) && Str::contains($j, ['status', 'aktif']) => $peta['status'] = $i,
                default => null,
            };
        }

        return $peta;
    }

    private function bacaTanggal(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }
        if (is_numeric($nilai)) {
            return ExcelDate::excelToDateTimeObject((float) $nilai)->format('Y-m-d');
        }
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'd.m.Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, trim($nilai))->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        return null;
    }
}
