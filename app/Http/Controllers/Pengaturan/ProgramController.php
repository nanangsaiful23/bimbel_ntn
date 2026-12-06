<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\Request;

/** Daftar kelas/program beserta nominal SPP default. */
class ProgramController extends Controller
{
    public function index()
    {
        return view('pengaturan.program', [
            'programs' => Program::withCount(['siswas' => fn ($q) => $q->where('status', 'aktif'), 'jadwals'])->orderBy('nama')->get(),
            'ubah' => null,
        ]);
    }

    public function edit(Program $program)
    {
        return view('pengaturan.program', [
            'programs' => Program::withCount(['siswas' => fn ($q) => $q->where('status', 'aktif'), 'jadwals'])->orderBy('nama')->get(),
            'ubah' => $program,
        ]);
    }

    public function store(Request $request)
    {
        Program::create($this->validasi($request));

        return redirect()->route('pengaturan.program.index')->with('sukses', 'Kelas/program ditambahkan.');
    }

    public function update(Request $request, Program $program)
    {
        $program->update($this->validasi($request));

        return redirect()->route('pengaturan.program.index')->with('sukses', 'Kelas/program disimpan.');
    }

    public function destroy(Program $program)
    {
        $program->delete();

        return redirect()->route('pengaturan.program.index')->with('sukses', "Kelas {$program->nama} dihapus.");
    }

    private function validasi(Request $request): array
    {
        $request->merge(['spp' => preg_replace('/\D/', '', (string) $request->spp)]);

        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'spp' => ['required', 'integer', 'min:0'],
        ], [], ['nama' => 'nama kelas', 'spp' => 'SPP per bulan']);
    }
}
