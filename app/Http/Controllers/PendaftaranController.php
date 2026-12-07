<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Siswa;
use Illuminate\Http\Request;

/**
 * Pendaftaran online (pengganti formulir pendaftaran kertas).
 * Admin membagikan link /daftar, orang tua mengisi sendiri, admin tinggal menekan "Terima".
 */
class PendaftaranController extends Controller
{
    // ------------------------------------------------------------------
    // Halaman publik (tanpa login)
    // ------------------------------------------------------------------

    public function form()
    {
        return view('pendaftaran.form', ['programs' => Program::orderBy('nama')->get()]);
    }

    public function kirim(Request $request)
    {
        // Kolom jebakan untuk robot spam: manusia tidak melihatnya, jadi selalu kosong.
        if (filled($request->input('situs'))) {
            return redirect()->route('daftar.terkirim')->with('terdaftar', (string) $request->input('nama'));
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'sekolah' => ['nullable', 'string', 'max:100'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'nama_ortu' => ['nullable', 'string', 'max:100'],
            'no_wa_ortu' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{8,20}$/'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ], [
            'no_wa_ortu.regex' => 'No. WA hanya boleh berisi angka, contoh 081234567890.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ], [
            'nama' => 'nama anak', 'no_wa_ortu' => 'no. WA orang tua', 'program_id' => 'kelas/program',
            'nama_ortu' => 'nama orang tua', 'sekolah' => 'asal sekolah',
        ]);
        $data['no_wa_ortu'] = SiswaController::rapikanNoWa($data['no_wa_ortu']);

        // Jika orang tua mengirim dua kali untuk anak yang sama, cukup perbarui datanya.
        Pendaftaran::updateOrCreate(
            ['nama' => $data['nama'], 'no_wa_ortu' => $data['no_wa_ortu']],
            $data
        );

        return redirect()->route('daftar.terkirim')->with('terdaftar', $data['nama']);
    }

    public function terkirim()
    {
        if (! session()->has('terdaftar')) {
            return redirect()->route('daftar');
        }

        return view('pendaftaran.terkirim', ['nama' => session('terdaftar')]);
    }

    // ------------------------------------------------------------------
    // Halaman admin
    // ------------------------------------------------------------------

    public function index()
    {
        return view('pendaftaran.index', [
            'pendaftars' => Pendaftaran::with('program')->latest()->get(),
        ]);
    }

    public function show(Pendaftaran $pendaftaran)
    {
        return view('pendaftaran.proses', [
            'p' => $pendaftaran,
            'programs' => Program::orderBy('nama')->get(),
        ]);
    }

    /** Pindahkan pendaftar ke Data Siswa. Admin boleh membetulkan isian sebelum menyimpan. */
    public function terima(Request $request, Pendaftaran $pendaftaran)
    {
        $siswa = Siswa::create(SiswaController::validasi($request));
        $pendaftaran->delete();

        return redirect()->route('pendaftar.index')
            ->with('sukses', "{$siswa->nama} sudah masuk Data Siswa.");
    }

    public function destroy(Pendaftaran $pendaftaran)
    {
        $pendaftaran->delete();

        return redirect()->route('pendaftar.index')->with('sukses', "Pendaftaran {$pendaftaran->nama} sudah dihapus.");
    }
}
