/* Lonceng & toast pengajuan pinjam (admin/petugas). Menarik data tiap 12 detik. */
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.notif');
    if (!akar) return;

    var tombol = akar.querySelector('.notif-tombol'), badge = akar.querySelector('.notif-badge');
    var panel = akar.querySelector('.notif-panel'), daftar = akar.querySelector('.notif-daftar');
    var wadah = document.querySelector('.toasts');
    var berhenti = false, sibuk = false;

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
                if (res.redirected || res.status === 401 || res.status === 403 || res.status === 419) berhenti = true; // sesi berakhir
                if (!res.ok || res.redirected) throw new Error('gagal');
                return res.json();
            });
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

    function toast(judul, baris, url) {
        var t = el('div', 'toast'), tutup = el('button', 'toast-tutup', '×'), lihat = el('a', 'btn sm sky', 'Lihat');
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
        var mulai = function () { clearTimeout(timer); timer = setTimeout(hapus, 15000); };
        var tahan = function () { clearTimeout(timer); };
        t.addEventListener('mouseenter', tahan); t.addEventListener('focusin', tahan);
        t.addEventListener('mouseleave', mulai); t.addEventListener('focusout', mulai);
        mulai();
    }

    function tarik() {
        if (berhenti || sibuk || document.hidden) return;
        sibuk = true;
        kirim(akar.dataset.tarik).then(function (d) {
            hitung(d.belum);
            gambar(d.daftar);
            d.toast.slice(0, 3).reverse().forEach(function (n) {
                toast('Pengajuan pinjam baru', [n.nama + ' · NRP ' + n.nrp, n.judul, n.waktu], n.url);
            });
            if (d.toast.length > 3) {
                toast((d.toast.length - 3) + ' pengajuan lainnya', [], wadah.dataset.semua || d.toast[3].url);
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
    setInterval(tarik, 12000);
    document.addEventListener('visibilitychange', tarik);
});
