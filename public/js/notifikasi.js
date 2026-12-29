/* Lonceng & toast pengajuan pinjam (admin/petugas). Menarik data tiap 10 detik. */
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.notif');
    if (!akar) return;

    var tombol = akar.querySelector('.notif-tombol'), badge = akar.querySelector('.notif-badge');
    var panel = akar.querySelector('.notif-panel'), daftar = akar.querySelector('.notif-daftar');
    var wadah = document.querySelector('.toasts');
    var berhenti = false, sibuk = false;
    var tanda = akar.dataset.tanda, perluSegar = false;
    var dikenal = null; // id pengajuan yang sudah pernah dilihat jendela ini

    // teks dari database selalu dimasukkan lewat textContent (aman dari XSS)
    function el(tag, kelas, teks) {
        var e = document.createElement(tag);
        if (kelas) e.className = kelas;
        if (teks !== undefined) e.textContent = teks;
        return e;
    }

    function kirim(url) {
        return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': akar.dataset.token } })
            .then(function (res) {
                if (res.redirected || res.status === 401 || res.status === 403 || res.status === 419) {
                    berhenti = true;
                    masalah('Sesi admin berakhir atau diganti akun lain di browser ini. Masuk lagi, dan pakai jendela incognito untuk akun mahasiswa.');
                    throw new Error('sesi');
                }
                if (!res.ok) {
                    return res.json().catch(function () { return {}; }).then(function (d) {
                        masalah(d.pesan || 'Notifikasi gagal dimuat (kode ' + res.status + '). Cek storage/logs/laravel.log.');
                        throw new Error('gagal');
                    });
                }
                return res.json();
            });
    }

    // kegagalan ditampilkan, tidak lagi diam-diam
    var pesanTerakhir = '';
    function masalah(pesan) {
        daftar.textContent = '';
        daftar.appendChild(el('li', 'notif-kosong', pesan));
        badge.hidden = false;
        badge.textContent = '!';
        tombol.setAttribute('aria-label', 'Notifikasi bermasalah');
        if (pesan !== pesanTerakhir) toast('Notifikasi tidak berjalan', [pesan], window.location.href, 'Muat ulang');
        pesanTerakhir = pesan;
    }

    function hitung(n) {
        badge.hidden = n === 0;
        badge.textContent = n > 99 ? '99+' : n;
        tombol.setAttribute('aria-label', n ? 'Notifikasi, ' + n + ' belum dibaca' : 'Notifikasi');
    }

    function gambar(isi) {
        daftar.textContent = '';
        if (!isi.length) { daftar.appendChild(el('li', 'notif-kosong', 'Belum ada pengajuan.')); return; }
        isi.forEach(function (n) {
            var li = el('li'), a = el('a', n.dibaca ? '' : 'baru');
            a.href = n.url;
            a.appendChild(el('b', '', n.nama + ' (' + n.nrp + ')' + (n.dibaca ? '' : ' · Baru')));
            a.appendChild(el('span', '', n.judul));
            a.appendChild(el('small', '', n.waktu + ' · ' + n.status));
            li.appendChild(a);
            daftar.appendChild(li);
        });
    }

    function toast(judul, baris, url, label) {
        var t = el('div', 'toast'), tutup = el('button', 'toast-tutup', '×'), lihat = el('a', 'btn sm sky', label || 'Lihat');
        var hapus = function () { t.classList.add('pergi'); setTimeout(function () { t.remove(); }, 200); };
        tutup.type = 'button';
        tutup.setAttribute('aria-label', 'Tutup');
        tutup.addEventListener('click', hapus);
        lihat.href = url;
        t.appendChild(tutup);
        t.appendChild(el('b', '', judul));
        baris.forEach(function (teks) { t.appendChild(el('span', '', teks)); });
        t.appendChild(lihat);
        wadah.appendChild(t);
        // hilang sendiri, kecuali sedang ditunjuk atau difokus
        var timer;
        var mulai = function () { clearTimeout(timer); timer = setTimeout(hapus, 30000); };
        var tahan = function () { clearTimeout(timer); };
        t.addEventListener('mouseenter', tahan); t.addEventListener('focusin', tahan);
        t.addEventListener('mouseleave', mulai); t.addEventListener('focusout', mulai);
        mulai();
    }

    function tarik() {
        if (berhenti || sibuk || document.hidden) return;
        sibuk = true;
        kirim(akar.dataset.tarik).then(function (d) {
            pesanTerakhir = '';
            if (d.tanda !== tanda) { tanda = d.tanda; perluSegar = true; }
            // daftar di halaman diperbarui; ditunda bila petugas sedang mengetik
            if (perluSegar && window.rbSegarkan) window.rbSegarkan().then(function (selesai) { if (selesai) perluSegar = false; });
            hitung(d.belum);
            gambar(d.daftar);
            // jendela lain (mis. di monitor kedua) mungkin sudah lebih dulu mengambil toast-nya
            var muncul = d.toast.slice();
            if (dikenal) {
                d.daftar.forEach(function (n) {
                    var sudah = muncul.some(function (t) { return t.id === n.id; });
                    if (!sudah && !dikenal[n.id] && !n.dibaca && n.status === 'Menunggu') muncul.push(n);
                });
            }
            dikenal = dikenal || {};
            d.daftar.concat(d.toast).forEach(function (n) { dikenal[n.id] = true; });
            muncul.slice(0, 3).reverse().forEach(function (n) {
                toast('Pengajuan pinjam baru', [n.nama + ' · NRP ' + n.nrp, n.judul, n.waktu], n.url);
            });
            if (muncul.length > 3) {
                toast((muncul.length - 3) + ' pengajuan lainnya', [], wadah.dataset.semua || muncul[3].url);
            }
        }).catch(function () {}).then(function () { sibuk = false; });
    }

    function buka(ya) {
        panel.hidden = !ya;
        tombol.setAttribute('aria-expanded', ya ? 'true' : 'false');
    }
    tombol.addEventListener('click', function () { buka(panel.hidden); if (!panel.hidden) tarik(); });
    document.addEventListener('click', function (e) { if (!akar.contains(e.target)) buka(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { buka(false); tombol.focus(); } });
    akar.querySelector('[data-baca-semua]').addEventListener('click', function () {
        kirim(akar.dataset.baca).then(function () {
            hitung(0);
            daftar.querySelectorAll('a.baru').forEach(function (a) {
                a.classList.remove('baru');
                var b = a.querySelector('b'); b.textContent = b.textContent.replace(' · Baru', '');
            });
        }).catch(function () {});
    });

    tarik();
    setInterval(tarik, 10000);
    document.addEventListener('visibilitychange', tarik);
});
