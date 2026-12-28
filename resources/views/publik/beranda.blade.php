@extends('layouts.visitor')

@section('title', 'Beranda')

@php
    $info = config('ruangbaca');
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

    <section class="bagian" id="layanan" aria-labelledby="j-layanan">
        <div class="isi">
            <h2 id="j-layanan">Layanan</h2>
            <ul class="layanan">
                <li>
                    <span class="ico">@include('partials.icons', ['nama' => 'buku'])</span>
                    <div><h3>Peminjaman</h3><p>Ajukan dari halaman detail buku, lalu ambil di ruang baca setelah disetujui.</p></div>
                </li>
                <li>
                    <span class="ico">@include('partials.icons', ['nama' => 'pinjam'])</span>
                    <div><h3>Pengembalian</h3><p>Serahkan buku ke petugas ruang baca paling lambat {{ $lama }} hari.</p></div>
                </li>
                @if (filled($info['perpanjangan'] ?? null))
                    <li>
                        <span class="ico">@include('partials.icons', ['nama' => 'jam'])</span>
                        <div><h3>Perpanjangan</h3><p>{{ $info['perpanjangan'] }}</p></div>
                    </li>
                @endif
            </ul>
        </div>
    </section>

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

    @if (filled($info['profil'] ?? null))
        <section class="bagian" id="profil" aria-labelledby="j-profil">
            <div class="isi sempit"><h2 id="j-profil">Profil</h2><p>{{ $info['profil'] }}</p></div>
        </section>
    @endif

    <section class="bagian" id="faq" aria-labelledby="j-faq">
        <div class="isi sempit">
            <h2 id="j-faq">Pertanyaan Umum</h2>
            <div class="faq">
                @if (! empty($info['jam_buka']))
                    <details>
                        <summary>Kapan ruang baca buka?</summary>
                        <dl class="rinci">
                            @foreach ($info['jam_buka'] as $hari => $jam)<dt>{{ $hari }}</dt><dd>{{ $jam }}</dd>@endforeach
                        </dl>
                    </details>
                @endif
                <details>
                    <summary>Bagaimana cara meminjam buku?</summary>
                    <ol>
                        <li>Cari buku di Katalog, lalu buka halaman detailnya.</li>
                        <li>Tekan <b>Pinjam Buku</b>. Masuk atau daftar bila belum.</li>
                        <li>Tunggu petugas menyetujui pengajuan. Statusnya ada di <b>Peminjaman Saya</b>.</li>
                        <li>Ambil bukunya di ruang baca.</li>
                    </ol>
                    <p>Maksimal {{ $maks }} buku sekaligus, tanpa buku terlambat atau denda yang belum dibayar.</p>
                </details>
                <details>
                    <summary>Bagaimana cara mengembalikan buku?</summary>
                    <p>Serahkan buku kepada petugas ruang baca paling lambat {{ $lama }} hari sejak diterima. Keterlambatan dikenai denda Rp {{ $denda }} per hari.</p>
                </details>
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
