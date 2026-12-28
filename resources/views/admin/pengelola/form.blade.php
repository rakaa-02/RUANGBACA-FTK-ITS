@extends('layouts.admin')

@section('title', $admin->exists ? 'Edit Akun' : 'Tambah Akun')
@section('heading', $admin->exists ? 'Edit Akun' : 'Tambah Akun')

@section('content')
<div class="card accent" style="max-width:760px;margin:0 auto">
    <form method="POST" action="{{ $admin->exists ? route('admin.pengelola.update', $admin) : route('admin.pengelola.store') }}" autocomplete="off">
        @csrf
        @if ($admin->exists) @method('PUT') @endif
        <div class="form-grid">
            @foreach (['username' => ['Username', 'text'], 'nama_lengkap' => ['Nama lengkap', 'text'], 'email' => ['Email', 'email']] as $nama => [$label, $tipe])
                <div class="field">
                    <label for="{{ $nama }}">{{ $label }}</label>
                    <input class="input" id="{{ $nama }}" type="{{ $tipe }}" name="{{ $nama }}" value="{{ old($nama, $admin->$nama) }}" required>
                    @error($nama)<span class="err">{{ $message }}</span>@enderror
                </div>
            @endforeach
            <div class="field">
                <label for="role">Peran</label>
                <select class="input" id="role" name="role" required>
                    @foreach (\App\Models\Admin::PERAN as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('role', $admin->exists ? $admin->peran() : 'petugas') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('role')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input class="input" id="password" type="password" name="password" autocomplete="new-password" @required(! $admin->exists)>
                <span class="hint">{{ $admin->exists ? 'Kosongkan bila tidak diubah.' : 'Minimal 8 karakter.' }}</span>
                @error('password')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="form-actions">
            <a class="btn ghost" href="{{ route('admin.pengelola.index') }}">Batal</a>
            <button class="btn" type="submit">Simpan</button>
        </div>
    </form>
</div>
@endsection
