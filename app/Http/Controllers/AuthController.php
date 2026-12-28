<?php

namespace App\Http\Controllers;

use App\Http\Middleware\PeranMiddleware;
use App\Models\Admin;
use App\Models\Akun;
use App\Models\Buku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Dua pintu masuk terpisah; pengguna tidak pernah memilih peran:
 *   modal masuk (POST /login) → hanya tabel `akun`  (anggota: mahasiswa/siswa)
 *   /admin/login              → hanya tabel `admin` (peran admin/petugas dari kolom `role`)
 * Akun anggota tidak bisa masuk lewat /admin/login, dan sebaliknya.
 */
class AuthController extends Controller
{
    // ── Anggota ───────────────────────────────────────────────────────

    /** Tidak ada lagi halaman login anggota: arahkan ke beranda/detail buku dengan modal terbuka. */
    public function showLogin(Request $request): RedirectResponse
    {
        if ($pulang = $this->pulangBilaSudahMasuk($request)) {
            return $pulang;
        }

        $request->session()->reflash();
        $buku = $this->bukuDari($request->query('buku'));

        return $buku
            ? redirect()->route('buku.show', ['buku' => $buku, 'masuk' => 1])
            : redirect()->route('beranda', ['masuk' => 1]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        // boleh NIM atau Nickname; bila keduanya cocok dengan akun berbeda, password yang menentukan
        $akun = Akun::where('Nickname', $data['username'])->orWhere('NIM', $data['username'])->get()
            ->first(fn (Akun $a) => $this->cekPassword($data['password'], $a->Password, fn ($h) => $a->forceFill(['Password' => $h])->save()));

        if (! $akun) {
            return back()->withErrors(['username' => 'NIM/Username atau password salah.'])
                ->withInput($request->only('username', 'buku_id', '_form'));
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(['peran' => 'visitor', 'uid' => $akun->id, 'nama' => $akun->Nickname]);

        // lanjutkan ke buku yang dipilih sebelum masuk (hanya ID yang sah, bukan alamat bebas)
        if ($buku = $this->bukuDari($request->input('buku_id'))) {
            return redirect()->route('buku.show', $buku)->with('lanjut_pinjam', true);
        }

        return redirect()->route('visitor.beranda');
    }

    public function showDaftar(Request $request): View|RedirectResponse
    {
        if ($pulang = $this->pulangBilaSudahMasuk($request)) {
            return $pulang;
        }

        // ingat buku yang dipilih selama proses pendaftaran
        if ($buku = $this->bukuDari($request->query('buku'))) {
            $request->session()->put('buku_dipilih', $buku->id_buku);
        } elseif (! $request->session()->hasOldInput()) {
            $request->session()->forget('buku_dipilih');
        }

        return view('auth.daftar', [
            'fakultas' => Akun::query()->distinct()->orderBy('Fakultas')->pluck('Fakultas'),
            'buku' => $this->bukuDari($request->session()->get('buku_dipilih')),
        ]);
    }

    /** Registrasi mandiri anggota. Akun langsung aktif; peminjaman tetap perlu persetujuan petugas. */
    public function daftar(Request $request): RedirectResponse
    {
        // jebakan untuk bot: kolom tersembunyi ini harus tetap kosong
        if (filled($request->input('website'))) {
            return redirect()->route('beranda');
        }

        $request->merge(['no_telepon' => Akun::rapikanTelepon($request->input('no_telepon'))]);

        $data = $request->validate([
            'Nickname' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/', Rule::unique('akun', 'Nickname')],
            'NIM' => ['required', 'string', 'regex:/^\d{5,20}$/', Rule::unique('akun', 'NIM')],
            'Fakultas' => ['required', 'string', 'max:100'],
            'no_telepon' => ['required', 'regex:/^08\d{8,12}$/'],
            'Password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'Nickname.regex' => 'Nickname hanya boleh huruf, angka, titik, garis bawah, dan strip (tanpa spasi).',
            'Nickname.min' => 'Nickname minimal 3 karakter.',
            'Nickname.unique' => 'Nickname ini sudah dipakai. Pilih yang lain.',
            'NIM.regex' => 'NIM harus berupa angka (5–20 digit).',
            'NIM.unique' => 'NIM ini sudah terdaftar. Hubungi petugas bila itu NIM Anda.',
            'no_telepon.required' => 'Nomor telepon wajib diisi agar petugas bisa menghubungi Anda.',
            'no_telepon.regex' => 'Nomor telepon tidak valid. Contoh: 081234567890.',
            'Password.min' => 'Password minimal 8 karakter.',
            'Password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $akun = Akun::create([
            'Nickname' => $data['Nickname'],
            'NIM' => $data['NIM'],
            'Fakultas' => $data['Fakultas'],
            'no_telepon' => $data['no_telepon'],
            'Password' => Hash::make($data['Password']),
        ]);

        $buku = $this->bukuDari($request->session()->pull('buku_dipilih'));
        $tujuan = $buku
            ? redirect()->route('buku.show', ['buku' => $buku, 'masuk' => 1])
            : redirect()->route('beranda', ['masuk' => 1]);

        return $tujuan
            ->with('sukses', 'Akun berhasil dibuat. Silakan masuk.')
            ->withInput(['username' => $akun->Nickname]);
    }

    public function lupaPassword(): View
    {
        return view('auth.lupa');
    }

    // ── Petugas ───────────────────────────────────────────────────────

    public function showAdminLogin(Request $request): View|RedirectResponse
    {
        return $this->pulangBilaSudahMasuk($request) ?? view('auth.admin-login');
    }

    public function loginAdmin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $admin = Admin::where('username', $data['username'])->first();
        if (! $admin || ! $this->cekPassword($data['password'], $admin->password, fn ($h) => $admin->forceFill(['password' => $h])->save())) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $peran = $admin->peran();
        $request->session()->put(['peran' => $peran, 'uid' => $admin->id_admin, 'nama' => $admin->username]);

        return redirect()->route(PeranMiddleware::dashboard($peran));
    }

    // ── Keluar ────────────────────────────────────────────────────────

    public function logout(Request $request): RedirectResponse
    {
        $peran = $request->session()->get('peran');

        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(in_array($peran, ['admin', 'petugas'], true) ? 'admin.login' : 'beranda');
    }

    // ── Bantuan ───────────────────────────────────────────────────────

    /** Pengguna yang sudah masuk langsung dikirim ke beranda perannya. */
    private function pulangBilaSudahMasuk(Request $request): ?RedirectResponse
    {
        $peran = $request->session()->get('peran');

        return $peran ? redirect()->route(PeranMiddleware::dashboard($peran)) : null;
    }

    private function bukuDari(mixed $id): ?Buku
    {
        return is_scalar($id) && ctype_digit((string) $id) ? Buku::find((int) $id) : null;
    }

    /**
     * Mendukung password ber-hash (bcrypt) maupun teks biasa dari database lama.
     * Password teks biasa otomatis diganti hash begitu pemiliknya berhasil login.
     */
    private function cekPassword(string $input, string $tersimpan, callable $simpanHash): bool
    {
        $sudahHash = password_get_info($tersimpan)['algo'] !== null;

        if ($sudahHash) {
            return password_verify($input, $tersimpan);
        }

        if (! hash_equals($tersimpan, $input)) {
            return false;
        }

        $simpanHash(Hash::make($input));

        return true;
    }
}
