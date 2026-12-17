/*
 * Security Gate: layar penuh dimatikan (tampilan normal di semua halaman).
 * Dulu layar penuh "menetap": setelah dinyalakan, sentuhan pertama di halaman berikutnya masuk layar penuh lagi,
 * sehingga tiap pindah halaman tampilan sempat normal lalu tiba-tiba penuh. Skrip ini hanya membersihkan pilihan
 * lama di perangkat (localStorage 'sg-fullscreen') dan keluar dari layar penuh kalau masih aktif.
 */
(function () {
    try { localStorage.removeItem('sg-fullscreen'); } catch (e) {}
    var exit = document.exitFullscreen || document.webkitExitFullscreen;
    if ((document.fullscreenElement || document.webkitFullscreenElement) && exit) {
        try { var p = exit.call(document); if (p && p.catch) p.catch(function () {}); } catch (e) {}
    }
})();
