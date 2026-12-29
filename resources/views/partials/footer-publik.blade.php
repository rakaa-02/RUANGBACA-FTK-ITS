@php
    $tentang = config('tentang');
    $kontak = config('kontak');
    $alamat = filled(config('ruangbaca.alamat')) ? config('ruangbaca.alamat') : ($kontak['alamat'] ?? '');
    $logoIts = collect(['img/logo-its.svg', 'img/logo-its.png'])->first(fn ($f) => is_file(public_path($f)));
    // gambar latar biru ITS: public/img/footer-bg.jpg (atau .png / .webp)
    $latar = collect(['img/footer-bg.jpg', 'img/footer-bg.png', 'img/footer-bg.webp'])->first(fn ($f) => is_file(public_path($f)));
    $nomor = preg_replace('/\D/', '', $kontak['whatsapp'] ?? '');
    $asli = fn ($teks) => filled($teks) && ! str_contains($teks, 'contoh');
@endphp
<footer class="kaki {{ $latar ? 'berlatar' : '' }}" id="tentang" aria-label="Tentang Kami"
        @if ($latar) style="--latar: url('{{ asset($latar) }}?v={{ filemtime(public_path($latar)) }}')" @endif>
    <div class="kaki-isi">
        <div class="kaki-kolom">
            <div class="kaki-merek">
                @if ($logoIts)<img src="{{ asset($logoIts) }}" alt="Logo ITS">@endif
                <b>Ruang Baca FTK</b>
            </div>
            <p>{{ $tentang['profil'] ?? '' }}</p>

            <div class="kaki-dua">
                <div>
                    <h2>Kontak Kami</h2>
                    <ul>
                        @if (filled($alamat))<li>{{ $alamat }}</li>@endif
                        @if (filled($kontak['whatsapp'] ?? null))
                            <li>WhatsApp:
                                @if ($asli($kontak['whatsapp']))<a href="https://wa.me/{{ preg_replace('/^0/', '62', $nomor) }}" rel="noopener">{{ $kontak['whatsapp'] }}</a>
                                @else{{ $kontak['whatsapp'] }}@endif
                            </li>
                        @endif
                        @if (filled($kontak['email'] ?? null))
                            <li>Email:
                                @if ($asli($kontak['email']))<a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a>
                                @else{{ $kontak['email'] }}@endif
                            </li>
                        @endif
                    </ul>
                </div>
                @if (! empty($tentang['jam_layanan']))
                    <div>
                        <h2>Jam Layanan</h2>
                        <ul>@foreach ($tentang['jam_layanan'] as $hari => $jam)<li>{{ $hari }}: {{ $jam }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        </div>
        <p class="kaki-hak">&copy; 2026 RPL N 10. All rights reserved.</p>
    </div>
</footer>
