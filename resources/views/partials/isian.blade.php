{{-- Satu kolom isian pada modal, dengan pesan error di bawahnya --}}
@php
    $id = $form.'-'.$nama;
    $tipe = $tipe ?? 'text';
    $milik = old('_form') === $form;
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="isian">
        <input class="input" id="{{ $id }}" name="{{ $nama }}" type="{{ $tipe }}" required
               @if ($tipe !== 'password' && $milik) value="{{ old($nama) }}" @endif
               @isset($auto) autocomplete="{{ $auto }}" @endisset
               @isset($mode) inputmode="{{ $mode }}" @endisset
               @isset($saran) list="{{ $saran }}" @endisset
               aria-describedby="{{ $id }}-err">
        @if ($tipe === 'password')
            <button type="button" class="isian-mata" data-lihat="{{ $id }}" aria-pressed="false" aria-label="Tampilkan kata sandi">@include('partials.icons', ['nama' => 'mata'])</button>
        @endif
    </div>
    @isset($petunjuk)<span class="hint">{{ $petunjuk }}</span>@endisset
    <span class="err" id="{{ $id }}-err" data-err="{{ $nama }}">@if ($milik){{ $errors->first($nama) }}@endif</span>
</div>
