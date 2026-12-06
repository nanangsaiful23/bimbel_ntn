<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AkunController extends Controller
{
    public function edit()
    {
        return view('akun', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'no_wa' => ['nullable', 'string', 'max:20'],
            'password_lama' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(6)],
        ], [], ['name' => 'nama', 'password' => 'kata sandi baru', 'password_lama' => 'kata sandi lama']);

        $user->name = $data['name'];
        $user->no_wa = $data['no_wa'] ?? null;
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('sukses', 'Akun berhasil disimpan.');
    }
}
