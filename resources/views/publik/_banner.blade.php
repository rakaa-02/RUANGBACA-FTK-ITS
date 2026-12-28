<section class="hello ringkas">
    <h1>Ruang Baca FTK-ITS</h1>
    <p>Cari koleksi tanpa login. Masuk hanya saat ingin meminjam.</p>
    <form class="search cari-publik" method="GET" action="{{ route('katalog') }}" role="search" data-kerangka>
        <input class="input" type="search" name="q" value="{{ $q ?? '' }}" maxlength="100" placeholder="Cari judul atau pengarang" aria-label="Cari buku">
        <button class="btn" type="submit">@include('partials.icons', ['nama' => 'cari']) Cari</button>
    </form>
</section>
