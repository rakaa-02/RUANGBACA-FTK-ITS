@extends('layouts.visitor')

@section('title', 'Beranda')

@php
    $info = config('ruangbaca');
    $tentang = config('tentang');
    $maks = \App\Models\Peminjaman::MAKS_PINJAM;
    $lama = \App\Models\Peminjaman::LAMA_PINJAM;
    $denda = number_format(\App\Models\Peminjaman::DENDA_PER_HARI, 0, ',', '.');
    $kolomInfo = array_filter(['Pengumuman' => $info['pengumuman'] ?? [], 'Agenda' => $info['agenda'] ?? []]);
@endphp

@section('penuh')
{{-- warna latar berselang-seling diatur CSS, jadi tetap rapi saat ada bagian yang tersembunyi --}}
<div class="beranda">
    <div class="bagian">
        <div class="isi">
            @if (session('sukses'))<div class="alert sukses">{{ session('sukses') }}</div>@endif
            @if (session('galat'))<div class="alert galat">{{ session('galat') }}</div>@endif
            @include('publik._banner')
        </div>
    </div>

    @if ($terbaru->isNotEmpty())
        <section class="bagian" aria-labelledby="j-terbaru">
            <div class="isi">
                <div class="judul-bagian">
                    <h2 id="j-terbaru">Koleksi Terbaru</h2>
                    <a class="tautan" href="{{ route('katalog') }}">Lihat semua</a>
                </div>
                <div class="katalog-grid">
                    @foreach ($terbaru as $b)
                        @include('publik._kartu')
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($kolomInfo)
        <section class="bagian" id="informasi" aria-label="Pengumuman dan agenda">
            <div class="isi kolom-info">
                @foreach ($kolomInfo as $judul => $daftar)
                    <div>
                        <h2>{{ $judul }}</h2>
                        <ul class="bertanggal">
                            @foreach (collect($daftar)->sortByDesc('tanggal') as $item)
                                @php $tgl = \Carbon\Carbon::parse($item['tanggal']); @endphp
                                <li>
                                    <time datetime="{{ $tgl->toDateString() }}"><b>{{ $tgl->format('d') }}</b>{{ $tgl->translatedFormat('M Y') }}</time>
                                    <div>
                                        <h3>{{ $item['judul'] }}</h3>
                                        @if (filled($item['ket'] ?? null))<p>{{ $item['ket'] }}</p>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="bagian" id="faq" aria-labelledby="j-faq">
        <div class="isi">
            <h2 id="j-faq">Pertanyaan Umum</h2>
            <div class="faq">
                @if (! empty($tentang['jam_layanan']))
                    <details>
                        <summary>Kapan ruang baca buka?</summary>
                        <dl class="rinci">
                            @foreach ($tentang['jam_layanan'] as $hari => $jam)<dt>{{ $hari }}</dt><dd>{{ $jam }}</dd>@endforeach
                        </dl>
                    </details>
                @endif
                <details id="faq-pinjam">
                    <summary>Bagaimana cara meminjam buku?</summary>
                    <ol>
                        <li>Cari buku di Katalog, lalu buka halaman detailnya.</li>
                        <li>Tekan <b>Pinjam Buku</b>. Masuk atau daftar bila belum.</li>
                        <li>Tunggu petugas menyetujui pengajuan. Statusnya ada di <b>Peminjaman Saya</b>.</li>
                        <li>Ambil bukunya di ruang baca.</li>
                    </ol>
                    <p>Maksimal {{ $maks }} buku sekaligus, tanpa buku terlambat atau denda yang belum dibayar.</p>
                </details>
                <details id="faq-kembali">
                    <summary>Bagaimana cara mengembalikan buku?</summary>
                    <p>Serahkan buku kepada petugas ruang baca paling lambat {{ $lama }} hari sejak diterima. Keterlambatan dikenai denda Rp {{ $denda }} per hari.</p>
                </details>
                @if (filled($info['perpanjangan'] ?? null))
                    <details>
                        <summary>Bagaimana cara memperpanjang peminjaman?</summary>
                        <p>{{ $info['perpanjangan'] }}</p>
                    </details>
                @endif
            </div>
        </div>
    </section>

    @if (filled($info['alamat'] ?? null))
        <section class="bagian" id="lokasi" aria-labelledby="j-lokasi">
            <div class="isi">
                <h2 id="j-lokasi">Lokasi</h2>
                <p class="alamat">{{ $info['alamat'] }}</p>
                @if (\Illuminate\Support\Str::startsWith($info['peta'] ?? '', 'https://www.google.com/maps/embed'))
                    <iframe class="peta" src="{{ $info['peta'] }}" title="Peta lokasi Ruang Baca FTK" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                @endif
            </div>
        </section>
    @endif
</div>
@endsection
