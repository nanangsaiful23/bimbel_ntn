<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\Ruangan;
use Illuminate\Http\Request;

class RuanganController extends Controller
{
    public function index()
    {
        return view('pengaturan.ruangan', ['ruangans' => Ruangan::withCount('jadwals')->orderBy('nama')->get(), 'ubah' => null]);
    }

    public function edit(Ruangan $ruangan)
    {
        return view('pengaturan.ruangan', ['ruangans' => Ruangan::withCount('jadwals')->orderBy('nama')->get(), 'ubah' => $ruangan]);
    }

    public function store(Request $request)
    {
        Ruangan::create($request->validate(['nama' => ['required', 'string', 'max:100']]));

        return redirect()->route('pengaturan.ruangan.index')->with('sukses', 'Ruangan ditambahkan.');
    }

    public function update(Request $request, Ruangan $ruangan)
    {
        $ruangan->update($request->validate(['nama' => ['required', 'string', 'max:100']]));

        return redirect()->route('pengaturan.ruangan.index')->with('sukses', 'Ruangan disimpan.');
    }

    public function destroy(Ruangan $ruangan)
    {
        $ruangan->delete();

        return redirect()->route('pengaturan.ruangan.index')->with('sukses', "{$ruangan->nama} dihapus.");
    }
}
