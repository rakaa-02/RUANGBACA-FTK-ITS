<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\View\View;

class PetugasDashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.petugas-dashboard', [
            'stats' => [
                'menunggu' => Peminjaman::menunggu()->count(),
                'disetujui' => Peminjaman::disetujui()->count(),
                'dipinjam' => Peminjaman::aktif()->count(),
                'terlambat' => Peminjaman::terlambat()->count(),
            ],
            'terbaru' => Peminjaman::menunggu()->with(['akun', 'buku'])
                ->orderBy('tanggal_permintaan')->limit(5)->get(),
        ]);
    }
}
