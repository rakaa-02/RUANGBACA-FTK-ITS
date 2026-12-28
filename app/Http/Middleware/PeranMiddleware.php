<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\Akun;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi di server. Peran: "admin", "petugas" (tabel `admin`, kolom `role`) atau "visitor" (tabel `akun`).
 * Setiap permintaan diperiksa ulang ke database, jadi akun yang dihapus atau diturunkan perannya
 * langsung kehilangan akses. Contoh: PeranMiddleware::class.':admin,petugas'
 */
class PeranMiddleware
{
    public function handle(Request $request, Closure $next, string ...$diizinkan): Response
    {
        $peran = $this->peranSaatIni($request);

        if ($peran !== null && in_array($peran, $diizinkan, true)) {
            return $next($request);
        }

        if ($peran !== null) {
            // sudah masuk tetapi bukan haknya: tindakan ditolak, halaman dikembalikan ke dashboard sendiri
            abort_unless($request->isMethod('GET'), 403, 'Anda tidak berwenang melakukan tindakan ini.');

            return redirect()->route(self::dashboard($peran));
        }

        if (array_intersect($diizinkan, ['admin', 'petugas'])) {
            return redirect()->route('admin.login');
        }

        // tamu: buka modal masuk, dan jangan hilangkan buku yang sedang dipilih
        $buku = $request->route('buku');

        return $buku
            ? redirect()->route('buku.show', ['buku' => $buku, 'masuk' => 1])
            : redirect()->route('beranda', ['masuk' => 1]);
    }

    public static function dashboard(string $peran): string
    {
        return match ($peran) {
            'admin' => 'admin.dashboard',
            'petugas' => 'admin.petugas.dashboard',
            default => 'visitor.beranda',
        };
    }

    private function peranSaatIni(Request $request): ?string
    {
        $peran = $request->session()->get('peran');
        if ($peran === null) {
            return null;
        }

        $uid = $request->session()->get('uid');

        if ($peran === 'visitor') {
            $sah = Akun::whereKey($uid)->exists() ? 'visitor' : null;
        } else {
            $sah = Admin::find($uid)?->peran();
        }

        if ($sah === null) {
            $request->session()->invalidate();
        } else {
            $request->session()->put('peran', $sah);
        }

        return $sah;
    }
}
