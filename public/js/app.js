/* Animasi global (anime.js). Semua dimatikan otomatis jika pengguna memilih "kurangi gerakan". */
(function () {
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (typeof anime === 'undefined') return;

    // Notifikasi: masuk dari atas, hilang sendiri
    document.querySelectorAll('[data-toast]').forEach(function (el, i) {
        if (!calm) anime({ targets: el, translateY: [-14, 0], opacity: [0, 1], duration: 450, delay: i * 90, easing: 'easeOutCubic' });
        setTimeout(function () {
            if (el.getAttribute('role') === 'alert') return; // peringatan/galat tetap tampil
            anime({ targets: el, opacity: 0, height: 0, marginBottom: 0, paddingTop: 0, paddingBottom: 0, duration: 400, easing: 'easeInQuad', complete: function () { el.remove(); } });
        }, 4500);
    });

    // Angka berhitung naik (dashboard)
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var to = parseInt(el.dataset.count, 10) || 0;
        if (calm || to === 0) { el.textContent = to.toLocaleString('id-ID'); return; }
        var o = { v: 0 };
        anime({ targets: o, v: to, duration: 1100, easing: 'easeOutExpo', round: 1, update: function () { el.textContent = o.v.toLocaleString('id-ID'); } });
    });

    // Batang kategori tumbuh dari kiri
    if (!calm) {
        anime({ targets: '[data-bar]', width: function (el) { return el.dataset.bar + '%'; }, duration: 900, delay: anime.stagger(90, { start: 250 }), easing: 'easeOutQuart' });
    } else {
        document.querySelectorAll('[data-bar]').forEach(function (el) { el.style.width = el.dataset.bar + '%'; });
    }

    // Kartu muncul berurutan satu kali saat halaman dibuka
    if (!calm) {
        anime({ targets: '[data-stagger] > *', translateY: [16, 0], opacity: [0, 1], duration: 520, delay: anime.stagger(55), easing: 'easeOutCubic' });
        anime({ targets: '[data-pulse]', scale: [1, 1.08, 1], duration: 1800, loop: true, easing: 'easeInOutSine', delay: 1500 });
    }

    // Umpan balik tekan tombol
    document.addEventListener('pointerdown', function (e) {
        var b = e.target.closest('[data-press]');
        if (b && !calm) anime({ targets: b, scale: [1, 0.95, 1], duration: 260, easing: 'easeOutQuad' });
    });
})();
