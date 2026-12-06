<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan bimbel: identitas, rapor, pesan WA, jam buka.
 * Semua teks/logo yang tampil di aplikasi berasal dari sini.
 */
class PengaturanController extends Controller
{
    public const BAGIAN = ['identitas', 'rapor', 'wa', 'operasional'];

    public function index()
    {
        return view('pengaturan.index');
    }

    public function edit(string $bagian)
    {
        return view('pengaturan.'.$bagian, ['p' => Pengaturan::aktif()]);
    }

    public function update(Request $request, string $bagian)
    {
        $p = Pengaturan::aktif();

        match ($bagian) {
            'identitas' => $this->simpanIdentitas($request, $p),
            'rapor' => $this->simpanRapor($request, $p),
            'wa' => $p->update($request->validate(['template_wa' => ['required', 'string', 'max:1000']], [], ['template_wa' => 'template pesan'])),
            'operasional' => $this->simpanOperasional($request, $p),
        };
        Pengaturan::lupakanCache();

        return redirect()->route('pengaturan.edit', $bagian)->with('sukses', 'Pengaturan tersimpan.');
    }

    private function simpanIdentitas(Request $request, Pengaturan $p): void
    {
        $data = $request->validate([
            'nama_bimbel' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [], ['nama_bimbel' => 'nama bimbel']);

        $data['logo'] = $this->berkas($request, 'logo', $p->logo);
        $p->update($data);
    }

    private function simpanRapor(Request $request, Pengaturan $p): void
    {
        $data = $request->validate([
            'judul_rapor' => ['required', 'string', 'max:100'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'kolom_nilai' => ['required', 'string', 'max:1000'],
            'nama_pimpinan' => ['nullable', 'string', 'max:100'],
            'jabatan_pimpinan' => ['nullable', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:50'],
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'tahun_ajaran.regex' => 'Tahun ajaran ditulis seperti 2026/2027.',
        ], ['kolom_nilai' => 'kolom nilai', 'judul_rapor' => 'judul rapor', 'ttd' => 'gambar tanda tangan']);

        $kolom = collect(preg_split('/\r?\n/', $data['kolom_nilai']))->map(fn ($k) => trim($k))->filter()->unique()->values();
        if ($kolom->isEmpty() || $kolom->count() > 12) {
            throw ValidationException::withMessages(['kolom_nilai' => 'Isi 1 sampai 12 kolom nilai (satu per baris) supaya rapor muat 1 halaman A4.']);
        }
        $data['kolom_nilai'] = $kolom->map(fn ($k) => mb_substr($k, 0, 40))->all();
        $data['ttd'] = $this->berkas($request, 'ttd', $p->ttd);
        $p->update($data);
    }

    private function simpanOperasional(Request $request, Pengaturan $p): void
    {
        $data = $request->validate([
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i', 'after:jam_buka'],
            'hari_buka' => ['required', 'array', 'min:1'],
            'hari_buka.*' => ['integer', 'between:1,7'],
        ], ['hari_buka.required' => 'Pilih minimal satu hari buka.'], ['jam_buka' => 'jam buka', 'jam_tutup' => 'jam tutup']);
        $data['hari_buka'] = array_map('intval', $data['hari_buka']);
        $p->update($data);
    }

    /** Simpan gambar ke public/uploads, hapus yang lama. Centang "hapus_x" untuk menghapus. */
    private function berkas(Request $request, string $field, ?string $lama): ?string
    {
        $hapusLama = fn () => $lama && is_file(public_path('uploads/'.$lama)) && @unlink(public_path('uploads/'.$lama));

        if ($request->file($field) instanceof UploadedFile) {
            $hapusLama();
            $nama = $field.'-'.now()->format('YmdHis').'.'.$request->file($field)->extension();
            $request->file($field)->move(public_path('uploads'), $nama);

            return $nama;
        }
        if ($request->boolean('hapus_'.$field)) {
            $hapusLama();

            return null;
        }

        return $lama;
    }
}
