/* Ruang Baca FTK — skrip kecil bersama (tanpa library) */
document.addEventListener('DOMContentLoaded', function () {
    // 1) Tabel jadi kartu di layar kecil: tiap sel diberi label dari judul kolomnya
    document.querySelectorAll('table.tbl').forEach(function (tabel) {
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
    tbYa.addEventListener('click', function () { var f = formAktif; tutupModal(); if (f) f.submit(); });
    tbBatal.addEventListener('click', tutupModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutupModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupModal(); });

    // Modal masuk anggota (<dialog>: fokus terkunci, latar tidak bisa diklik, Esc menutup)
    var masuk = document.getElementById('modal-masuk');
    if (masuk && masuk.showModal) {
        var bukaMasuk = function () { if (!masuk.open) masuk.showModal(); };
        document.querySelectorAll('[data-buka-masuk]').forEach(function (el) {
            el.addEventListener('click', function (e) { e.preventDefault(); bukaMasuk(); });
        });
        masuk.querySelector('[data-tutup-masuk]').addEventListener('click', function () { masuk.close(); });
        masuk.addEventListener('click', function (e) { if (e.target === masuk) masuk.close(); });
        if (masuk.hasAttribute('data-buka')) bukaMasuk();
    }
    document.querySelectorAll('[data-lihat]').forEach(function (cek) {
        cek.addEventListener('change', function () {
            document.getElementById(cek.getAttribute('data-lihat')).type = cek.checked ? 'text' : 'password';
        });
    });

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
