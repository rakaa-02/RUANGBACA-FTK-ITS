<a class="kartu-buku" href="{{ route('buku.show', $b) }}">
    <h3 title="{{ $b->judul }}">{{ $b->judul_tampil }}</h3>
    <div class="pengarang">{{ $b->pengarang ?: 'Pengarang tidak tercatat' }}</div>
    <span class="badge {{ $b->ditahan ? 'dipinjam' : 'dikembalikan' }}">{{ $b->ditahan ? 'Sedang tidak tersedia' : 'Tersedia' }}</span>
</a>
