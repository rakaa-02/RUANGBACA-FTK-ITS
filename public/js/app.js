/* Ruang Baca FTK — skrip kecil bersama (tanpa library) */
document.addEventListener('DOMContentLoaded', function () {
    // 1) Tabel jadi kartu di layar kecil: tiap sel diberi label dari judul kolomnya
    var labelTabel = function (akar) {
    akar.querySelectorAll('table.tbl').forEach(function (tabel) {
        var judul = Array.prototype.map.call(tabel.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
        tabel.querySelectorAll('tbody tr').forEach(function (baris) {
            Array.prototype.forEach.call(baris.children, function (sel, i) {
                if (!judul[i] || sel.hasAttribute('colspan')) return;
                sel.setAttribute('data-label', judul[i]);
                var isi = document.createElement('div');   // satu pembungkus agar isi sel tetap satu blok di tampilan kartu
                isi.className = 'sel-isi';
                while (sel.firstChild) isi.appendChild(sel.firstChild);
                sel.appendChild(isi);
            });
        });
    });
    };
    labelTabel(document);

    // Ambil ulang halaman ini lalu ganti hanya bagian [data-segar]. Hasil: true bila sudah diperbarui.
    window.rbSegarkan = function () {
        var lama = document.querySelector('[data-segar]');
        if (!lama) return Promise.resolve(true);
        // jangan menimpa isian yang sedang diketik (misalnya alasan penolakan) atau jendela konfirmasi
        var diketik = Array.prototype.some.call(lama.querySelectorAll('input:not([type=hidden]), textarea'), function (i) {
            return i.value !== i.defaultValue || i === document.activeElement;
        });
        if (diketik || document.querySelector('.modal.buka')) return Promise.resolve(false);

        return fetch(window.location.href, { credentials: 'same-origin' }).then(function (res) {
            if (!res.ok || res.redirected) return false;
            return res.text().then(function (html) {
                var baru = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-segar]');
                if (!baru) return false;
                lama.innerHTML = baru.innerHTML;
                labelTabel(lama);
                return true;
            });
        }).catch(function () { return false; });
    };

    // akun mahasiswa: cek status pengajuan tiap 10 detik
    var pantau = document.querySelector('[data-status]');
    if (pantau) {
        var tandaStatus = pantau.getAttribute('data-tanda');
        var cek = setInterval(function () {
            if (document.hidden) return;
            fetch(pantau.getAttribute('data-status'), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (res) {
                    if (res.redirected || res.status === 401 || res.status === 403) { clearInterval(cek); return null; }
                    return res.ok ? res.json() : null;
                })
                .then(function (d) {
                    if (!d || d.tanda === tandaStatus) return;
                    window.rbSegarkan().then(function (selesai) { if (selesai) tandaStatus = d.tanda; });
                })
                .catch(function () {});
        }, 10000);
    }

    // 2) Jendela konfirmasi (pengganti confirm bawaan browser) untuk form ber-atribut data-konfirmasi
    var modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = '<div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-judul">'
        + '<div class="modal-ikon" aria-hidden="true">?</div><h3 id="modal-judul"></h3><p></p>'
        + '<div class="modal-aksi"><button type="button" class="btn ghost" data-batal>Batal</button>'
        + '<button type="button" class="btn" data-ya></button></div></div>';
    document.body.appendChild(modal);
    var kotak = modal.querySelector('.modal-box'), formAktif = null;
    var tbYa = modal.querySelector('[data-ya]'), tbBatal = modal.querySelector('[data-batal]');

    function tutupModal() { modal.classList.remove('buka'); formAktif = null; }
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.hasAttribute || !f.hasAttribute('data-konfirmasi')) return;
        e.preventDefault();
        formAktif = f;
        var gaya = f.getAttribute('data-konfirmasi-gaya') || 'sky';
        kotak.className = 'modal-box ' + gaya;
        kotak.querySelector('.modal-ikon').textContent = gaya === 'danger' ? '!' : (gaya === 'green' ? '✓' : '?');
        kotak.querySelector('h3').textContent = f.getAttribute('data-konfirmasi-judul') || 'Konfirmasi';
        kotak.querySelector('p').textContent = f.getAttribute('data-konfirmasi');
        tbYa.textContent = f.getAttribute('data-konfirmasi-tombol') || 'Ya, lanjutkan';
        tbYa.className = 'btn ' + (gaya === 'sky' ? 'sky' : (gaya === 'green' ? 'green' : 'danger'));
        modal.classList.add('buka');
        (gaya === 'danger' ? tbBatal : tbYa).focus();
    }, true);
    tbYa.addEventListener('click', function () {
        var f = formAktif;
        tutupModal();
        if (!f) return;
        f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); // cegah kirim ganda
        f.submit();
    });
    tbBatal.addEventListener('click', tutupModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutupModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupModal(); });

    // Modal masuk & daftar (<dialog>: fokus terkunci, Esc menutup)
    var masuk = document.getElementById('modal-masuk');
    if (masuk && masuk.showModal) {
        var pilihTab = function (nama) {
            masuk.querySelectorAll('[data-tab-ke]').forEach(function (t) {
                t.setAttribute('aria-selected', t.getAttribute('data-tab-ke') === nama ? 'true' : 'false');
            });
            ['masuk', 'daftar', 'lupa'].forEach(function (p) { document.getElementById('panel-' + p).hidden = p !== nama; });
            masuk.querySelector('.masuk-tab').hidden = nama === 'lupa'; // "Lupa kata sandi" bukan tab
            masuk.setAttribute('data-tab', nama);
        };
        var fokus = function () {
            var el = document.querySelector('#panel-' + masuk.getAttribute('data-tab') + ' :is([data-fokus], input:not([type=hidden]):not([tabindex]))');
            if (el) el.focus();
        };
        var bukaMasuk = function () { if (!masuk.open) masuk.showModal(); fokus(); };

        document.querySelectorAll('[data-buka-masuk]').forEach(function (el) {
            el.addEventListener('click', function (e) { e.preventDefault(); bukaMasuk(); });
        });
        masuk.querySelectorAll('[data-tab-ke]').forEach(function (t) {
            t.addEventListener('click', function () { pilihTab(t.getAttribute('data-tab-ke')); fokus(); });
        });
        // pindah tampilan di dalam modal tanpa memuat halaman
        masuk.querySelectorAll('[data-ke]').forEach(function (a) {
            a.addEventListener('click', function (e) { e.preventDefault(); pilihTab(a.getAttribute('data-ke')); fokus(); });
        });
        // dibuka lagi lewat tombol "Masuk": mulai dari form masuk, bukan dari "Lupa kata sandi"
        masuk.addEventListener('close', function () { if (masuk.getAttribute('data-tab') === 'lupa') pilihTab('masuk'); });
        masuk.querySelector('[data-tutup-masuk]').addEventListener('click', function () { masuk.close(); });
        // klik di luar: tombol ditekan DAN dilepas di latar (menyeret teks keluar tidak menutup)
        var mulaiDiLatar = false;
        masuk.addEventListener('mousedown', function (e) { mulaiDiLatar = e.target === masuk; });
        masuk.addEventListener('click', function (e) { if (mulaiDiLatar && e.target === masuk) masuk.close(); });
        if (masuk.hasAttribute('data-buka')) bukaMasuk();

        masuk.querySelectorAll('form[data-ajax]').forEach(function (form) {
            var tombol = form.querySelector('[type=submit]'), label = tombol.textContent;
            var umum = form.querySelector('[data-galat]');
            var proses = function (ya) {
                form.dataset.sibuk = ya ? '1' : '';
                tombol.disabled = ya;
                tombol.textContent = ya ? tombol.getAttribute('data-label-proses') : label;
            };
            var galat = function (pesan) { umum.textContent = pesan; umum.hidden = false; };

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (form.dataset.sibuk) return;
                proses(true);
                umum.hidden = true;
                form.querySelectorAll('[data-err]').forEach(function (s) { s.textContent = ''; });
                form.querySelectorAll('[aria-invalid]').forEach(function (i) { i.removeAttribute('aria-invalid'); });

                fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (res) {
                        return res.json().catch(function () { return {}; }).then(function (data) {
                            if (res.ok) {
                                if (data.redirect) { window.location.assign(data.redirect); return; }
                                var url = new URL(window.location.href);
                                url.searchParams.delete('masuk'); url.searchParams.delete('tab'); url.hash = '';
                                window.location.replace(url.toString());
                                return;
                            }
                            proses(false);
                            if (res.status === 422 && data.errors) {
                                var pertama = null;
                                Object.keys(data.errors).forEach(function (nama) {
                                    var slot = form.querySelector('[data-err="' + nama + '"]');
                                    if (!slot) { galat(data.errors[nama][0]); return; }
                                    slot.textContent = data.errors[nama][0];
                                    var isian = form.elements[nama];
                                    isian.setAttribute('aria-invalid', 'true');
                                    pertama = pertama || isian;
                                });
                                // "konfirmasi tidak sama" tampil di kolom Ulangi kata sandi
                                var a = form.querySelector('[data-err="Password"]'), b = form.querySelector('[data-err="Password_confirmation"]');
                                if (a && b && a.textContent.indexOf('Konfirmasi') === 0) {
                                    b.textContent = a.textContent; a.textContent = '';
                                    form.elements.Password.removeAttribute('aria-invalid');
                                    form.elements.Password_confirmation.setAttribute('aria-invalid', 'true');
                                    pertama = form.elements.Password_confirmation;
                                }
                                if (pertama) pertama.focus();
                            } else if (res.status === 429) {
                                galat('Terlalu banyak percobaan. Tunggu beberapa menit lalu coba lagi.');
                            } else if (res.status === 419) {
                                galat('Halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                            } else {
                                galat('Terjadi kesalahan di server. Coba lagi.');
                            }
                        });
                    })
                    .catch(function () { proses(false); galat('Tidak bisa terhubung ke server. Periksa koneksi Anda.'); });
            });
        });
    }
    document.querySelectorAll('[data-lihat]').forEach(function (tb) {
        tb.addEventListener('click', function () {
            var isian = document.getElementById(tb.getAttribute('data-lihat'));
            var lihat = isian.type === 'password';
            isian.type = lihat ? 'text' : 'password';
            tb.setAttribute('aria-pressed', lihat ? 'true' : 'false');
            tb.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    // navbar publik: hamburger dan menu turun
    var nav = document.getElementById('vmenu'), burger = document.querySelector('.vhamburger');
    if (nav && burger) {
        var tutupTurun = function (kecuali) {
            nav.querySelectorAll('.turun > button').forEach(function (b) {
                if (b !== kecuali) b.setAttribute('aria-expanded', 'false');
            });
        };
        var aturMenu = function (buka) {
            nav.classList.toggle('buka', buka);
            burger.setAttribute('aria-expanded', buka ? 'true' : 'false');
            if (!buka) tutupTurun();
        };
        burger.addEventListener('click', function () { aturMenu(!nav.classList.contains('buka')); });
        nav.querySelectorAll('.turun > button').forEach(function (b) {
            b.addEventListener('click', function () {
                var buka = b.getAttribute('aria-expanded') !== 'true';
                tutupTurun(b);
                b.setAttribute('aria-expanded', buka ? 'true' : 'false');
            });
        });
        nav.addEventListener('click', function (e) { if (e.target.closest('a')) aturMenu(false); });
        document.addEventListener('click', function (e) { if (!e.target.closest('.vbar')) aturMenu(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') aturMenu(false); });
    }

    // tautan ke salah satu pertanyaan (#faq-...) langsung membukanya
    var bukaFaq = function (hash) {
        var d = /^#faq-[a-z]+$/.test(hash) && document.querySelector(hash);
        if (d) d.open = true;
    };
    bukaFaq(window.location.hash);
    window.addEventListener('hashchange', function () { bukaFaq(window.location.hash); });
    document.querySelectorAll('a[href*="#faq-"]').forEach(function (a) {
        a.addEventListener('click', function () { bukaFaq(a.hash); });
    });

    // kerangka loading katalog saat mencari atau pindah halaman
    var katalog = document.getElementById('katalog'), pola = document.getElementById('kerangka-katalog');
    if (katalog && pola) {
        var asli = null;
        var muat = function () {
            if (asli !== null) return;
            asli = Array.prototype.slice.call(katalog.childNodes);
            katalog.textContent = '';
            katalog.appendChild(pola.content.cloneNode(true));
        };
        document.querySelectorAll('form[data-kerangka]').forEach(function (f) { f.addEventListener('submit', muat); });
        document.addEventListener('click', function (e) {
            var a = e.target.closest('.pager a, a[data-kerangka]');
            if (a && e.button === 0 && !e.ctrlKey && !e.metaKey && !e.shiftKey) muat();
        });
        // tombol "kembali" bisa memulihkan halaman dari memori: tampilkan lagi isi aslinya
        window.addEventListener('pageshow', function () {
            if (asli === null) return;
            katalog.textContent = '';
            asli.forEach(function (n) { katalog.appendChild(n); });
            asli = null;
        });
    }

    // setelah masuk, lanjutkan peminjaman buku yang tadi dipilih (tetap minta konfirmasi)
    var lanjut = document.querySelector('form[data-lanjut]');
    if (lanjut && lanjut.requestSubmit) lanjut.requestSubmit();

    // 3) Menu samping sebagai laci pada HP dan tablet
    var tombol = document.querySelector('.menu-btn');
    if (!tombol) return;
    var body = document.body;
    function atur(buka) {
        body.classList.toggle('nav-open', buka);
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
    }
    tombol.addEventListener('click', function () { atur(!body.classList.contains('nav-open')); });
    document.querySelectorAll('[data-tutup-menu], .side-nav a').forEach(function (el) {
        el.addEventListener('click', function () { atur(false); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') atur(false); });
});
