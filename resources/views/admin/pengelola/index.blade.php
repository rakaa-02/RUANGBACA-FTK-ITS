@extends('layouts.admin')

@section('title', 'Admin & Petugas')
@section('heading', 'Akun Admin & Petugas')

@section('content')
<div class="card">
    <div class="toolbar"><div class="left"><a class="btn" href="{{ route('admin.pengelola.create') }}">+ Tambah Akun</a></div></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Username</th><th>Nama</th><th>Email</th><th>Peran</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($daftar as $a)
                <tr>
                    <td>{{ $a->username }}</td>
                    <td>{{ $a->nama_lengkap }}</td>
                    <td>{{ $a->email }}</td>
                    <td>{{ \App\Models\Admin::PERAN[$a->peran()] }}</td>
                    <td>
                        <div class="aksi">
                            <a class="btn sm warn" href="{{ route('admin.pengelola.edit', $a) }}">Edit</a>
                            @if ($a->id_admin !== (int) session('uid'))
                                <form method="POST" action="{{ route('admin.pengelola.destroy', $a) }}"
                                      data-konfirmasi="Akun {{ $a->username }} akan dihapus permanen." data-konfirmasi-judul="Hapus akun?"
                                      data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-gaya="danger">
                                    @csrf @method('DELETE')
                                    <button class="btn sm danger" type="submit">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
</div>
@endsection
