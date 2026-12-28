<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin mengelola akun admin & petugas (tabel `admin`). */
class PetugasController extends Controller
{
    public function index(): View
    {
        return view('admin.pengelola.index', ['daftar' => Admin::orderBy('username')->paginate(10)]);
    }

    public function create(): View
    {
        return view('admin.pengelola.form', ['admin' => new Admin]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['password'] = Hash::make($data['password']);
        Admin::create($data);

        return redirect()->route('admin.pengelola.index')->with('sukses', 'Akun dibuat.');
    }

    public function edit(Admin $admin): View
    {
        return view('admin.pengelola.form', compact('admin'));
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $data = $this->validasi($request, $admin);

        // admin tidak boleh menurunkan perannya sendiri, supaya selalu ada admin
        if ($admin->id_admin === (int) $request->session()->get('uid') && $data['role'] !== 'admin') {
            return back()->withInput()->withErrors(['role' => 'Anda tidak bisa mengubah peran akun sendiri.']);
        }

        if (filled($data['password'] ?? null)) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $admin->update($data);
        if ($admin->id_admin === (int) $request->session()->get('uid')) {
            $request->session()->put('nama', $admin->username);
        }

        return redirect()->route('admin.pengelola.index')->with('sukses', 'Akun diperbarui.');
    }

    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        if ($admin->id_admin === (int) $request->session()->get('uid')) {
            return back()->with('galat', 'Anda tidak bisa menghapus akun sendiri.');
        }

        $admin->delete();

        return back()->with('sukses', 'Akun dihapus.');
    }

    private function validasi(Request $request, ?Admin $admin = null): array
    {
        return $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('admin', 'username')->ignore($admin?->id_admin, 'id_admin')],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('admin', 'email')->ignore($admin?->id_admin, 'id_admin')],
            'role' => ['required', Rule::in(array_keys(Admin::PERAN))],
            'password' => [$admin ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
        ], [
            'username.unique' => 'Username ini sudah dipakai.',
            'email.unique' => 'Email ini sudah dipakai.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);
    }
}
