<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Daftar tentor & akun login. Tentor tanpa email tetap bisa dijadwalkan,
 * hanya saja tidak bisa masuk ke aplikasi.
 */
class TentorController extends Controller
{
    public function index()
    {
        return view('pengaturan.tentor', [
            'users' => User::withCount('jadwals')->orderByRaw("role = 'admin' desc")->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('pengaturan.tentor-form', ['user' => new User(['role' => 'tentor', 'aktif' => true])]);
    }

    public function edit(User $user)
    {
        return view('pengaturan.tentor-form', compact('user'));
    }

    public function store(Request $request)
    {
        $user = User::create($this->validasi($request, new User));

        return redirect()->route('pengaturan.tentor.index')->with('sukses', "{$user->name} ditambahkan.");
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validasi($request, $user);
        if ($user->is($request->user())) {
            // Jangan sampai admin mengunci dirinya sendiri.
            $data['role'] = $user->role;
            $data['aktif'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return redirect()->route('pengaturan.tentor.index')->with('sukses', "Data {$user->name} disimpan.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('peringatan', 'Tidak bisa menghapus akun yang sedang dipakai.');
        }
        $user->delete();

        return redirect()->route('pengaturan.tentor.index')->with('sukses', "{$user->name} dihapus. Jadwalnya kini tanpa tentor.");
    }

    private function validasi(Request $request, User $user): array
    {
        $perluSandi = $request->filled('email') && ! $user->password;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'no_wa' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:tentor,admin'],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => [$perluSandi ? 'required' : 'nullable', Password::min(6)],
        ], [
            'password.required' => 'Isi kata sandi supaya akun bisa dipakai masuk.',
        ], ['name' => 'nama', 'password' => 'kata sandi']);
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
