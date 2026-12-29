@php
    $hasSel = (bool) $selected;
    // awalan nama file salinan foto di perangkat (saveMediaCopy): no. container / pelat
    $mediaName = $hasSel ? trim(preg_replace('/[^A-Za-z0-9-]+/', '-', ($selected->ident ?? '') ?: 'cont' . $selected->contpk), '-') : 'security';
    $listUrl = route('security.gate.index', array_filter(['filter' => $filter, 'keluar' => $keluar ?? '', 'q' => $q]));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Security Gate · Morich Indo Fashion</title>
    <link rel="shortcut icon" href="{!! asset('public/css/images/morich.gif') !!}">
    {{-- aplikasi layar utama (tablet security): layar penuh tanpa bar browser, lihat GateAppController --}}
    <link rel="manifest" href="{{ route('security.gate.manifest') }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#1c1f22" media="(prefers-color-scheme: dark)">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Security Gate">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="apple-touch-icon" href="{{ asset('public/img/security-gate/apple-touch-icon.png') }}">
    <script>
        // tema gelap untuk shift malam, disimpan per perangkat
        try { if (localStorage.getItem('sg-theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (e) {}
        // daftar container disembunyikan (tablet / layar lebar), disimpan per perangkat
        try { if (localStorage.getItem('sg-list') === 'closed') document.documentElement.classList.add('sg-list-closed'); } catch (e) {}
        // daftar diperlebar (tombol di samping pencarian): hanya selama tab ini dan sampai kartu container diklik
        try { if (sessionStorage.getItem('sg-list-wide') === '1') document.documentElement.classList.add('sg-list-wide'); } catch (e) {}
        // halaman yang disiapkan di latar (prerender, lihat speculationrules) tapi baru dibuka > 20 detik kemudian: muat ulang
        // supaya data container tidak basi
        if (document.prerendering) {
            const preAt = Date.now();
            document.addEventListener('prerenderingchange', () => { if (Date.now() - preAt > 20000) location.reload(); }, { once: true });
        }
    </script>
    {{-- buka detail container lebih cepat: halaman kartu disiapkan di latar saat kartu disentuh / disorot (Chrome 121+);
         browser lain mengabaikan. Hanya link utama kartu, bukan tombol Edit / aksi lain --}}
    <script type="speculationrules">
        {"prerender": [{"where": {"selector_matches": ".sg-card__link"}, "eagerness": "moderate"}]}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- Bootstrap 5.3 (lokal) sebagai dasar; security-gate.css = komponen sg-; security-gate-bs.css = jembatan token sg- ke
         variabel Bootstrap + tampilan baru (tahap 1: daftar & kartu truk) --}}
    <link rel="stylesheet" href="{{ asset('public/bootstrap-5.3.2-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/css/security-gate.css') }}?v={{ filemtime(public_path('css/security-gate.css')) }}">
    <link rel="stylesheet" href="{{ asset('public/css/security-gate-bs.css') }}?v={{ filemtime(public_path('css/security-gate-bs.css')) }}">
    {{-- layar penuh dimatikan: skrip hanya membersihkan pilihan layar penuh lama di perangkat --}}
    <script src="{{ asset('public/js/security-fullscreen.js') }}?v={{ filemtime(public_path('js/security-fullscreen.js')) }}"></script>
</head>
<body>
<div class="sg-screen">
    <header class="sg-appbar">
        @if ($hasSel)
            <a class="sg-btn sg-btn--ghost sg-btn--icon sg-appbar__back" href="{{ $listUrl }}" aria-label="Kembali ke daftar">@include('menu.exim-export.security.partials.icon', ['name' => 'back'])</a>
        @endif
        <h1 class="sg-appbar__title">
            Security Gate
            {{-- tanggal + jam berjalan, mengikuti jam server (selisih jam perangkat dikoreksi), lihat skrip di bawah --}}
            <span class="sg-appbar__sub" id="sgClock" data-now="{{ (int) round(microtime(true) * 1000) }}">{{ now()->isoFormat('dddd, D MMM YYYY') }} · <b class="sg-mono">{{ now()->format('H:i:s') }}</b> WIB</span>
            <script>
            (function () {
                var el = document.getElementById('sgClock');
                if (!el) return;
                var offset = Number(el.dataset.now) - Date.now();
                var DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                var p = function (n) { return (n < 10 ? '0' : '') + n; };
                // jam WIB (UTC+7) dari jam server, tidak tergantung zona waktu perangkat
                function tick() {
                    var d = new Date(Date.now() + offset + 7 * 3600000);
                    el.innerHTML = DAYS[d.getUTCDay()] + ', ' + d.getUTCDate() + ' ' + MON[d.getUTCMonth()] + ' ' + d.getUTCFullYear()
                        + ' · <b class="sg-mono">' + p(d.getUTCHours()) + ':' + p(d.getUTCMinutes()) + ':' + p(d.getUTCSeconds()) + '</b> WIB';
                }
                tick();
                setInterval(tick, 1000);
            })();
            </script>
        </h1>
        {{-- truk / container dalam perjalanan pindah MIF (hilang setelah Terima kedatangan) --}}
        @include('menu.exim-export.security.partials.transit')
        <span class="sg-appbar__shift">{{ $login }}</span>
        {{-- indikator sinyal: kualitas koneksi perangkat ke server (ping berkala, skrip "indikator sinyal" di bawah);
             browser tidak bisa membaca kekuatan sinyal WiFi langsung. Ketuk = ukur ulang --}}
        <button type="button" class="sg-sig" id="sigMeter" data-level="" data-ping="{{ route('security.gate.net.ping') }}"
            aria-label="Sinyal: mengukur" title="Sinyal: mengukur...">
            <span class="sg-sig__bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            <span class="sg-sig__text" data-sig-text>…</span>
        </button>
        {{-- muncul kalau browser siap menginstal aplikasi (HTTPS + manifest + service worker), lihat GateAppController --}}
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" id="btnInstall" aria-label="Instal aplikasi Security Gate" title="Instal aplikasi" hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'download'])</button>
        <a class="sg-btn sg-btn--ghost sg-btn--icon" href="{{ route('security.gate.calendar') }}" aria-label="Kalender ECA container" title="Kalender ECA">@include('menu.exim-export.security.partials.icon', ['name' => 'calendar'])</a>
        @if ($dockBadge)
            {{-- pintu: angka = pintu terisi / jumlah pintu (pos MIF security) --}}
            <a class="sg-btn sg-btn--ghost sg-btn--icon sg-appbar__dock" href="{{ route('security.gate.dock') }}" aria-label="Pintu, {{ $dockBadge }} terisi" title="Pintu">
                @include('menu.exim-export.security.partials.icon', ['name' => 'dock'])<span class="sg-appbar__badge">{{ $dockBadge }}</span>
            </a>
        @endif
        {{-- tes koneksi perangkat ke server: upload lambat karena WiFi atau server (dialog #netTest); disembunyikan sementara --}}
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" id="btnNetTest" hidden aria-label="Tes koneksi ke server" title="Tes koneksi">@include('menu.exim-export.security.partials.icon', ['name' => 'wifi'])</button>
        {{-- scan QR container stuffing: tombol disembunyikan (tombol Scan di daftar sudah dihapus); scanner barcode HID tetap jalan --}}
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-stf-open hidden aria-label="Scan QR container stuffing" title="Scan stuffing">@include('menu.exim-export.security.partials.icon', ['name' => 'qr'])</button>
        {{-- salinan foto / video yang diunggah ikut diunduh ke folder Download perangkat (saveMediaCopy di bawah) --}}
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" id="btnMediaCopy" aria-pressed="true" aria-label="Matikan simpan foto ke perangkat" title="Simpan foto ke perangkat: nyala">
            <span data-copy-icon="on">@include('menu.exim-export.security.partials.icon', ['name' => 'download'])</span>
            <span data-copy-icon="off" hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'download-off'])</span>
        </button>
        {{-- suara dialog konfirmasi / alert, disimpan per perangkat (dialogSound di bawah) --}}
        {{-- tombol suara disembunyikan dari header (security-gate.css .sg-appbar__hidden); fungsinya tetap --}}
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon sg-appbar__hidden" id="btnSound" aria-pressed="true" aria-label="Matikan suara dialog" title="Suara dialog: nyala">
            <span data-sound-icon="on">@include('menu.exim-export.security.partials.icon', ['name' => 'sound'])</span>
            <span data-sound-icon="off" hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'mute'])</span>
        </button>
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" id="btnTheme" aria-label="Ganti tema terang/gelap">
            <span data-theme-icon="moon">@include('menu.exim-export.security.partials.icon', ['name' => 'moon'])</span>
            <span data-theme-icon="sun" hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'sun'])</span>
        </button>
        <a class="sg-btn sg-btn--ghost sg-btn--icon" href="{{ route('security.gate.logout') }}" aria-label="Keluar">@include('menu.exim-export.security.partials.icon', ['name' => 'logout'])</a>
    </header>

    <div class="sg-split {{ $hasSel ? 'has-selection' : '' }}">
        {{-- Daftar container dari shipment plan --}}
        <div class="sg-split__list" id="sgList">
            {{-- handle di tepi kanan daftar (tablet & layar lebar): perlebar daftar (detail disembunyikan) / kembali default;
                 klik kartu = kembali ke tampilan default --}}
            <div class="sg-wide-handle">
                <button type="button" id="btnListWide" aria-pressed="false" aria-controls="sgList" aria-label="Perlebar daftar container" title="Perlebar daftar">
                    <span data-wide-icon="expand">@include('menu.exim-export.security.partials.icon', ['name' => 'next'])</span>
                    <span data-wide-icon="shrink" hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'back'])</span>
                </button>
            </div>
            <div class="sg-main">
                {{-- setelah Batalkan truk / container (partials/cancel): pesan dari server disimpan sementara di sessionStorage --}}
                @if (request('cancelled'))
                    <div class="sg-alert sg-alert--ok" id="cancelledAlert" role="status">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'check'])
                        <div><strong>Truk / container dibatalkan</strong><span data-cancel-msg>Carton sudah dikeluarkan dan stuffing dikembalikan seperti semula.</span></div>
                    </div>
                    <script>
                        try { const m = sessionStorage.getItem('sg-cancel-msg'); if (m) { document.querySelector('[data-cancel-msg]').textContent = m; sessionStorage.removeItem('sg-cancel-msg'); } } catch (e) {}
                    </script>
                @endif
                <div class="sg-alert sg-alert--danger" id="offlineAlert" role="status" hidden>
                    @include('menu.exim-export.security.partials.icon', ['name' => 'wifi-off'])
                    <div><strong>Offline</strong>Data belum bisa dikirim. Tunggu sinyal kembali.</div>
                </div>

                @unless ($ready)
                    <div class="sg-alert sg-alert--warn" role="status">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
                        <div>
                            <strong>Gate in, edit & catat keluar belum bisa dipakai</strong>
                            Struktur database belum lengkap{{ $missing ? ': kolom ' . implode(', ', $missing) . ' belum ada di table cont' : ' (table ' . 'cont_gate_history' . ')' }}. Hubungi IT. Daftar container tetap bisa dilihat.
                        </div>
                    </div>
                @endunless

                {{-- pencarian + filter menempel di atas daftar saat discroll (.sg-listbar) --}}
                <span class="sg-listbar__sentinel" aria-hidden="true"></span>
                <div class="sg-listbar">
                <div class="stf-row">
                    <form method="get" action="{{ route('security.gate.index') }}" role="search">
                        <input type="hidden" name="filter" value="{{ $filter }}">
                        @if (($keluar ?? '') !== '')
                            <input type="hidden" name="keluar" value="{{ $keluar }}">
                        @endif
                        <label class="sg-search">
                            @include('menu.exim-export.security.partials.icon', ['name' => 'search'])
                            <input type="search" class="form-control" name="q" value="{{ $q }}" placeholder="Cari no. container, pelat truk, atau shipment" aria-label="Cari container">
                        </label>
                    </form>
                </div>

                {{-- filter Waktu (status kedatangan) & Lokasi (cont.mif_tiba, gabungan tampil di MIF 1 & MIF 2; tersimpan di session) --}}
                <div class="sg-filters" aria-label="Filter container">
                    @include('menu.exim-export.security.partials.filter-menu', [
                        'name' => 'waktu', 'icon' => 'clock', 'label' => 'Waktu kedatangan',
                        'items' => collect($filters)->map(fn($label, $key) => [
                            'href' => route('security.gate.index', array_filter(['filter' => $key, 'q' => $q])),
                            'label' => $label, 'count' => $counts[$key], 'active' => $filter === $key,
                        ])->values()->all(),
                    ])
                    @if (!empty($lokFilters))
                        @include('menu.exim-export.security.partials.filter-menu', [
                            'name' => 'lokasi', 'icon' => 'pin', 'label' => 'Lokasi', 'isSet' => (string) $lokasi !== '',
                            'items' => collect($lokFilters)->map(fn($label, $key) => [
                                'href' => route('security.gate.index', array_filter(['filter' => $filter, 'q' => $q]) + ['lok' => $key]),
                                'label' => $key === '' ? 'Semua lokasi' : $label, 'count' => $lokCounts[$key] ?? 0,
                                'active' => (string) $lokasi === (string) $key,
                            ])->values()->all(),
                        ])
                    @endif
                </div>
                {{-- rincian Sudah keluar (GateController::KELUAR_FILTERS): jumlah semua = Sudah keluar = tab Container Packing --}}
                @if (!empty($keluarFilters))
                    <nav class="sg-chips sg-keluar" aria-label="Rincian sudah keluar">
                        @foreach ($keluarFilters as $key => $label)
                            <a class="sg-chip {{ (string) $keluar === (string) $key ? 'is-active' : '' }}"
                                href="{{ route('security.gate.index', array_filter(['filter' => $filter, 'keluar' => $key, 'q' => $q])) }}"
                                @if ($key === 'dianggap') title="Tiba lebih dari {{ $assumedDays ?? 7 }} hari lalu (atau sebelum {{ $assumedBefore->isoFormat('D MMM YYYY') }}) & tidak tercatat gate out" @endif
                                @if ((string) $keluar === (string) $key) aria-current="true" @endif>
                                {{ $label }} <span class="sg-chip__count">{{ $keluarCounts[$key] ?? 0 }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
                </div>

                {{-- kartu 1 / 2 / 3 kolom mengikuti lebar panel daftar (security-gate.css .sg-cards) --}}
                <div class="sg-cards">
                @forelse ($containers as $c)
                    @include('menu.exim-export.security.partials.card', ['c' => $c])
                @empty
                    <div class="sg-empty">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'truck'])
                        <strong>Tidak ada container</strong>
                        {{ $q !== '' ? 'Tidak ada yang cocok dengan "' . $q . '".' : 'Belum ada container ' . Str::lower($filters[$filter] ?? '') . ' dari shipment plan.' }}
                    </div>
                @endforelse
                </div>
            </div>
        </div>
        {{-- posisi scroll daftar kiri tetap saat pindah container (halaman dimuat ulang tiap klik kartu): disimpan di
             sessionStorage per filter / pencarian / lokasi, dipulihkan di sini sebelum halaman tampil (tanpa loncat) --}}
        <script>
        (function () {
            const list = document.getElementById('sgList');
            const KEY = 'sg-list-scroll';
            const ctx = @json(($filter ?? '') . '|' . ($q ?? '') . '|' . ($lokasi ?? ''));
            const hasSel = @json($hasSel);
            const read = () => { try { const v = JSON.parse(sessionStorage.getItem(KEY) || 'null'); return v && v.ctx === ctx ? v : null; } catch (e) { return null; } };
            const save = () => {
                try {
                    const prev = read() || {};
                    // daftar tersembunyi (HP saat container terpilih / daftar ditutup): posisi daftar terakhir dipertahankan;
                    // HP: daftar = scroll halaman (hanya saat daftar tampil, tanpa container terpilih)
                    const shown = list.clientHeight > 0;
                    sessionStorage.setItem(KEY, JSON.stringify({ ctx, list: shown ? list.scrollTop : (prev.list || 0),
                        win: hasSel || !shown ? (prev.win || 0) : window.scrollY }));
                } catch (e) {}
            };
            const restore = () => {
                const v = read();
                if (v) {
                    list.scrollTop = v.list || 0;
                    if (!hasSel && v.win) window.scrollTo(0, v.win);
                }
                // belum ada posisi tersimpan (mis. dibuka dari scan QR): kartu terpilih dibuat terlihat
                const sel = list.querySelector('.sg-card.is-selected');
                if (sel && list.scrollHeight > list.clientHeight) {
                    const lr = list.getBoundingClientRect(), cr = sel.getBoundingClientRect();
                    if (cr.top < lr.top || cr.bottom > lr.bottom) list.scrollTop += cr.top - lr.top - lr.height / 3;
                }
            };
            restore();
            // halaman disiapkan di latar (prerender) sebelum diketuk: pulihkan lagi dengan posisi terakhir saat dibuka
            document.addEventListener('prerenderingchange', restore, { once: true });
            let t;
            const onScroll = () => { clearTimeout(t); t = setTimeout(save, 100); };
            list.addEventListener('scroll', onScroll, { passive: true });
            window.addEventListener('scroll', onScroll, { passive: true });
            // simpan pas saat kartu diketuk / halaman ditinggal
            list.addEventListener('pointerdown', save, { passive: true });
            window.addEventListener('pagehide', save);
        })();
        </script>

        {{-- Detail: form gate in / ringkasan kedatangan --}}
        <div class="sg-split__detail">
            {{-- handle di tepi panel: buka / tutup daftar container (hanya tablet & layar lebar; di HP daftar dan form sudah bergantian) --}}
            <div class="sg-pane-handle">
                <button type="button" id="btnList" aria-controls="sgList" aria-expanded="true" aria-label="Sembunyikan daftar container" title="Sembunyikan daftar">
                    <span data-pane-icon="close">@include('menu.exim-export.security.partials.icon', ['name' => 'back'])</span>
                    <span data-pane-icon="open">@include('menu.exim-export.security.partials.icon', ['name' => 'next'])</span>
                </button>
            </div>
            @if (!$hasSel)
                <div class="sg-main">
                    <div class="sg-empty">
                        <strong>Pilih container</strong>
                        Ketuk container di daftar untuk mencatat kedatangan.
                        <p class="sg-list-reopen"><button type="button" class="sg-btn" data-list-open>@include('menu.exim-export.security.partials.icon', ['name' => 'sidebar']) Tampilkan daftar container</button></p>
                    </div>
                </div>
            @elseif ($selected->arrived_at && !$editing)
                @include('menu.exim-export.security.partials.done')
            @elseif (!$ready)
                <div class="sg-main">
                    <div class="sg-alert sg-alert--danger" role="alert">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
                        <div><strong>Gate in belum bisa dipakai</strong>Kolom data gate di table container belum lengkap. Hubungi IT.</div>
                    </div>
                </div>
            @else
                @include('menu.exim-export.security.partials.form')
            @endif
        </div>
    </div>
</div>

{{-- truk / container batal: tombol di kartu daftar, satu dialog untuk halaman (partials/cancel) --}}
@if ($ready && ($cancelReady ?? false))
    @include('menu.exim-export.security.partials.cancel')
@endif

@if ($ready && ($hasSel || ($cancelReady ?? false)))
    {{-- Scanner ID card karyawan (kamera live, tanpa upload foto). Kamera live butuh HTTPS / izin kamera Chrome;
         tanpa kamera: cari nama / NRK --}}
    <div class="sg-scan" id="scanner" role="dialog" aria-modal="true" aria-labelledby="scanTitle" hidden
        data-url="{{ route('security.gate.employee') }}" data-search-url="{{ route('security.gate.employee.search') }}" data-lib="{{ asset('public/js/vendor/jsQR.min.js') }}">
        <div class="sg-scan__panel">
            <div class="sg-scan__head">
                <h2 class="sg-scan__title" id="scanTitle">Scan ID card<small data-scan-title></small></h2>
                <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-scan-close aria-label="Tutup scanner">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
            </div>
            <div class="sg-scan__view" data-scan-live hidden>
                <video playsinline muted></video>
                <span class="sg-scan__frame"></span>
            </div>
            <p class="sg-scan__status" data-scan-status role="status"></p>
            {{-- tanpa ID card / QR rusak: cari nama atau NRK; NRK + Enter (juga scanner barcode) langsung dipilih --}}
            {{-- cari nama / NRK disembunyikan sementara (hapus hidden untuk memunculkan lagi) --}}
            <form class="sg-scan__manual" data-scan-manual novalidate hidden>
                <label class="sg-label" for="scanNrk">Cari nama / NRK</label>
                <div class="sg-scan__row">
                    <input class="sg-input" id="scanNrk" type="search" autocomplete="off" placeholder="Nama atau NRK, mis. 003940">
                    <button type="submit" class="sg-btn">Cari</button>
                </div>
                <p class="sg-scan__note" data-scan-warn hidden></p>
                <ul class="sg-scan__results" data-scan-results hidden></ul>
            </form>
        </div>
    </div>
@endif

{{-- Tes koneksi: latensi, upload (potongan 1 MB seperti upload foto / video), download, waktu proses server,
     plus laporan lengkap (detail jaringan, perangkat, server, perbandingan, saran) yang bisa disalin untuk IT --}}
<div class="sg-scan" id="netTest" role="dialog" aria-modal="true" aria-labelledby="netTestTitle" hidden
    data-ping="{{ route('security.gate.net.ping') }}" data-upload="{{ route('security.gate.net.upload') }}"
    data-download="{{ route('security.gate.net.download') }}" data-result="{{ route('security.gate.net.result') }}"
    data-chunk="{{ \App\Http\Controllers\Security\GateController::chunkSize() }}">
    <div class="sg-scan__panel sg-net">
        <div class="sg-scan__head">
            <h2 class="sg-scan__title" id="netTestTitle">Tes koneksi<small>Perangkat ini ke server Security Gate</small></h2>
            <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-net-close aria-label="Tutup">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
        </div>
        <p class="sg-hint" style="margin:0">Lakukan di tempat biasa mengambil foto / video (mis. pos gerbang). Tes mengirim ±6 MB data uji dan tidak menyimpan apa pun.</p>
        <div class="sg-net__grid">
            <div class="sg-net__item"><span>Latensi</span><strong data-net="latency">-</strong></div>
            <div class="sg-net__item"><span>Upload</span><strong data-net="upload">-</strong></div>
            <div class="sg-net__item"><span>Download</span><strong data-net="download">-</strong></div>
            <div class="sg-net__item"><span>Proses server</span><strong data-net="server">-</strong></div>
        </div>
        <p class="sg-scan__status" data-net-status role="status"></p>
        <div class="sg-alert" data-net-verdict hidden>
            <span data-net-icon></span>
            <div><strong data-net-title></strong><span data-net-text></span></div>
        </div>
        {{-- laporan lengkap, diisi JS setelah tes selesai --}}
        <div class="sg-net__report" data-net-report hidden></div>
        <div class="sg-net__actions">
            <button type="button" class="sg-btn sg-btn--lg" data-net-copy hidden>Salin laporan</button>
            <button type="button" class="sg-btn sg-btn--primary sg-btn--lg" data-net-start>Mulai tes</button>
        </div>
    </div>
</div>
<template data-icon-wifi>@include('menu.exim-export.security.partials.icon', ['name' => 'wifi'])</template>
<template data-icon-warn>@include('menu.exim-export.security.partials.icon', ['name' => 'warn'])</template>
<script>
// Indikator sinyal di header: tiap 10 detik 3 ping kecil ke server (net-test/ping), waktu jaringan = total - server_ms.
// Hijau (4 bar) = bagus, kuning (2-3 bar) = sedang, merah (1 bar) = buruk / offline. Berhenti saat tab tidak terlihat.
(function () {
    const el = document.getElementById('sigMeter');
    if (!el) return;
    const text = el.querySelector('[data-sig-text]');
    const PINGS = 3, TIMEOUT = 4000, EVERY = 10000;
    let timer = null, running = false;

    async function ping() {
        const ctl = new AbortController();
        const t = setTimeout(() => ctl.abort(), TIMEOUT);
        const start = performance.now();
        try {
            const res = await fetch(el.dataset.ping + '?t=' + Date.now(), { cache: 'no-store', signal: ctl.signal, headers: { 'Accept': 'application/json' } });
            const total = performance.now() - start;
            // server terjangkau walau balasan bukan JSON (mis. sesi habis -> halaman login): tetap dihitung tersambung
            const json = await res.json().catch(() => ({}));
            if (res.status >= 500) return null;
            return Math.max(1, total - (Number(json.server_ms) || 0));
        } catch (e) {
            return null;
        } finally {
            clearTimeout(t);
        }
    }

    function show(level, bars, label, detail) {
        el.dataset.level = level;
        el.dataset.bars = bars;
        text.textContent = label;
        el.title = 'Sinyal ' + detail + '\nKetuk untuk ukur ulang';
        el.setAttribute('aria-label', 'Sinyal ' + detail);
    }

    async function measure() {
        if (running) return;
        running = true;
        el.classList.add('is-measuring');
        try {
            if (!navigator.onLine) {
                show('bad', 1, 'Offline', 'buruk: perangkat offline');
                return;
            }
            const ms = [];
            let fail = 0;
            for (let i = 0; i < PINGS; i++) {
                const v = await ping();
                if (v === null) fail++; else ms.push(v);
            }
            if (!ms.length) {
                show('bad', 1, 'Putus', 'buruk: server tidak terjangkau');
                return;
            }
            ms.sort((a, b) => a - b);
            const rtt = Math.round(ms[Math.floor(ms.length / 2)]);
            const lost = fail ? ` · ${fail}/${PINGS} gagal` : '';
            if (fail === 0 && rtt <= 150) show('good', 4, rtt + ' ms', `bagus: ${rtt} ms`);
            else if (fail <= 1 && rtt <= 300) show('mid', 3, rtt + ' ms', `sedang: ${rtt} ms${lost}`);
            else if (fail <= 1 && rtt <= 700) show('mid', 2, rtt + ' ms', `sedang: ${rtt} ms${lost}`);
            else show('bad', 1, rtt + ' ms', `buruk: ${rtt} ms${lost}`);
        } finally {
            running = false;
            el.classList.remove('is-measuring');
        }
    }

    function schedule() {
        clearInterval(timer);
        timer = document.hidden ? null : setInterval(measure, EVERY);
    }

    el.addEventListener('click', measure);
    window.addEventListener('online', measure);
    window.addEventListener('offline', measure);
    document.addEventListener('visibilitychange', () => { schedule(); if (!document.hidden) measure(); });
    if (navigator.connection && navigator.connection.addEventListener) navigator.connection.addEventListener('change', measure);
    schedule();
    measure();
})();

// Tes koneksi (ikon WiFi di header). Per request diukur waktu total di perangkat dan waktu proses server (server_ms,
// dikirim server); selisihnya = waktu jaringan. Upload memakai potongan sama dengan upload foto / video (CHUNK_SIZE).
// Setelah selesai tampil laporan lengkap + tombol Salin laporan (teks untuk dikirim ke IT).
(function () {
    const dlg = document.getElementById('netTest');
    const openBtn = document.getElementById('btnNetTest');
    if (!dlg || !openBtn) return;
    const $ = sel => dlg.querySelector(sel);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const chunk = parseInt(dlg.dataset.chunk, 10) || 1048576;
    const UPLOAD_CHUNKS = 4, DOWNLOAD_MB = 2, PINGS = 8;
    let running = false, reportText = '';


    const set = (k, v) => { $(`[data-net="${k}"]`).textContent = v; };
    const status = (t, cls) => { const el = $('[data-net-status]'); el.textContent = t || ''; el.className = 'sg-scan__status' + (cls ? ' is-' + cls : ''); };
    const median = a => { const b = [...a].sort((x, y) => x - y); return b.length ? b[Math.floor(b.length / 2)] : 0; };
    const mean = a => a.length ? a.reduce((x, y) => x + y, 0) / a.length : 0;
    const mbps = (bytes, ms) => ms > 0 ? (bytes * 8 / 1e6) / (ms / 1000) : 0;
    const fmt = (n, d = 1) => n === null || n === undefined || isNaN(n) ? '-' : Number(n).toLocaleString('id-ID', { maximumFractionDigits: d, minimumFractionDigits: d });
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const durText = sec => sec === null ? '-' : (sec >= 60 ? Math.floor(sec / 60) + ' menit ' : '') + (sec % 60) + ' detik';

    function randomBlob(size) {
        const buf = new Uint8Array(size);
        for (let i = 0; i < size; i += 65536) crypto.getRandomValues(buf.subarray(i, Math.min(size, i + 65536)));
        return new Blob([buf], { type: 'application/octet-stream' });
    }

    async function timed(url, opts) {
        const t0 = performance.now();
        const res = await fetch(url, Object.assign({ cache: 'no-store', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } }, opts));
        if (!res.ok) throw new Error(res.status === 419 ? 'Sesi habis. Muat ulang halaman lalu tes lagi.' : 'Server membalas ' + res.status + '.');
        const isJson = (res.headers.get('Content-Type') || '').includes('json');
        const body = isJson ? await res.json() : await res.arrayBuffer();
        return { ms: performance.now() - t0, body };
    }

    // info perangkat dari browser. Model & versi Android akurat lewat Client Hints (Chrome), baterai / penyimpanan /
    // memori kalau browser menyediakan; yang tidak tersedia ditampilkan "tidak tersedia".
    async function deviceInfo() {
        const c = navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;
        const ua = navigator.userAgent;
        const d = {
            type: c && c.type ? c.type : null,                         // wifi / cellular / ethernet
            effective: c && c.effectiveType ? c.effectiveType : null,  // 4g / 3g / ...
            downlink: c && c.downlink ? c.downlink : null,             // perkiraan Mbps dari browser
            rtt: c && c.rtt ? c.rtt : null,
            saveData: !!(c && c.saveData),
            os: (ua.match(/Android\s([\d.]+)/) ? 'Android ' + ua.match(/Android\s([\d.]+)/)[1] : (navigator.platform || '-')),
            browser: (ua.match(/Chrome\/([\d.]+)/) ? 'Chrome ' + ua.match(/Chrome\/([\d.]+)/)[1] : '-'),
            model: null,
            cores: navigator.hardwareConcurrency || null,
            ramGb: navigator.deviceMemory || null,                     // perkiraan, dibulatkan browser (maks 8)
            screen: `${screen.width}×${screen.height} @${window.devicePixelRatio || 1}x`,
            viewport: `${window.innerWidth}×${window.innerHeight}`,
            lang: navigator.language || '-',
            tz: (Intl.DateTimeFormat().resolvedOptions().timeZone) || '-',
            protocol: location.protocol.replace(':', '').toUpperCase(),
            standalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
            touch: navigator.maxTouchPoints || 0,
            heapMb: performance.memory ? Math.round(performance.memory.usedJSHeapSize / 1048576) : null,
            heapLimitMb: performance.memory ? Math.round(performance.memory.jsHeapSizeLimit / 1048576) : null,
            battery: null, charging: null, storageUsedMb: null, storageQuotaMb: null,
            pageLoadMs: null, ua: ua,
        };
        try {
            if (navigator.userAgentData && navigator.userAgentData.getHighEntropyValues) {
                const h = await navigator.userAgentData.getHighEntropyValues(['model', 'platformVersion', 'fullVersionList']);
                if (h.model) d.model = h.model;
                if (h.platform === 'Android' && h.platformVersion) d.os = 'Android ' + h.platformVersion;
                const chrome = (h.fullVersionList || []).find(b => /Chrome/.test(b.brand));
                if (chrome) d.browser = 'Chrome ' + chrome.version;
            }
        } catch (e) {}
        try {
            if (navigator.getBattery) {
                const b = await navigator.getBattery();
                d.battery = Math.round(b.level * 100);
                d.charging = b.charging;
            }
        } catch (e) {}
        try {
            if (navigator.storage && navigator.storage.estimate) {
                const st = await navigator.storage.estimate();
                d.storageUsedMb = Math.round((st.usage || 0) / 1048576);
                d.storageQuotaMb = Math.round((st.quota || 0) / 1048576);
            }
        } catch (e) {}
        try {
            const nav = performance.getEntriesByType('navigation')[0];
            if (nav) d.pageLoadMs = Math.round(nav.loadEventEnd || nav.domContentLoadedEventEnd || 0) || null;
        } catch (e) {}
        return d;
    }

    function judge(r) {
        const serverShare = r.upTotal ? r.upServer / r.upTotal : 0;
        const videoSec = r.upMbps > 0 ? Math.round(20 * 8 / r.upMbps) : null;   // video ±20 MB setelah kompres
        let type, title, text, tips;
        if (r.serverAvg >= 800 || serverShare >= 0.5) {
            type = 'danger'; title = 'Server lambat';
            text = `Server butuh rata-rata ${fmt(r.serverAvg, 0)} ms untuk memproses tiap potongan (${Math.round(serverShare * 100)}% dari waktu upload). WiFi bukan penyebab utama.`;
            tips = ['Hubungi IT: cek beban CPU, RAM & swap server (lihat Info server di bawah).', 'Ulangi tes beberapa menit lagi untuk memastikan.'];
        } else if (r.upMbps < 10 || r.latency > 150 || r.failed > 0) {
            type = 'warn'; title = 'WiFi lambat';
            text = `Upload hanya ${fmt(r.upMbps)} Mbps${r.latency > 150 ? `, latensi ${fmt(r.latency, 0)} ms` : ''}${r.failed ? `, ${r.failed} ping gagal` : ''}; server memproses cepat (${fmt(r.serverAvg, 0)} ms/potongan).`;
            tips = ['Ulangi tes di dekat access point. Kalau jadi cepat, sinyal di lokasi ini lemah.',
                'Pastikan perangkat tersambung WiFi 5 GHz (bukan 2.4 GHz) dan sinyalnya penuh.',
                'Bandingkan dengan perangkat lain di lokasi yang sama (lihat Perbandingan).',
                'Kalau tetap lambat: minta IT pasang access point / repeater di dekat pos.'];
        } else {
            type = 'ok'; title = 'Koneksi baik';
            text = `Upload ${fmt(r.upMbps)} Mbps, server ${fmt(r.serverAvg, 0)} ms/potongan.`;
            tips = ['Tidak perlu tindakan. Kalau upload masih terasa lambat, tes ulang tepat di lokasi pengambilan foto / video.'];
        }
        if (r.jitter > 50) tips.push(`Latensi tidak stabil (jitter ${fmt(r.jitter, 0)} ms): sinyal naik-turun / gangguan WiFi.`);
        return { type, title, text, tips, videoSec, serverShare };
    }

    function showVerdict(v) {
        const box = $('[data-net-verdict]');
        box.className = 'sg-alert ' + (v.type === 'ok' ? 'sg-alert--ok' : v.type === 'warn' ? 'sg-alert--warn' : 'sg-alert--danger');
        $('[data-net-icon]').innerHTML = document.querySelector(v.type === 'ok' ? '[data-icon-check]' : '[data-icon-warn]').innerHTML;
        $('[data-net-title]').textContent = v.title;
        $('[data-net-text]').textContent = v.text + (v.videoSec !== null ? ` Perkiraan upload video 20 MB: ±${durText(v.videoSec)}.` : '');
        box.hidden = false;
    }

    // laporan lengkap: tabel HTML di modal + teks polos untuk tombol Salin laporan
    function renderReport(r, v, extra) {
        const dev = r.device, info = r.info || {};
        const kv = rows => `<dl class="sg-net__kv">${rows.map(([k, val]) => `<dt>${esc(k)}</dt><dd>${val}</dd>`).join('')}</dl>`;
        const sec = (title, body) => `<section class="sg-net__sec"><h3>${esc(title)}</h3>${body}</section>`;
        const memUsed = info.mem_total && info.mem_avail !== null ? info.mem_total - info.mem_avail : null;
        const html = [];

        html.push(sec('Detail jaringan', kv([
            ['Latensi (min / median / maks)', `${fmt(r.pingMin, 0)} / ${fmt(r.latency, 0)} / ${fmt(r.pingMax, 0)} ms`],
            ['Jitter (naik-turun latensi)', `${fmt(r.jitter, 0)} ms ${r.jitter > 50 ? '<b class="sg-net__bad">tidak stabil</b>' : ''}`],
            ['Ping gagal', `${r.failed} dari ${PINGS}`],
            ['Upload rata-rata', `${fmt(r.upMbps)} Mbps (tercepat ${fmt(r.upBest)} · terlambat ${fmt(r.upWorst)} Mbps)`],
            ['Download', `${fmt(r.downMbps)} Mbps (${DOWNLOAD_MB} MB dalam ${fmt(r.downMs / 1000, 2)} detik)`],
            ['Porsi waktu server di upload', `${Math.round(v.serverShare * 100)}%`],
            ['Perkiraan upload video 20 MB', `±${durText(v.videoSec)}`],
        ]) + `<table class="sg-net__table"><thead><tr><th>Potongan</th><th>Total</th><th>Jaringan</th><th>Server</th><th>Kecepatan</th></tr></thead><tbody>${
            r.chunks.map((c, i) => `<tr><td>${i + 1} (${fmt(chunk / 1048576, 0)} MB)</td><td>${fmt(c.ms, 0)} ms</td><td>${fmt(c.ms - c.server, 0)} ms</td><td>${fmt(c.server, 0)} ms</td><td>${fmt(c.mbps)} Mbps</td></tr>`).join('')
        }</tbody></table>`));

        const na = 'tidak tersedia';
        const upTxt = sec2 => { if (!sec2) return '-'; const dd = Math.floor(sec2 / 86400), hh = Math.floor(sec2 % 86400 / 3600), mm = Math.floor(sec2 % 3600 / 60); return (dd ? dd + ' hari ' : '') + hh + ' jam ' + mm + ' menit'; };
        const skew = info.server_epoch ? Math.round((r.clientEpoch - info.server_epoch) / 1000) : null;
        html.push(sec('Info perangkat', kv([
            ['Model', esc(dev.model || na)],
            ['Sistem operasi', esc(dev.os)],
            ['Browser', esc(dev.browser) + (dev.standalone ? ' · <b>aplikasi terpasang</b>' : ' · tab browser')],
            ['IP perangkat (dilihat server)', esc(info.client_ip || '-')],
            ['Login', esc(info.login || '-')],
            ['CPU', dev.cores ? dev.cores + ' core' : na],
            ['RAM (perkiraan browser)', dev.ramGb ? `±${dev.ramGb} GB${dev.ramGb <= 2 ? ' <b class="sg-net__bad">rendah</b>' : ''}` : na],
            ['Memori halaman (JS)', dev.heapMb !== null ? `${dev.heapMb} MB dari batas ${dev.heapLimitMb} MB` : na],
            ['Baterai', dev.battery !== null ? `${dev.battery}%${dev.charging ? ' · sedang mengisi' : ''}${dev.battery <= 15 && !dev.charging ? ' <b class="sg-net__bad">hampir habis</b> (mode hemat daya bisa memperlambat)' : ''}` : na],
            ['Penyimpanan browser', dev.storageQuotaMb ? `${dev.storageUsedMb} MB terpakai dari kuota ${fmt(dev.storageQuotaMb / 1024)} GB` : na],
            ['Jenis koneksi (browser)', esc(dev.type || 'tidak terbaca') + (dev.effective ? ' · kualitas setara ' + esc(dev.effective) : '')],
            ['Perkiraan kecepatan (browser)', dev.downlink ? `${fmt(dev.downlink)} Mbps · RTT ${fmt(dev.rtt, 0)} ms` : na],
            ['Hemat data', dev.saveData ? '<b class="sg-net__bad">aktif</b> (bisa memperlambat)' : 'tidak aktif'],
            ['Layar · area tampil', esc(dev.screen + ' · ' + dev.viewport) + (dev.touch ? ' · layar sentuh' : '')],
            ['Bahasa · zona waktu', esc(dev.lang + ' · ' + dev.tz)],
            ['Jam perangkat vs server', skew === null ? '-' : (Math.abs(skew) <= 60 ? 'sesuai' : `selisih ${Math.abs(skew)} detik ${skew > 0 ? 'lebih cepat' : 'lebih lambat'} <b class="sg-net__bad">perlu diatur</b>`)],
            ['Koneksi halaman', esc(dev.protocol) + (dev.protocol === 'HTTP' ? ' (kamera scan & salin otomatis butuh HTTPS)' : '')],
            ['Waktu muat halaman', dev.pageLoadMs ? fmt(dev.pageLoadMs / 1000, 1) + ' detik' : na],
            ['Waktu tes', esc(r.at)],
        ]) + `<p class="sg-net__sub" style="overflow-wrap:anywhere">${esc(dev.ua)}</p>`));

        html.push(sec('Info server', kv([
            ['Server', esc((info.server_host || '-') + (info.server_ip ? ' (' + info.server_ip + ')' : ''))],
            ['Sistem operasi', esc(info.os || '-')],
            ['Menyala sejak', esc(upTxt(info.uptime_sec))],
            ['CPU', esc((info.cpu_model || '-') + (info.cpu ? ` · ${info.cpu} core` : ''))],
            ['Beban CPU (1 / 5 / 15 mnt)', info.load ? `${info.load.join(' / ')}${info.cpu && info.load[0] > info.cpu ? ' <b class="sg-net__bad">tinggi</b>' : ''}` : '-'],
            ['RAM terpakai', memUsed !== null ? `${fmt(memUsed / 1024)} dari ${fmt(info.mem_total / 1024)} GB (sisa ${fmt(info.mem_avail / 1024)} GB)${info.mem_avail < info.mem_total * 0.1 ? ' <b class="sg-net__bad">hampir penuh</b>' : ''}` : '-'],
            ['Swap terpakai', info.swap_total ? `${fmt(info.swap_used / 1024)} dari ${fmt(info.swap_total / 1024)} GB${info.swap_used > info.swap_total * 0.5 ? ' <b class="sg-net__bad">tinggi</b>' : ''}` : '-'],
            ['Disk (folder aplikasi)', info.disk_total ? `sisa ${info.disk_free} dari ${info.disk_total} GB${info.disk_free < info.disk_total * 0.1 ? ' <b class="sg-net__bad">hampir penuh</b>' : ''}` : '-'],
            ['Web server', esc((info.web_server || '-') + (info.apache_procs ? ` · ${info.apache_procs} proses Apache` : ''))],
            ['Proses server per potongan', `${fmt(r.serverAvg, 0)} ms (maks ${fmt(r.serverMax, 0)} ms)`],
            ['Database EXIM · andon', `${info.db_exim_ms !== null && info.db_exim_ms !== undefined ? fmt(info.db_exim_ms, 1) + ' ms' : 'gagal'} · ${info.db_andon_ms !== null && info.db_andon_ms !== undefined ? fmt(info.db_andon_ms, 1) + ' ms' : 'gagal'}${(info.db_exim_ms > 100 || info.db_andon_ms > 100) ? ' <b class="sg-net__bad">lambat</b>' : ''}`],
            ['PHP', esc(`${info.php || '-'} (${info.sapi || '-'}) · OPcache ${info.opcache || '-'}`)],
            ['Batas PHP', esc(`memori ${info.memory_limit || '-'} · waktu ${info.max_exec || '-'} detik`)],
            ['Batas upload', esc(`${info.upload_max || '-'} per file · ${info.post_max || '-'} per request · potongan aplikasi ${info.chunk_mb || '-'} MB`)],
            ['Laravel · mode', esc(`${info.laravel || '-'} · ${info.app_env || '-'}`)],
            ['Jam server', esc((info.server_time || '-') + (info.timezone ? ' (' + info.timezone + ')' : ''))],
        ])));

        const hist = (extra && extra.history) || [], others = (extra && extra.others) || [];
        html.push(sec('Perbandingan', (hist.length
            ? `<p class="sg-net__sub">Tes sebelumnya di perangkat ini</p><table class="sg-net__table"><thead><tr><th>Waktu</th><th>Upload</th><th>Latensi</th><th>Hasil</th></tr></thead><tbody>${
                hist.map(h => `<tr><td>${esc(String(h.at).slice(5, 16))}</td><td>${fmt(h.upload_mbps)} Mbps</td><td>${fmt(h.latency_ms, 0)} ms</td><td>${esc(h.verdict || '-')}</td></tr>`).join('')}</tbody></table>`
            : '<p class="sg-net__sub">Belum ada tes sebelumnya di perangkat ini.</p>')
            + (others.length
                ? `<p class="sg-net__sub">Perangkat lain hari ini (median)</p><table class="sg-net__table"><thead><tr><th>IP</th><th>Perangkat</th><th>Tes</th><th>Upload</th><th>Latensi</th><th>Terakhir</th></tr></thead><tbody>${
                    others.map(o => `<tr><td>${esc(o.ip)}</td><td>${esc(o.device || '-')}</td><td>${o.tests}</td><td>${fmt(o.upload_mbps)} Mbps</td><td>${fmt(o.latency_ms, 0)} ms</td><td>${esc(o.last)}</td></tr>`).join('')}</tbody></table>`
                : '<p class="sg-net__sub">Belum ada tes dari perangkat lain hari ini.</p>')));

        html.push(sec('Saran', `<ul class="sg-net__tips">${v.tips.map(t => `<li>${esc(t)}</li>`).join('')}</ul>`));

        const el = $('[data-net-report]');
        el.innerHTML = html.join('');
        el.hidden = false;

        // teks polos untuk dikirim ke IT
        const lines = [
            'LAPORAN TES KONEKSI SECURITY GATE', `Waktu: ${r.at} · Login: ${info.login || '-'} · IP: ${info.client_ip || '-'}`,
            `Kesimpulan: ${v.title}. ${v.text}`, '',
            `Latensi: ${fmt(r.pingMin, 0)}/${fmt(r.latency, 0)}/${fmt(r.pingMax, 0)} ms (min/median/maks) · jitter ${fmt(r.jitter, 0)} ms · ping gagal ${r.failed}/${PINGS}`,
            `Upload: ${fmt(r.upMbps)} Mbps (${fmt(r.upWorst)}–${fmt(r.upBest)}) · Download: ${fmt(r.downMbps)} Mbps`,
            `Proses server: ${fmt(r.serverAvg, 0)} ms/potongan (maks ${fmt(r.serverMax, 0)}) · porsi server ${Math.round(v.serverShare * 100)}%`,
            `Perkiraan video 20 MB: ±${durText(v.videoSec)}`, '',
            `Perangkat: ${dev.model || '-'} · ${dev.os} · ${dev.browser} · ${dev.cores || '-'} core · RAM ±${dev.ramGb || '-'} GB · baterai ${dev.battery !== null ? dev.battery + '%' : '-'} · koneksi ${dev.type || '-'}${dev.effective ? '/' + dev.effective : ''}`,
            `Server: ${info.server_host || '-'} · beban ${info.load ? info.load.join('/') : '-'} (${info.cpu || '-'} core) · RAM sisa ${info.mem_avail ? fmt(info.mem_avail / 1024) + ' GB' : '-'} · swap ${info.swap_used ? fmt(info.swap_used / 1024) + ' GB' : '-'} · disk sisa ${info.disk_free || '-'} GB · DB ${info.db_exim_ms ?? '-'}/${info.db_andon_ms ?? '-'} ms · PHP ${info.php || '-'}`,
            others.length ? 'Perangkat lain hari ini: ' + others.map(o => `${o.ip} ${fmt(o.upload_mbps)} Mbps`).join(', ') : '',
            '', 'Saran:', ...v.tips.map(t => '- ' + t),
        ];
        reportText = lines.filter((l, i, a) => !(l === '' && a[i - 1] === '')).join('\n');
        $('[data-net-copy]').hidden = false;
    }

    async function run() {
        if (running) return;
        running = true;
        const btn = $('[data-net-start]');
        btn.disabled = true;
        $('[data-net-verdict]').hidden = true;
        $('[data-net-report]').hidden = true;
        $('[data-net-copy]').hidden = true;
        ['latency', 'upload', 'download', 'server'].forEach(k => set(k, '…'));
        const r = { at: new Date().toLocaleString('id-ID'), device: await deviceInfo(), info: null, failed: 0, chunks: [] };
        try {
            // 1. latensi (ping pertama sekalian info perangkat & server); waktu jaringan = total - proses server
            const pings = [];
            for (let i = 0; i < PINGS; i++) {
                status(`Mengukur latensi (${i + 1}/${PINGS})…`);
                try {
                    const p = await timed(dlg.dataset.ping + (i === 0 ? '?info=1' : ''));
                    if (i === 0) { r.info = p.body.info || null; r.clientEpoch = Date.now() - p.ms / 2; }
                    pings.push(Math.max(0, p.ms - (p.body.server_ms || 0)));
                } catch (e) {
                    if (e.message && e.message.startsWith('Sesi habis')) throw e;
                    r.failed++;
                }
            }
            if (!pings.length) throw new Error('Server tidak bisa dihubungi (semua ping gagal). Periksa WiFi.');
            r.latency = median(pings);
            r.pingMin = Math.min(...pings);
            r.pingMax = Math.max(...pings);
            r.jitter = pings.length > 1 ? mean(pings.slice(1).map((x, i) => Math.abs(x - pings[i]))) : 0;
            set('latency', fmt(r.latency, 0) + ' ms');

            // 2. upload: potongan berurutan, sama seperti upload foto / video
            const blob = randomBlob(chunk);
            r.upTotal = 0; r.upServer = 0;
            let upBytes = 0;
            for (let i = 0; i < UPLOAD_CHUNKS; i++) {
                status(`Upload potongan ${i + 1}/${UPLOAD_CHUNKS} (${fmt(chunk / 1048576, 0)} MB)…`);
                const fd = new FormData();
                fd.append('chunk', blob, 'chunk');
                const u = await timed(dlg.dataset.upload, { method: 'POST', body: fd });
                const server = u.body.server_ms || 0;
                r.chunks.push({ ms: u.ms, server, mbps: mbps(chunk, u.ms) });
                r.upTotal += u.ms; r.upServer += server; upBytes += chunk;
                set('upload', fmt(mbps(upBytes, r.upTotal)) + ' Mbps');
            }
            r.upMbps = mbps(upBytes, r.upTotal);
            r.upBest = Math.max(...r.chunks.map(c => c.mbps));
            r.upWorst = Math.min(...r.chunks.map(c => c.mbps));
            r.serverAvg = r.upServer / UPLOAD_CHUNKS;
            r.serverMax = Math.max(...r.chunks.map(c => c.server));
            set('server', fmt(r.serverAvg, 0) + ' ms');

            // 3. download
            status(`Download ${DOWNLOAD_MB} MB…`);
            const d = await timed(dlg.dataset.download + '?mb=' + DOWNLOAD_MB + '&t=' + Date.now());
            r.downMs = d.ms;
            r.downMbps = mbps(d.body.byteLength, d.ms);
            set('download', fmt(r.downMbps) + ' Mbps');

            const v = judge(r);
            showVerdict(v);
            status('Menyusun laporan…');
            // hasil dicatat di server (log + riwayat), balasannya = perbandingan dengan tes lain
            let extra = null;
            try {
                const fd = new FormData();
                [['latency_ms', r.latency], ['upload_mbps', r.upMbps], ['download_mbps', r.downMbps], ['server_ms', r.serverAvg], ['jitter_ms', r.jitter]]
                    .forEach(([k, val]) => fd.append(k, Math.round(val * 10) / 10));
                fd.append('verdict', v.title);
                fd.append('conn', [r.device.type, r.device.effective].filter(Boolean).join('/'));
                fd.append('device', [r.device.model, r.device.os].filter(Boolean).join(' · '));
                const res = await fetch(dlg.dataset.result, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd });
                extra = res.ok ? await res.json() : null;
            } catch (e) {}
            renderReport(r, v, extra);
            status('Selesai.');
        } catch (err) {
            status(err && err.message ? err.message : 'Tes gagal. Periksa koneksi lalu coba lagi.', 'error');
        } finally {
            running = false;
            btn.disabled = false;
            btn.textContent = 'Tes ulang';
        }
    }

    async function copyReport() {
        const b = $('[data-net-copy]');
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(reportText);
            } else {   // HTTP biasa (clipboard API butuh HTTPS)
                const ta = document.createElement('textarea');
                ta.value = reportText;
                ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            b.textContent = 'Tersalin ✓';
        } catch (e) {
            b.textContent = 'Gagal menyalin';
        }
        setTimeout(() => { b.textContent = 'Salin laporan'; }, 2000);
    }

    function open() {
        dlg.hidden = false;
        document.body.classList.add('sg-noscroll');
        $('[data-net-start]').focus();
    }
    function close() {
        if (running) return;
        dlg.hidden = true;
        document.body.classList.remove('sg-noscroll');
        openBtn.focus();
    }
    openBtn.addEventListener('click', open);
    $('[data-net-close]').addEventListener('click', close);
    $('[data-net-start]').addEventListener('click', run);
    $('[data-net-copy]').addEventListener('click', copyReport);
    dlg.addEventListener('click', e => { if (e.target === dlg) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !dlg.hidden) close(); });
})();
</script>

{{-- dialog konfirmasi / pemberitahuan pengganti confirm() & alert() browser; dipakai lewat sgConfirm() / sgAlert() --}}
{{-- pilih sumber foto / video: ambil langsung (kamera) atau upload file dari galeri; lihat mediaPick di script --}}
<div class="sg-pick" id="mediaPick" role="dialog" aria-modal="true" aria-labelledby="mediaPickTitle" hidden>
    <div class="sg-pick__panel">
        <p class="sg-pick__title" id="mediaPickTitle">Tambah foto</p>
        <button type="button" class="sg-btn sg-btn--primary sg-btn--lg sg-btn--block" data-pick="camera">
            <span data-pick-icon="camera">@include('menu.exim-export.security.partials.icon', ['name' => 'camera'])</span>
            <span data-pick-icon="video" hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'video'])</span>
            <span data-pick-text="camera">Ambil foto</span>
        </button>
        <button type="button" class="sg-btn sg-btn--lg sg-btn--block" data-pick="file">
            @include('menu.exim-export.security.partials.icon', ['name' => 'upload'])
            <span data-pick-text="file">Pilih dari galeri / file</span>
        </button>
        <button type="button" class="sg-btn sg-btn--ghost sg-btn--block" data-pick="cancel">Batal</button>
    </div>
</div>

<div class="sg-dialog" id="sgDialog" data-voice="{{ asset('public/media/voice/universfield-warning-notification-199277.mp3') }}"
    data-voice-missing="{{ asset('public/media/voice/36505577-ui-8-warning-sound-effect-336254.mp3') }}" role="alertdialog" aria-modal="true" aria-labelledby="sgDialogTitle" aria-describedby="sgDialogMsg" hidden>
    <div class="sg-dialog__panel">
        <span class="sg-dialog__icon" data-dialog-icon></span>
        <h2 class="sg-dialog__title" id="sgDialogTitle"></h2>
        <p class="sg-dialog__msg" id="sgDialogMsg"></p>
        <div class="sg-dialog__actions">
            <button type="button" class="sg-btn sg-btn--lg" data-dialog-result="0"></button>
            <button type="button" class="sg-btn sg-btn--primary sg-btn--lg" data-dialog-result="1"></button>
        </div>
    </div>
</div>
<template data-dialog-icon="question">@include('menu.exim-export.security.partials.icon', ['name' => 'info'])</template>
<template data-dialog-icon="warning">@include('menu.exim-export.security.partials.icon', ['name' => 'warn'])</template>
<template data-dialog-icon="danger">@include('menu.exim-export.security.partials.icon', ['name' => 'trash'])</template>
<template data-dialog-icon="error">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</template>
<template data-dialog-icon="success">@include('menu.exim-export.security.partials.icon', ['name' => 'check'])</template>

@if ($hasSel)
    <div class="sg-lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Lihat foto" hidden>
        <div class="sg-lightbox__bar">
            <span class="sg-lightbox__cap" data-lb-caption></span>
            <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-lb-close aria-label="Tutup">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
        </div>
        <div class="sg-lightbox__stage"><img alt=""><video controls playsinline preload="metadata" hidden></video></div>
        <button type="button" class="sg-lightbox__nav sg-lightbox__nav--prev" data-lb-prev aria-label="Foto sebelumnya">@include('menu.exim-export.security.partials.icon', ['name' => 'back'])</button>
        <button type="button" class="sg-lightbox__nav sg-lightbox__nav--next" data-lb-next aria-label="Foto berikutnya">@include('menu.exim-export.security.partials.icon', ['name' => 'next'])</button>
    </div>
@endif

<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // ---------- tema ----------
    const themeBtn = document.getElementById('btnTheme');
    const syncThemeIcon = () => {
        const dark = document.documentElement.dataset.theme === 'dark';
        themeBtn.querySelector('[data-theme-icon="moon"]').hidden = dark;
        themeBtn.querySelector('[data-theme-icon="sun"]').hidden = !dark;
    };
    themeBtn.addEventListener('click', () => {
        const dark = document.documentElement.dataset.theme !== 'dark';
        if (dark) document.documentElement.dataset.theme = 'dark'; else delete document.documentElement.dataset.theme;
        try { localStorage.setItem('sg-theme', dark ? 'dark' : 'light'); } catch (e) {}
        syncThemeIcon();
    });
    syncThemeIcon();

    // ---------- aplikasi terinstal: service worker + tombol "Instal aplikasi" -- HANYA di HTTPS sungguhan.
    // Di http:// (walau Chrome diberi flag "insecure origin as secure") aplikasi terinstal tetap menampilkan
    // bar Chrome & membuat pilihan "Chrome / Security Gate"; di HTTP cukup pintasan "Tambahkan ke layar utama".
    const realHttps = location.protocol === 'https:';
    if ('serviceWorker' in navigator && realHttps) {
        navigator.serviceWorker.register(@json(route('security.gate.sw')), { scope: @json(route('security.gate.index')) }).catch(() => {});
    } else if ('serviceWorker' in navigator && navigator.serviceWorker.getRegistrations) {
        // service worker lama (terdaftar saat flag Chrome aktif) dilepas
        navigator.serviceWorker.getRegistrations().then(rs => rs.forEach(r => r.unregister())).catch(() => {});
    }
    const installBtn = document.getElementById('btnInstall');
    let installPrompt = null;
    window.addEventListener('beforeinstallprompt', e => {
        e.preventDefault();
        if (!realHttps) return;
        installPrompt = e;
        installBtn.hidden = false;
    });
    installBtn.addEventListener('click', async () => {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice;
        installPrompt = null;
        installBtn.hidden = true;
    });
    window.addEventListener('appinstalled', () => { installBtn.hidden = true; });

    // ---------- buka / tutup daftar container (kelas sg-list-closed di <html>, lihat security-gate.css)
    const listBtn = document.getElementById('btnList');
    const syncListBtn = () => {
        const closed = document.documentElement.classList.contains('sg-list-closed');
        listBtn.setAttribute('aria-expanded', String(!closed));
        listBtn.setAttribute('aria-label', closed ? 'Tampilkan daftar container' : 'Sembunyikan daftar container');
        listBtn.title = closed ? 'Tampilkan daftar' : 'Sembunyikan daftar';
    };
    const setList = (open) => {
        document.documentElement.classList.toggle('sg-list-closed', !open);
        try { localStorage.setItem('sg-list', open ? 'open' : 'closed'); } catch (e) {}
        syncListBtn();
    };
    listBtn.addEventListener('click', () => setList(document.documentElement.classList.contains('sg-list-closed')));

    // ---------- perlebar daftar container (kelas sg-list-wide di <html>, security-gate-bs.css); disimpan di sessionStorage,
    // dilepas saat kartu container diklik supaya detail tampil dengan tata letak default
    const wideBtn = document.getElementById('btnListWide');
    const setWide = on => {
        const root = document.documentElement;
        root.classList.toggle('sg-list-wide', on);
        if (on) root.classList.remove('sg-list-closed');
        try { on ? sessionStorage.setItem('sg-list-wide', '1') : sessionStorage.removeItem('sg-list-wide'); } catch (e) {}
        wideBtn.setAttribute('aria-pressed', String(on));
        wideBtn.title = on ? 'Kembali ke tampilan default' : 'Perlebar daftar';
        wideBtn.setAttribute('aria-label', on ? 'Kembali ke tampilan default' : 'Perlebar daftar container');
        wideBtn.querySelector('[data-wide-icon="expand"]').hidden = on;
        wideBtn.querySelector('[data-wide-icon="shrink"]').hidden = !on;
        syncListBtn();
    };
    wideBtn.addEventListener('click', () => setWide(!document.documentElement.classList.contains('sg-list-wide')));
    // klik kartu (link utama) -> tampilan default sebelum halaman detail dibuka
    document.getElementById('sgList').addEventListener('click', e => {
        if (e.target.closest('.sg-card__link, .sg-card__edit') && document.documentElement.classList.contains('sg-list-wide')) setWide(false);
    }, true);
    setWide(document.documentElement.classList.contains('sg-list-wide'));
    document.querySelectorAll('[data-list-open]').forEach(b => b.addEventListener('click', () => setList(true)));
    syncListBtn();

    // ---------- bar pencarian + filter: garis bawah hanya saat menempel (sentinel tepat di atas bar sudah lewat)
    const listbar = document.querySelector('.sg-listbar');
    const sentinel = document.querySelector('.sg-listbar__sentinel');
    if (listbar && sentinel && 'IntersectionObserver' in window) {
        const appbarH = document.querySelector('.sg-appbar').offsetHeight;
        new IntersectionObserver(([e]) => listbar.classList.toggle('is-stuck', !e.isIntersecting && e.boundingClientRect.top < appbarH + 1),
            { rootMargin: `-${appbarH}px 0px 0px 0px` }).observe(sentinel);
    }

    // ---------- pencarian langsung saat mengetik (sebelumnya hanya jalan saat Enter, dan tombol x
    // tidak memuat ulang daftar). Daftar kartu + filter (jumlah & link yang membawa q) diganti tanpa
    // reload halaman supaya fokus & keyboard di HP tidak hilang.
    const searchForm = document.querySelector('form[role="search"]');
    const searchInput = searchForm && searchForm.querySelector('input[name="q"]');
    if (searchInput) {
        let searchTimer = null, searchSeq = 0;
        const runSearch = async () => {
            const seq = ++searchSeq;
            const url = new URL(location.href);
            const q = searchInput.value.trim();
            if (q) url.searchParams.set('q', q); else url.searchParams.delete('q');
            const list = document.querySelector('.sg-cards');
            if (list) list.classList.add('is-loading');
            try {
                const res = await fetch(url, { headers: { 'Accept': 'text/html' }, cache: 'no-store' });
                if (seq !== searchSeq) return;   // sudah ada ketikan baru
                if (!res.ok || res.redirected) { location.href = url; return; }
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                if (seq !== searchSeq) return;
                ['.sg-cards', '.sg-filters', '.sg-keluar'].forEach(sel => {
                    const cur = document.querySelector(sel), next = doc.querySelector(sel);
                    if (cur && next) cur.innerHTML = next.innerHTML;
                });
                history.replaceState(history.state, '', url);
            } catch (e) {
                location.href = url;
            } finally {
                const cards = document.querySelector('.sg-cards');
                if (cards && seq === searchSeq) cards.classList.remove('is-loading');
            }
        };
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(runSearch, 350);
        });
        searchForm.addEventListener('submit', e => {
            e.preventDefault();
            clearTimeout(searchTimer);
            runSearch();
        });
    }

    // ---------- filter menu (Waktu / Lokasi): buka-tutup, klik di luar / Esc menutup, panah atas-bawah pindah pilihan.
    // Pilihan berupa link biasa; delegasi di document karena isi .sg-filters diganti saat pencarian langsung.
    const closeMenus = except => document.querySelectorAll('[data-fmenu].is-open').forEach(m => {
        if (m === except) return;
        m.classList.remove('is-open');
        m.querySelector('.sg-fmenu__btn').setAttribute('aria-expanded', 'false');
        m.querySelector('.sg-fmenu__panel').hidden = true;
    });
    document.addEventListener('click', e => {
        const btn = e.target.closest('.sg-fmenu__btn');
        if (!btn) {
            if (!e.target.closest('.sg-fmenu__panel')) closeMenus();
            return;
        }
        const menu = btn.closest('[data-fmenu]');
        const open = !menu.classList.contains('is-open');
        closeMenus(menu);
        menu.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        menu.querySelector('.sg-fmenu__panel').hidden = !open;
        if (open) (menu.querySelector('.sg-fmenu__item.is-active') || menu.querySelector('.sg-fmenu__item')).focus({ preventScroll: true });
    });
    document.addEventListener('keydown', e => {
        const menu = e.target.closest && e.target.closest('[data-fmenu].is-open');
        if (!menu) return;
        if (e.key === 'Escape') {
            closeMenus();
            menu.querySelector('.sg-fmenu__btn').focus();
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const items = Array.from(menu.querySelectorAll('.sg-fmenu__item'));
            const i = items.indexOf(document.activeElement);
            items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length].focus();
        }
    });
    // memilih: menu langsung ditutup & tombol menandai sedang memuat
    document.addEventListener('click', e => {
        const item = e.target.closest('.sg-fmenu__item');
        if (!item) return;
        const menu = item.closest('[data-fmenu]');
        menu.querySelector('.sg-fmenu__text strong').textContent = item.querySelector('.sg-fmenu__label').textContent;
        menu.classList.add('is-loading');
        closeMenus();
    });

    // ---------- offline ----------
    const offline = document.getElementById('offlineAlert');
    const syncOnline = () => { offline.hidden = navigator.onLine; };
    window.addEventListener('online', syncOnline);
    window.addEventListener('offline', syncOnline);
    syncOnline();

    // ---------- ketuk kartu container: langsung ditandai terpilih + panel detail "Memuat..." sambil halaman dibuka
    // (tidak menunggu halaman baru selesai dimuat); kembali lewat tombol Back (bfcache) dibersihkan lagi
    const detailPane = document.querySelector('.sg-split__detail');
    let prevSelected = null;
    document.addEventListener('click', e => {
        const link = e.target.closest('.sg-card__link');
        if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const card = link.closest('.sg-card');
        prevSelected = document.querySelector('.sg-card.is-selected');
        document.querySelectorAll('.sg-card.is-selected, .sg-card.is-opening').forEach(c => c.classList.remove('is-selected', 'is-opening'));
        card.classList.add('is-selected', 'is-opening');
        if (detailPane) {
            detailPane.classList.add('is-opening');
            detailPane.dataset.opening = (card.querySelector('.sg-card__no') || {}).textContent || '';
        }
    });
    // pindah filter / lokasi (halaman dimuat ulang): daftar kartu langsung ditandai "Memuat data…"
    document.addEventListener('click', e => {
        const chip = e.target.closest('.sg-filters a[href], .sg-keluar a[href]');
        if (!chip || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || chip.target === '_blank') return;
        const list = document.querySelector('.sg-cards');
        if (list) list.classList.add('is-loading');
    });
    window.addEventListener('pageshow', e => {
        if (!e.persisted) return;
        document.querySelectorAll('.sg-cards.is-loading').forEach(l => l.classList.remove('is-loading'));
        document.querySelectorAll('.sg-card.is-opening').forEach(c => c.classList.remove('is-opening', 'is-selected'));
        if (prevSelected) prevSelected.classList.add('is-selected');
        if (detailPane) detailPane.classList.remove('is-opening');
    });

    // ---------- efek suara dialog; on/off lewat tombol di header, disimpan per perangkat (localStorage 'dialog-sound' = 'off').
    // Dialog konfirmasi (ada tombol Batal): file suara di #sgDialog[data-voice]; data wajib terlewat saat simpan:
    // #sgDialog[data-voice-missing] (missingSound, dipanggil errorBox).
    // Pemberitahuan (error / sukses): nada pendek Web Audio, [frekuensi Hz, mulai detik]: sukses = tiga nada naik,
    // error = dua nada turun. Nada juga jadi cadangan kalau file suara gagal diputar.
    const soundOn = () => { try { return localStorage.getItem('dialog-sound') !== 'off'; } catch (e) { return true; } };
    const loadVoice = src => {
        if (!src || !window.Audio) return null;
        const a = new Audio(src);
        a.preload = 'auto';
        return a;
    };
    const voice = loadVoice(document.getElementById('sgDialog').dataset.voice);
    const missingVoice = loadVoice(document.getElementById('sgDialog').dataset.voiceMissing);
    // putar dari awal; kalau gagal (file belum termuat / diblokir browser) pakai cadangan
    function playVoice(a, fallback) {
        if (!a) return fallback();
        try {
            a.pause();
            a.currentTime = 0;
            const p = a.play();
            if (p && p.catch) p.catch(fallback);
        } catch (e) {
            fallback();
        }
    }
    const dialogSound = (() => {
        const NOTES = {
            question: [[659, 0], [880, .11]],
            success:  [[523, 0], [659, .09], [784, .18]],
            warning:  [[440, 0], [440, .16]],
            danger:   [[523, 0], [392, .14]],
            error:    [[440, 0], [311, .16]],
        };
        let ctx = null;
        function tone(type) {
            const AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            try {
                ctx = ctx || new AC();
                if (ctx.state === 'suspended') ctx.resume();
                const wave = type === 'question' || type === 'success' ? 'sine' : 'triangle';
                (NOTES[type] || NOTES.question).forEach(([freq, at]) => {
                    const t = ctx.currentTime + at;
                    const osc = ctx.createOscillator(), gain = ctx.createGain();
                    osc.type = wave;
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.0001, t);
                    gain.gain.exponentialRampToValueAtTime(0.18, t + 0.015);
                    gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.22);
                    osc.connect(gain).connect(ctx.destination);
                    osc.start(t);
                    osc.stop(t + 0.25);
                });
            } catch (e) {}
        }
        // confirm: dialog konfirmasi (file suara), selain itu nada pemberitahuan
        return (type, confirm) => {
            if (!soundOn()) return;
            if (!confirm) return tone(type);
            playVoice(voice, () => tone(type));
        };
    })();
    // data wajib belum diisi / terlewat saat simpan
    const missingSound = () => {
        if (!soundOn()) return;
        if (voice) voice.pause();
        playVoice(missingVoice, () => dialogSound('warning'));
    };
    const soundBtn = document.getElementById('btnSound');
    const syncSoundBtn = () => {
        const on = soundOn();
        soundBtn.querySelector('[data-sound-icon="on"]').hidden = !on;
        soundBtn.querySelector('[data-sound-icon="off"]').hidden = on;
        soundBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        soundBtn.setAttribute('aria-label', on ? 'Matikan suara dialog' : 'Nyalakan suara dialog');
        soundBtn.title = on ? 'Suara dialog: nyala' : 'Suara dialog: mati';
    };
    soundBtn.addEventListener('click', () => {
        const on = !soundOn();
        try { localStorage.setItem('dialog-sound', on ? 'on' : 'off'); } catch (e) {}
        syncSoundBtn();
        if (on) dialogSound('question', true);   // contoh suara konfirmasi saat dinyalakan
    });
    syncSoundBtn();

    // ---------- salinan foto / video ke perangkat ----------
    // Setiap foto / video yang berhasil diunggah ikut diunduh ke folder Download (tampil di galeri, album Download),
    // sebagai cadangan di tablet. On/off per perangkat (localStorage 'media-copy'); default nyala di tablet / HP,
    // mati di komputer. Nama file: <container>_<jenis>_<tanggal-jam>.<ext>
    const MEDIA_NAME = @json($mediaName);
    const copyOn = () => {
        let v = null;
        try { v = localStorage.getItem('media-copy'); } catch (e) {}
        return v ? v === 'on' : window.matchMedia('(pointer: coarse)').matches;
    };
    const copyBtn = document.getElementById('btnMediaCopy');
    const syncCopyBtn = () => {
        const on = copyOn();
        copyBtn.querySelector('[data-copy-icon="on"]').hidden = !on;
        copyBtn.querySelector('[data-copy-icon="off"]').hidden = on;
        copyBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        copyBtn.setAttribute('aria-label', on ? 'Matikan simpan foto ke perangkat' : 'Nyalakan simpan foto ke perangkat');
        copyBtn.title = on ? 'Simpan foto ke perangkat: nyala' : 'Simpan foto ke perangkat: mati';
    };
    copyBtn.addEventListener('click', () => {
        const on = !copyOn();
        try { localStorage.setItem('media-copy', on ? 'on' : 'off'); } catch (e) {}
        syncCopyBtn();
        sgAlert(on ? 'Foto & video yang diunggah akan ikut tersimpan di folder Download perangkat ini (tampil di galeri, album Download).'
            : 'Foto & video tidak lagi disimpan ke perangkat ini. Data tetap tersimpan di server.',
            { type: on ? 'success' : 'question', title: on ? 'Simpan ke perangkat nyala' : 'Simpan ke perangkat mati' });
    });
    syncCopyBtn();
    function saveMediaCopy(kind, blob, extra) {
        if (!copyOn() || !blob) return;
        try {
            const p = n => String(n).padStart(2, '0'), d = new Date();
            const stamp = `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}-${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`;
            const type = blob.type || '';
            const ext = type.includes('png') ? 'png' : type.includes('webm') ? 'webm' : type.includes('quicktime') ? 'mov'
                : type.startsWith('video') ? 'mp4' : 'jpg';
            const what = String(kind).replace(/^out_/, '') + (extra && extra.slot ? '-' + extra.slot : '');
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `${MEDIA_NAME}_${what}_${stamp}.${ext}`;
            a.hidden = true;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 60000);
        } catch (e) {}   // gagal menyimpan salinan tidak mengganggu upload
    }

    // ---------- dialog konfirmasi / pemberitahuan (pengganti confirm() & alert() browser) ----------
    // sgConfirm(pesan, { title, type, okText, cancelText }) -> Promise<boolean>; sgAlert(pesan, { title, type }) -> Promise
    // type: question | warning | danger | error | success. Esc / ketuk di luar = batal.
    const sgDialog = (() => {
        const dlg = document.getElementById('sgDialog');
        const icon = dlg.querySelector('[data-dialog-icon]');
        const title = dlg.querySelector('.sg-dialog__title');
        const msg = dlg.querySelector('.sg-dialog__msg');
        const cancelBtn = dlg.querySelector('[data-dialog-result="0"]');
        const okBtn = dlg.querySelector('[data-dialog-result="1"]');
        const titles = { question: 'Konfirmasi', warning: 'Perhatian', danger: 'Konfirmasi', error: 'Gagal', success: 'Berhasil' };
        let done = null, opener = null;
        const queue = [];

        function close(result) {
            if (!done) return;
            const resolve = done;
            done = null;
            dlg.classList.remove('is-open');
            setTimeout(() => {
                dlg.hidden = true;
                if (!document.querySelector('.sg-scan:not([hidden]), .sg-lightbox:not([hidden]), .ck-modal:not([hidden]), .ck-sheet:not([hidden])')) {
                    document.body.classList.remove('sg-noscroll');
                }
                if (opener && document.contains(opener)) opener.focus();
                resolve(result);
                if (queue.length) show(queue.shift());
            }, 160);
        }
        function show(job) {
            if (done) { queue.push(job); return; }
            const type = titles[job.type] ? job.type : 'question';
            dlg.dataset.type = type;
            icon.innerHTML = document.querySelector(`template[data-dialog-icon="${type}"]`).innerHTML;
            title.textContent = job.title || titles[type];
            // html: pesan sudah di-escape pemanggil (mis. centang carton dengan <b>)
            if (job.html) msg.innerHTML = job.message || ''; else msg.textContent = job.message || '';
            msg.hidden = !job.message;
            okBtn.textContent = job.okText;
            okBtn.className = 'sg-btn sg-btn--lg ' + (type === 'danger' || type === 'error' ? 'sg-btn--danger-solid' : 'sg-btn--primary');
            cancelBtn.textContent = job.cancelText || '';
            cancelBtn.hidden = !job.cancelText;
            opener = document.activeElement;
            done = job.resolve;
            dlg.hidden = false;
            document.body.classList.add('sg-noscroll');
            requestAnimationFrame(() => dlg.classList.add('is-open'));
            okBtn.focus();
            dialogSound(type, !!job.cancelText);
        }
        dlg.addEventListener('click', e => {
            const btn = e.target.closest('[data-dialog-result]');
            if (btn) close(btn.dataset.dialogResult === '1');
            else if (e.target === dlg) close(false);
        });
        document.addEventListener('keydown', e => {
            if (dlg.hidden) return;
            if (e.key === 'Escape') { e.stopImmediatePropagation(); close(false); }
            // fokus tetap di dalam dialog
            if (e.key === 'Tab') {
                const btns = [cancelBtn, okBtn].filter(b => !b.hidden);
                const i = btns.indexOf(document.activeElement);
                e.preventDefault();
                btns[(i + (e.shiftKey ? -1 : 1) + btns.length) % btns.length].focus();
            }
        }, true);
        return opts => new Promise(resolve => show(Object.assign({ okText: 'OK', cancelText: null }, opts, { resolve })));
    })();
    const sgConfirm = (message, opts) => sgDialog(Object.assign({ type: 'question', okText: 'Ya', cancelText: 'Batal' }, opts, { message }));
    const sgAlert = (message, opts) => sgDialog(Object.assign({ type: 'error' }, opts, { message }));
    // dipakai juga script partial (centang carton)
    window.sgConfirm = sgConfirm;
    window.sgAlert = sgAlert;

    // ---------- foto / video: pilih ambil langsung (kamera) atau upload file ----------
    // Semua input file foto / video memakai capture="environment" (langsung kamera). Di HP / tablet, ketukan pada input
    // ditahan dulu untuk menampilkan pilihan; setelah dipilih, input dibuka lagi dengan / tanpa capture.
    // Proses setelah file dipilih (kompres, cek durasi video, upload) tetap lewat event change masing-masing input.
    // Di komputer (tanpa layar sentuh) dialog file langsung terbuka seperti biasa.
    const pick = document.getElementById('mediaPick');
    if (pick && window.matchMedia('(pointer: coarse)').matches) {
        let pickInput = null, pickOpener = null;
        const closePick = () => {
            pick.hidden = true;
            document.body.classList.remove('sg-noscroll');
            if (pickOpener && document.contains(pickOpener)) pickOpener.focus();
        };
        document.addEventListener('click', e => {
            const input = e.target.closest('input[type=file]');
            if (!input || input.disabled || input.dataset.pickPass === '1') return;
            // simpan nilai capture asli (sekali) supaya bisa dipasang / dilepas
            if (input.dataset.capture === undefined) {
                if (!input.hasAttribute('capture')) return;   // input tanpa kamera: biarkan
                input.dataset.capture = input.getAttribute('capture') || 'environment';
            }
            e.preventDefault();
            pickInput = input;
            pickOpener = input.closest('label') || input;
            const video = (input.getAttribute('accept') || '').startsWith('video');
            pick.querySelector('#mediaPickTitle').textContent = input.getAttribute('aria-label') || (video ? 'Tambah video' : 'Tambah foto');
            pick.querySelector('[data-pick-icon="camera"]').hidden = video;
            pick.querySelector('[data-pick-icon="video"]').hidden = !video;
            pick.querySelector('[data-pick-text="camera"]').textContent = video ? 'Rekam video' : 'Ambil foto';
            pick.querySelector('[data-pick-text="file"]').textContent = video ? 'Pilih video dari galeri / file' : 'Pilih foto dari galeri / file';
            pick.hidden = false;
            document.body.classList.add('sg-noscroll');
            pick.querySelector('[data-pick="camera"]').focus();
        }, true);
        pick.addEventListener('click', e => {
            const btn = e.target.closest('[data-pick]');
            if (!btn && e.target !== pick) return;
            const choice = btn ? btn.dataset.pick : 'cancel';
            const input = pickInput;
            closePick();
            pickInput = null;
            if (!input || choice === 'cancel') return;
            if (choice === 'camera') input.setAttribute('capture', input.dataset.capture);
            else input.removeAttribute('capture');
            // dibuka dari ketukan tombol pilihan (masih dianggap aksi pengguna oleh browser)
            input.dataset.pickPass = '1';
            input.click();
            delete input.dataset.pickPass;
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !pick.hidden) { pickInput = null; closePick(); } });
    }

    // ---------- lihat foto besar (a[data-lightbox]); geser antar foto dalam satu [data-gallery] ----------
    // dibuka di halaman ini supaya aplikasi layar penuh tidak pindah ke tab baru; link tetap jadi cadangan.
    // Video (a[data-video]) diputar di sini juga.
    const lb = document.getElementById('lightbox');
    if (lb) {
        const lbImg = lb.querySelector('img');
        const lbVideo = lb.querySelector('video');
        const lbCap = lb.querySelector('[data-lb-caption]');
        const lbPrev = lb.querySelector('[data-lb-prev]');
        const lbNext = lb.querySelector('[data-lb-next]');
        let items = [], at = 0, lbOpener = null;
        const show = i => {
            at = (i + items.length) % items.length;
            const a = items[at];
            lbImg.hidden = false;
            lbVideo.hidden = true;
            lbImg.src = a.href;
            lbImg.alt = (a.querySelector('img') || {}).alt || '';
            lbCap.textContent = (lbImg.alt ? lbImg.alt + ' · ' : '') + `${at + 1}/${items.length}`;
            lbPrev.hidden = lbNext.hidden = items.length < 2;
        };
        const close = () => {
            lb.hidden = true;
            lbImg.removeAttribute('src');
            lbVideo.pause();
            lbVideo.removeAttribute('src');
            lbVideo.load();
            document.body.classList.remove('sg-noscroll');
            if (lbOpener && document.contains(lbOpener)) lbOpener.focus();
        };
        document.addEventListener('click', e => {
            const v = e.target.closest('a[data-video]');
            if (v && !e.ctrlKey && !e.metaKey) {
                e.preventDefault();
                items = [];
                lbOpener = v;
                lbImg.hidden = true;
                lbImg.removeAttribute('src');
                lbVideo.hidden = false;
                lbVideo.src = v.href;
                lbCap.textContent = v.dataset.video || 'Video';
                lbPrev.hidden = lbNext.hidden = true;
                lb.hidden = false;
                document.body.classList.add('sg-noscroll');
                lb.querySelector('[data-lb-close]').focus();
                lbVideo.play().catch(() => {});
                return;
            }
            const a = e.target.closest('a[data-lightbox]');
            if (!a || e.ctrlKey || e.metaKey) return;
            e.preventDefault();
            const group = a.closest('[data-gallery]') || document;
            items = Array.from(group.querySelectorAll('a[data-lightbox]'));
            lbOpener = a;
            show(items.indexOf(a));
            lb.hidden = false;
            document.body.classList.add('sg-noscroll');
            lb.querySelector('[data-lb-close]').focus();
        });
        lbPrev.addEventListener('click', () => show(at - 1));
        lbNext.addEventListener('click', () => show(at + 1));
        lb.querySelector('[data-lb-close]').addEventListener('click', close);
        lb.addEventListener('click', e => { if (e.target === lb || e.target.classList.contains('sg-lightbox__stage')) close(); });
        document.addEventListener('keydown', e => {
            if (lb.hidden) return;
            if (e.key === 'Escape') close();
            else if (e.key === 'ArrowLeft' && items.length > 1) show(at - 1);
            else if (e.key === 'ArrowRight' && items.length > 1) show(at + 1);
        });
        // geser kiri / kanan di layar sentuh
        let touchX = null;
        lb.addEventListener('touchstart', e => { touchX = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
        lb.addEventListener('touchend', e => {
            if (touchX === null || items.length < 2) return;
            const dx = e.changedTouches[0].clientX - touchX;
            if (Math.abs(dx) > 50) show(at + (dx < 0 ? 1 : -1));
            touchX = null;
        });
    }

    // ---------- request helper ----------
    async function post(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body,
        });
        let json = {};
        try { json = await res.json(); } catch (e) {}
        if (!res.ok) {
            const err = new Error(json.message || 'Gagal terhubung ke server. Coba lagi.');
            err.errors = json.errors;
            err.status = res.status;
            throw err;
        }
        return json;
    }
    function setLoading(btn, on) {
        btn.classList.toggle('is-loading', on);
        btn.disabled = on;
    }
    function upperOnInput(input) {
        const pos = input.selectionStart;
        input.value = input.value.toUpperCase();
        input.setSelectionRange(pos, pos);
    }

    // ---------- lokasi stuffing (kartu di tab Muat): aktifkan pintu, pindah MIF, kosongkan pintu ----------
    const doorCard = document.querySelector('[data-door]');
    if (doorCard) {
        const ident = doorCard.dataset.ident;
        doorCard.addEventListener('click', async e => {
            const act = e.target.closest('[data-door-activate]');
            const cancel = e.target.closest('[data-door-cancel]');
            const receive = e.target.closest('[data-door-receive]');
            const undo = e.target.closest('[data-door-move-cancel]');
            const btn = act || cancel || receive || undo;
            if (!btn || btn.disabled) return;
            const fd = new FormData();
            let url, question, title;
            if (act) {
                url = doorCard.dataset.activateUrl;
                fd.append('mif', act.dataset.mif);
                fd.append('pintu', act.dataset.pintu);
                title = 'Aktifkan pintu?';
                question = `${ident} masuk ke MIF ${act.dataset.mif} pintu ${act.dataset.pintu} mulai sekarang.`;
            } else if (undo) {
                url = doorCard.dataset.moveCancelUrl;
                title = `Batalkan pindah ke MIF ${undo.dataset.mif}?`;
                question = `${ident} tidak jadi pindah dan kembali tercatat di MIF ${undo.dataset.origin}. Catatan & foto dokumentasi pindah dihapus.`;
            } else if (receive) {
                url = doorCard.dataset.receiveUrl;
                title = `Terima kedatangan di MIF ${receive.dataset.mif}?`;
                question = `${ident} tercatat sudah sampai di MIF ${receive.dataset.mif}. Setelah itu pintu bisa diaktifkan dan proses lain bisa dilanjutkan.`;
            } else {
                url = doorCard.dataset.cancelUrl;
                title = 'Kosongkan pintu?';
                question = `Pintu dikosongkan, ${ident} dianggap belum masuk pintu (salah pilih).`;
            }
            if (!await sgConfirm(question, { title })) return;
            setLoading(btn, true);
            try {
                await post(url, fd);
                location.reload();
            } catch (err) {
                setLoading(btn, false);
                sgAlert(err.message);
            }
        });

        // ---- dialog pindah MIF: alasan + foto dokumentasi (1-3, wajib) ----
        const moveDlg = doorCard.querySelector('[data-move-dlg]');
        if (moveDlg) {
            const q = sel => moveDlg.querySelector(sel);
            const note = q('#moveNote'), pics = q('[data-move-pics]'), addBtn = q('[data-move-add]'), fileIn = addBtn.querySelector('input');
            const saveBtn = q('[data-move-save]');
            const MAX = 3;
            let tujuan = null, opener = null, photos = [];   // photos: [{blob, url}]
            const fieldErr = (key, msg) => {
                const f = q(`[data-move-field="${key}"]`);
                const h = key === 'foto' ? q('[data-move-err]') : f.querySelector('.sg-hint');
                f.classList.toggle('is-error', !!msg);
                h.hidden = !msg;
                h.textContent = msg || '';
            };
            const reason = () => (q('input[name="move_alasan"]:checked') || {}).value || '';
            const syncNoteReq = () => { q('[data-move-note-req]').hidden = reason() !== 'Lainnya'; };
            function renderPics() {
                pics.innerHTML = photos.map((p, i) => `<span class="sg-move__pic"><img src="${p.url}" alt="Foto dokumentasi ${i + 1}">
                    <button type="button" class="sg-thumb__del" data-move-del="${i}" aria-label="Hapus foto ${i + 1}">${document.querySelector('[data-icon-trash]').innerHTML}</button></span>`).join('');
                addBtn.hidden = photos.length >= MAX;
            }
            function openMove(btn) {
                tujuan = btn.dataset.tujuan;
                opener = btn;
                // mode kembalikan: kedatangan tidak diterima, container dikirim balik ke MIF asal
                const back = btn.dataset.return === '1';
                q('[data-move-title]').textContent = back ? `Kembalikan ke MIF ${tujuan}` : 'Pindah factory';
                saveBtn.lastChild.textContent = back ? ' Kembalikan' : ' Pindahkan';
                q('[data-move-to]').textContent = `MIF ${tujuan}`;
                // SP gabungan (data-move-preset): alasan "Lanjut muat (SP gabungan)" langsung terpilih, kecuali mode kembalikan
                const preset = back ? '' : (moveDlg.dataset.movePreset || '');
                moveDlg.querySelectorAll('input[name="move_alasan"]').forEach(r => {
                    r.checked = preset !== '' && r.value === preset;
                    r.closest('.sg-chip').classList.toggle('is-active', r.checked);
                });
                note.value = '';
                photos.forEach(p => URL.revokeObjectURL(p.url));
                photos = [];
                renderPics();
                ['alasan', 'catatan', 'foto'].forEach(k => fieldErr(k, null));
                syncNoteReq();
                moveDlg.hidden = false;
                document.body.classList.add('sg-noscroll');
                q('[data-move-close]').focus();
            }
            function closeMove() {
                if (saveBtn.classList.contains('is-loading')) return;
                moveDlg.hidden = true;
                document.body.classList.remove('sg-noscroll');
                if (opener) opener.focus();
            }
            doorCard.addEventListener('click', e => {
                const b = e.target.closest('[data-door-move-open]');
                if (b) openMove(b);
            });
            moveDlg.querySelectorAll('[data-move-close]').forEach(b => b.addEventListener('click', closeMove));
            moveDlg.addEventListener('click', e => {
                if (e.target === moveDlg) return closeMove();
                const del = e.target.closest('[data-move-del]');
                if (del) {
                    URL.revokeObjectURL(photos[+del.dataset.moveDel].url);
                    photos.splice(+del.dataset.moveDel, 1);
                    renderPics();
                }
            });
            document.addEventListener('keydown', e => { if (e.key === 'Escape' && !moveDlg.hidden) closeMove(); });
            moveDlg.addEventListener('change', e => {
                if (e.target.name === 'move_alasan') {
                    moveDlg.querySelectorAll('input[name="move_alasan"]').forEach(r => r.closest('.sg-chip').classList.toggle('is-active', r.checked));
                    fieldErr('alasan', null);
                    syncNoteReq();
                }
            });
            note.addEventListener('input', () => fieldErr('catatan', null));
            fileIn.addEventListener('change', async () => {
                const file = fileIn.files[0];
                fileIn.value = '';
                if (!file || photos.length >= MAX) return;
                const blob = await compressImage(file);
                photos.push({ blob, url: URL.createObjectURL(blob) });
                fieldErr('foto', null);
                renderPics();
            });
            saveBtn.addEventListener('click', async () => {
                let bad = false;
                if (!reason()) { fieldErr('alasan', 'Pilih alasan pindah.'); bad = true; }
                if (reason() === 'Lainnya' && !note.value.trim()) { fieldErr('catatan', 'Alasan Lainnya: isi catatan.'); bad = true; }
                if (!photos.length) { fieldErr('foto', 'Ambil minimal 1 foto dokumentasi.'); bad = true; }
                if (bad) return;
                const fd = new FormData();
                fd.append('tujuan_mif', tujuan);
                fd.append('alasan', reason());
                fd.append('catatan', note.value.trim());
                photos.forEach((p, i) => fd.append('foto[]', p.blob, `pindah_${i + 1}.jpg`));
                setLoading(saveBtn, true);
                try {
                    await post(doorCard.dataset.moveUrl, fd);
                    location.reload();
                } catch (err) {
                    setLoading(saveBtn, false);
                    if (err.errors) Object.entries(err.errors).forEach(([k, m]) => fieldErr(k.startsWith('foto') ? 'foto' : (k === 'alasan' || k === 'catatan' ? k : 'foto'), m[0]));
                    else sgAlert(err.message);
                }
            });
        }
    }

    // tab form gate in (diisi di bagian tab di bawah); dipakai errorBox supaya error di tab lain terlihat
    const gateTabs = { reveal() {}, sync() {} };

    // ---------- error per field ----------
    function errorBox(formEl, alertBox, alertList) {
        function clear() {
            alertBox.hidden = true;
            alertList.innerHTML = '';
            formEl.querySelectorAll('.sg-field.is-error').forEach(f => {
                f.classList.remove('is-error');
                const hint = f.querySelector('.sg-hint');
                if (hint) {
                    if (hint.dataset.orig !== undefined) hint.textContent = hint.dataset.orig; else hint.hidden = true;
                }
            });
            gateTabs.sync();
        }
        // missing: error karena data wajib belum diisi (validasi), bukan gangguan koneksi / server -> bunyi peringatan
        // ('general' saja = gangguan, mis. HRD tidak bisa diakses / tunggu upload: tanpa bunyi)
        function show(errors, missing = true) {
            if (missing && Object.keys(errors || {}).some(k => k !== 'general')) missingSound();
            const general = [];
            Object.entries(errors || {}).forEach(([name, msgs]) => {
                const field = formEl.querySelector(`[data-field="${name}"]`);
                if (!field) { general.push(...msgs); return; }
                field.classList.add('is-error');
                const hint = field.querySelector('.sg-hint');
                if (!hint.hidden && hint.dataset.orig === undefined) hint.dataset.orig = hint.textContent;
                hint.textContent = '⚠ ' + msgs[0];
                hint.hidden = false;
            });
            gateTabs.sync();
            if (general.length) {
                alertList.innerHTML = general.map(m => `<li>${m.replace(/</g, '&lt;')}</li>`).join('');
                alertBox.hidden = false;
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                const firstField = formEl.querySelector('.sg-field.is-error');
                if (firstField) gateTabs.reveal(firstField);
                const first = formEl.querySelector('.sg-field.is-error input');
                if (first) first.focus();
            }
        }
        return { clear, show };
    }

    // ---------- tombol "Sekarang" di isian jam (datetime-local, waktu perangkat) ----------
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-now]');
        if (!btn) return;
        const input = btn.parentNode.querySelector('input');
        const d = new Date(Date.now() - new Date().getTimezoneOffset() * 60000);
        input.value = d.toISOString().slice(0, 16);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // ---------- jumlah langkah pemasangan seal yang sudah dicentang (partial seal-check) ----------
    document.querySelectorAll('[data-seal-check]').forEach(field => {
        const count = field.querySelector('[data-seal-count]');
        const boxes = Array.from(field.querySelectorAll('input[type=checkbox]'));
        const sync = () => {
            const n = boxes.filter(b => b.checked).length;
            count.textContent = `${n}/${boxes.length}`;
            count.classList.toggle('is-done', n === boxes.length);
        };
        field.addEventListener('change', sync);
        sync();
    });

    // ---------- pad tanda tangan (canvas, jari / stylus) ----------
    // gambar disimpan berlatar putih supaya tetap terbaca di tema gelap.
    // Tanda tangan yang sudah tersimpan di server (data-saved) dikunci; Ulangi = tanda tangan baru.
    function initSignPad(box) {
        const canvas = box.querySelector('canvas');
        const ctx = canvas.getContext('2d');
        const field = box.closest('.sg-field');
        const clearBtn = field.querySelector('[data-sign-clear]');
        const status = field.querySelector('[data-sign-status]');
        let drawing = false, strokes = 0, last = null, saved = false;

        function setSaved(on) {
            saved = on;
            box.classList.toggle('is-saved', on);
            status.hidden = !on;
        }
        function reset() {
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            strokes = 0;
            setSaved(false);
            box.classList.remove('is-signed');
            clearBtn.hidden = true;
        }
        // posisi layar -> koordinat canvas (canvas 900x300, tampil mengikuti lebar layar)
        function point(e) {
            const r = canvas.getBoundingClientRect();
            return { x: (e.clientX - r.left) * canvas.width / r.width, y: (e.clientY - r.top) * canvas.height / r.height };
        }
        function lineTo(p) {
            ctx.beginPath();
            ctx.moveTo(last.x, last.y);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            last = p;
        }
        canvas.addEventListener('pointerdown', e => {
            e.preventDefault();
            if (saved) return;
            if (canvas.setPointerCapture) canvas.setPointerCapture(e.pointerId);
            drawing = true;
            last = point(e);
            ctx.strokeStyle = ctx.fillStyle = '#111';
            ctx.lineWidth = 5;
            ctx.lineCap = ctx.lineJoin = 'round';
            ctx.beginPath();
            ctx.arc(last.x, last.y, 2.5, 0, Math.PI * 2);
            ctx.fill();
        });
        canvas.addEventListener('pointermove', e => {
            if (!drawing) return;
            const events = e.getCoalescedEvents ? e.getCoalescedEvents() : [];
            (events.length ? events : [e]).forEach(ev => lineTo(point(ev)));
        });
        const end = () => {
            if (!drawing) return;
            drawing = false;
            strokes++;
            box.classList.add('is-signed');
            clearBtn.hidden = false;
            field.classList.remove('is-error');
            const hint = field.querySelector('.sg-hint');
            if (hint) hint.hidden = true;
            box.dispatchEvent(new Event('input', { bubbles: true }));
        };
        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(t => canvas.addEventListener(t, end));
        clearBtn.addEventListener('click', () => {
            reset();
            box.dispatchEvent(new Event('input', { bubbles: true }));
        });
        reset();
        if (box.dataset.saved) {
            const img = new Image();
            img.onload = () => ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            img.src = box.dataset.saved;
            setSaved(true);
            box.classList.add('is-signed');
            clearBtn.hidden = false;
        }

        return {
            key: box.dataset.sign,
            label: box.dataset.label,
            empty: () => strokes === 0 && !saved,
            // hanya tanda tangan baru yang dikirim; yang tersimpan tetap dipakai server
            changed: () => strokes > 0,
            data: () => canvas.toDataURL('image/png'),
            markSaved: () => { if (strokes > 0) { strokes = 0; setSaved(true); } },
        };
    }

    // ---------- kompres foto di perangkat (maks 1280px, JPEG 75%) ----------
    // decode di luar thread utama (createImageBitmap) supaya layar tidak tersendat; cadangan: <img>
    async function compressImage(file) {
        if (window.createImageBitmap) {
            try {
                const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
                const scale = Math.min(1, 1280 / Math.max(bmp.width, bmp.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(bmp.width * scale);
                canvas.height = Math.round(bmp.height * scale);
                canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
                bmp.close();
                const b = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.75));
                return b && b.size < file.size ? b : file;
            } catch (e) { /* format tidak didukung: pakai <img> */ }
        }
        return new Promise(resolve => {
            const img = new Image();
            const url = URL.createObjectURL(file);
            img.onload = () => {
                const scale = Math.min(1, 1280 / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(url);
                canvas.toBlob(b => resolve(b && b.size < file.size ? b : file), 'image/jpeg', 0.75);
            };
            img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    // ---------- kompres video di perangkat ----------
    // Video diputar ulang tanpa suara ke canvas (sisi pendek maks 720px) lalu direkam ulang ~1,2 Mbps,
    // jadi lamanya sama dengan durasi video. Kalau browser tidak mendukung, layar ditinggal, atau hasilnya
    // tidak lebih kecil, file asli yang diunggah.
    const VIDEO_BITRATE = 1200000;
    function recorderMime() {
        if (!window.MediaRecorder || !HTMLCanvasElement.prototype.captureStream) return '';
        return ['video/mp4;codecs=avc1,mp4a.40.2', 'video/mp4', 'video/webm;codecs=vp8,opus', 'video/webm']
            .find(t => MediaRecorder.isTypeSupported(t)) || '';
    }
    // onData(part): potongan hasil kompres tiap detik (untuk diunggah sambil jalan, uploadMedia); kalau dipakai,
    // hasil kompres selalu dikembalikan (tidak dibandingkan ukurannya) karena sebagian sudah terkirim
    function compressVideo(file, host, onProgress, onData) {
        const mime = recorderMime();
        if (!mime) return Promise.resolve(file);
        return new Promise(resolve => {
            const url = URL.createObjectURL(file);
            const v = document.createElement('video');
            const chunks = [];
            let rec = null, timer = null, done = false;

            const finish = blob => {
                if (done) return;
                done = true;
                clearTimeout(timer);
                document.removeEventListener('visibilitychange', onHide);
                v.pause();
                v.remove();
                URL.revokeObjectURL(url);
                resolve(blob && blob.size > 0 && (onData || blob.size < file.size * 0.9) ? blob : file);
            };
            const abort = () => {
                if (rec && rec.state !== 'inactive') { rec.onstop = null; rec.stop(); }
                finish(null);
            };
            const onHide = () => { if (document.hidden) abort(); };

            v.muted = true;
            v.playsInline = true;
            v.className = 'sg-upload__thumb';
            v.onerror = abort;
            v.onloadedmetadata = async () => {
                const dur = v.duration;
                // sudah kecil (bitrate rendah) -> tidak perlu dikompres
                if (!isFinite(dur) || !dur || !v.videoWidth || file.size * 8 / dur <= VIDEO_BITRATE * 1.5) return finish(null);

                const scale = Math.min(1, 720 / Math.min(v.videoWidth, v.videoHeight));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(v.videoWidth * scale / 2) * 2;
                canvas.height = Math.round(v.videoHeight * scale / 2) * 2;
                const ctx = canvas.getContext('2d');
                const stream = canvas.captureStream(30);
                try {
                    const capture = v.captureStream ? v.captureStream() : (v.mozCaptureStream ? v.mozCaptureStream() : null);
                    host.appendChild(v);   // tampil di kotak upload; video yang terlihat tetap diputar browser
                    await v.play();
                    if (capture) capture.getAudioTracks().forEach(t => stream.addTrack(t));
                    rec = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: VIDEO_BITRATE, audioBitsPerSecond: 64000 });
                } catch (e) {
                    return abort();
                }
                rec.ondataavailable = e => {
                    if (!e.data || !e.data.size) return;
                    chunks.push(e.data);
                    if (onData) onData(e.data);
                };
                rec.onstop = () => finish(new Blob(chunks, { type: mime.split(';')[0] }));
                rec.onerror = abort;
                v.onended = () => { ctx.drawImage(v, 0, 0, canvas.width, canvas.height); rec.stop(); };
                document.addEventListener('visibilitychange', onHide);
                timer = setTimeout(abort, (dur * 1.5 + 20) * 1000);
                rec.start(1000);

                const draw = () => {
                    if (done || v.ended) return;
                    ctx.drawImage(v, 0, 0, canvas.width, canvas.height);
                    onProgress(Math.min(1, v.currentTime / dur));
                    requestAnimationFrame(draw);
                };
                draw();
            };
            v.src = url;
        });
    }

    /**
     * Ambil foto / video -> unggah. Foto: kompres lalu unggah. Video: kompres di perangkat SAMBIL mengunggah potongan
     * hasilnya (streamUploader), jadi selesai kompres = hampir selesai upload. Video yang tidak perlu / tidak bisa
     * dikompres (sudah kecil, browser tidak mendukung, layar ditinggal) diunggah apa adanya. Mengembalikan respons server.
     */
    async function uploadMedia(url, chunkSize, kind, file, { video = false, maxSec = 60, tile, hint, extra = null }) {
        const bar = tile.querySelector('.sg-progress');
        const fill = bar.firstElementChild;
        const show = (p, text) => {
            tile.classList.add('is-uploading');
            tile.classList.remove('is-done');
            bar.hidden = false;
            fill.style.width = Math.round(p * 100) + '%';
            hint.textContent = text;
        };
        const plain = blob => uploadChunked(url, chunkSize, kind, blob, p => show(p, `Mengunggah · ${Math.round(p * 100)}%`), extra);
        if (!video) {
            return plain(await compressImage(file));
        }
        const dur = await videoDuration(file);
        if (dur > maxSec + 5) {
            throw new Error(maxSec >= 60 && maxSec % 60 === 0
                ? `Video maksimal ${maxSec / 60} menit. Rekam ulang lebih singkat.`
                : `Video maksimal ${maxSec} detik. Rekam ulang lebih singkat.`);
        }
        const up = streamUploader(url, chunkSize, kind, extra);
        show(0, 'Menyiapkan video…');
        const result = await compressVideo(file, tile,
            p => show(p, `Mengompres & mengunggah · ${Math.round(p * 100)}% · jangan tinggalkan layar`),
            part => up.push(part));
        if (result !== file) {
            show(1, 'Menyelesaikan upload…');
            const res = await up.finish();
            saveMediaCopy(kind, result, extra);
            return res;
        }
        up.cancel();   // kompres batal di tengah: potongan yang sempat terkirim diabaikan, unggah file asli
        return plain(file);
    }

    // satu potongan upload; koneksi putus / server sibuk: dicoba ulang (maks 4x, jeda 1-2-4 dtk), ditolak server (4xx) langsung gagal
    async function postChunk(url, fd) {
        for (let attempt = 0; ; attempt++) {
            try {
                return await post(url, fd);
            } catch (err) {
                if (attempt >= 3 || (err.status >= 400 && err.status < 500)) throw err;
                await new Promise(r => setTimeout(r, 1000 * 2 ** attempt));
            }
        }
    }
    const uploadId = () => (Date.now().toString(36) + Math.random().toString(36).slice(2, 12)).replace(/[^a-z0-9]/g, '').slice(0, 24);

    /**
     * Unggah sambil jalan: potongan video hasil kompres dikumpulkan, setiap sudah sebesar chunkSize langsung dikirim
     * (berurutan, posisi byte = offset). finish(): kirim sisa + tanda last=1 -> server menutup file.
     */
    function streamUploader(url, chunkSize, kind, extra) {
        const id = uploadId();
        let parts = [], size = 0, offset = 0, index = 0, failed = null, cancelled = false;
        let chain = Promise.resolve();
        const send = (blob, last) => {
            const fd = new FormData();
            fd.append('kind', kind);
            Object.entries(extra || {}).forEach(([k, val]) => fd.append(k, val));
            fd.append('upload_id', id);
            fd.append('index', index++);
            fd.append('offset', offset);
            if (last) fd.append('last', '1');
            if (blob.size) fd.append('chunk', blob, 'chunk');
            offset += blob.size;
            chain = chain.then(() => (failed || cancelled ? null : postChunk(url, fd)));
            chain.catch(err => { failed = failed || err; });
            return chain;
        };
        return {
            push(part) {
                if (failed || cancelled) return;
                parts.push(part);
                size += part.size;
                // dikirim tepat sebesar chunkSize (batas server per potongan); sisanya ikut potongan berikutnya
                while (size >= chunkSize) {
                    const all = new Blob(parts);
                    send(all.slice(0, chunkSize), false);
                    const rest = all.slice(chunkSize);
                    parts = rest.size ? [rest] : [];
                    size = rest.size;
                }
            },
            async finish() {
                const blob = new Blob(parts);
                parts = [];
                size = 0;
                const res = await send(blob, true);
                if (failed) throw failed;
                return res;
            },
            cancel() { cancelled = true; },
        };
    }
    function videoDuration(file) {
        return new Promise(resolve => {
            const v = document.createElement('video');
            const url = URL.createObjectURL(file);
            v.preload = 'metadata';
            v.onloadedmetadata = () => { URL.revokeObjectURL(url); resolve(v.duration); };
            v.onerror = () => { URL.revokeObjectURL(url); resolve(0); };
            v.src = url;
        });
    }

    // ---------- upload bertahap (form gate in & dokumentasi keluar) ----------
    async function uploadChunked(url, chunkSize, kind, blob, onProgress, extra) {
        const id = uploadId();
        const total = Math.max(1, Math.ceil(blob.size / chunkSize));
        let last;
        for (let i = 0; i < total; i++) {
            const fd = new FormData();
            fd.append('kind', kind);
            Object.entries(extra || {}).forEach(([k, val]) => fd.append(k, val));
            fd.append('upload_id', id);
            fd.append('index', i);
            fd.append('total', total);
            fd.append('offset', i * chunkSize);
            fd.append('chunk', blob.slice(i * chunkSize, (i + 1) * chunkSize), 'chunk');
            last = await postChunk(url, fd);
            onProgress((i + 1) / total);
        }
        saveMediaCopy(kind, blob, extra);
        return last;
    }


    // ---------- dokumentasi muat & keluar: foto selesai stuffing s/d seal + video (tab Muat & seal), container keluar (tab Gate out) ----------
    // langsung diunggah saat diambil; server mengembalikan daftar terbaru (mediaPayload().out)
    function initOutMedia(sec) {
        const max = parseInt(sec.dataset.max, 10);
        const chunk = parseInt(sec.dataset.chunk, 10);
        const field = sec.querySelector('.sg-field[data-field]');
        const busy = new Set();

        function render(out) {
            Object.keys(out).forEach(kind => {
                const tile = sec.querySelector(`[data-out-upload="${kind}"]`);
                if (!tile) return;
                if (kind === 'out_video') {
                    const has = !!out.out_video;
                    tile.classList.toggle('is-done', has);
                    const state = tile.querySelector('[data-video-state]');
                    state.textContent = has ? 'Tersimpan' : 'Belum ada';
                    state.classList.toggle('is-done', has);
                    tile.querySelector('[data-video-add]').textContent = has ? 'Ganti' : 'Rekam';
                    const link = tile.querySelector('[data-out-video]');
                    link.hidden = !has;
                    if (has) link.href = out.out_video;
                    return;
                }
                const list = out[kind];
                const title = tile.querySelector('.sg-upload__title').textContent.trim();
                tile.classList.toggle('is-done', list.length > 0);
                const count = tile.querySelector('[data-count-bar]');
                count.textContent = `${list.length}/${max}`;
                count.classList.toggle('is-done', list.length > 0);
                // kotak "+" hilang kalau sudah penuh
                const full = list.length >= max;
                tile.querySelector('[data-add]').hidden = full;
                tile.querySelector('input').disabled = full;
                tile.querySelector('[data-add-label]').textContent = list.length ? 'Tambah' : 'Ambil foto';
                // ketuk foto = lihat besar, tombol pojok = hapus
                tile.querySelector('[data-out-thumbs]').innerHTML = list.map((f, i) => `
                    <div class="sg-thumb" data-kind="${kind}" data-file="${f.file}">
                        <a href="${f.url}" target="_blank" rel="noopener" data-lightbox><img src="${f.url}" alt="${title} ${i + 1}"></a>
                        <button type="button" class="sg-thumb__del" aria-label="Hapus foto ${title.toLowerCase()} ${i + 1}">${document.querySelector('[data-icon-trash]').innerHTML}</button>
                    </div>`).join('');
            });
            const exitBox = sec.querySelector('[data-out-exit-at]');
            if (exitBox) {
                exitBox.hidden = !out.out_exit_at;
                exitBox.querySelector('[data-out-exit-time]').textContent = out.out_exit_at || '';
            }
            // jam tutup container = waktu foto seal terpasang terakhir (card Jam tutup container, di atas Tanda tangan)
            const closeAt = document.querySelector('[data-close-at]');
            if (closeAt) {
                closeAt.textContent = out.out_close_at || 'Belum ada foto seal terpasang';
                closeAt.classList.toggle('is-empty', !out.out_close_at);
            }
            // status tab (stepper) ikut diperbarui setelah foto/video bertambah atau terhapus
            sec.dispatchEvent(new Event('sg:media', { bubbles: true }));
            if (complete()) {
                field.classList.remove('is-error');
                field.querySelector(':scope > .sg-hint').hidden = true;
            }
        }
        const required = () => Array.from(sec.querySelectorAll('[data-out-upload]:not([data-optional])'));
        const complete = () => required().every(t => t.classList.contains('is-done'));

        sec.querySelectorAll('[data-out-upload]').forEach(tile => {
            const kind = tile.dataset.outUpload;
            const input = tile.querySelector('input[type=file]');
            const bar = tile.querySelector('.sg-progress');
            const hint = tile.querySelector('.sg-upload__hint');
            input.addEventListener('change', async () => {
                const file = input.files[0];
                input.value = '';
                if (!file) return;
                tile.classList.remove('is-error');
                const wasDone = tile.classList.contains('is-done');
                busy.add(tile);
                try {
                    const res = await uploadMedia(sec.dataset.uploadUrl, chunk, kind, file, { video: kind === 'out_video', maxSec: 60, tile, hint });
                    hint.textContent = hint.dataset.hint;
                    render(res.out);
                } catch (err) {
                    hint.textContent = '⚠ ' + err.message;
                    tile.classList.add('is-error');
                    tile.classList.toggle('is-done', wasDone);
                } finally {
                    busy.delete(tile);
                    tile.classList.remove('is-uploading');
                    bar.hidden = true;
                }
            });
        });

        sec.addEventListener('click', async e => {
            const btn = e.target.closest('.sg-thumb__del');
            if (!btn) return;
            if (!await sgConfirm('Foto akan dihapus dari dokumentasi dan tidak bisa dikembalikan.', { type: 'danger', title: 'Hapus foto ini?', okText: 'Ya, hapus' })) return;
            const thumb = btn.closest('.sg-thumb');
            const fd = new FormData();
            fd.append('kind', thumb.dataset.kind);
            fd.append('file', thumb.dataset.file);
            try {
                render((await post(sec.dataset.deleteUrl, fd)).out);
            } catch (err) {
                sgAlert(err.message, { title: 'Foto belum terhapus' });
            }
        });

        return {
            busy: () => busy.size > 0,
            // pesan untuk jenis yang belum ada (cek cepat sebelum kirim; server tetap memeriksa)
            field: field.dataset.field,
            missing: () => required()
                .filter(t => !t.classList.contains('is-done'))
                .map(t => t.dataset.outUpload === 'out_video' ? 'Rekam video seal sudah terpasang dengan baik.' : `Ambil foto ${t.querySelector('.sg-upload__title').firstChild.textContent.trim()}.`),
        };
    }

    // ---------- tab tahap container (Gate in, Muat & seal, Gate out) di halaman container yang sudah tiba ----------
    // satu tahap bisa terdiri dari beberapa elemen [data-panel] (ringkasan carton di luar form catat keluar)
    const doneStepper = document.getElementById('doneStepper');
    if (doneStepper) {
        const main = document.getElementById('doneMain');
        const tabs = Array.from(doneStepper.querySelectorAll('[data-tab]'));
        const parts = name => Array.from(main.querySelectorAll(`[data-panel="${name}"]`));
        let activeTab = null;
        function showTab(name, scroll) {
            activeTab = name;
            tabs.forEach(li => {
                const on = li.dataset.tab === name;
                li.classList.toggle('is-active', on);
                li.querySelector('a').setAttribute('aria-selected', on ? 'true' : 'false');
            });
            main.querySelectorAll('[data-panel]').forEach(p => { p.hidden = p.dataset.panel !== name; });
            if (scroll) doneStepper.scrollIntoView({ block: 'start' });
        }
        // tombol sebelumnya / berikutnya di bawah elemen terakhir tiap tab; tombol simpan tab (Simpan draft Muat / Seal,
        // Catat keluar di Gate out) di kanan, sebelum tombol berikutnya -- sama dengan form pemeriksaan
        const names = tabs.map(li => li.dataset.tab).filter(n => parts(n).length);
        const label = n => doneStepper.querySelector(`[data-tab="${n}"] a`).textContent.replace(/^\d+\.\s*/, '');
        names.forEach((n, i) => {
            const nav = document.createElement('div');
            nav.className = 'sg-panel__nav';
            const prev = names[i - 1], next = names[i + 1];
            nav.innerHTML = (prev ? `<button type="button" class="sg-btn" data-go="${prev}">‹ ${label(prev)}</button>` : '<span></span>')
                + '<div class="sg-panel__go">'
                + (next ? `<button type="button" class="sg-btn sg-btn--primary" data-go="${next}">${label(next)} ›</button>` : '')
                + '</div>';
            const go = nav.querySelector('.sg-panel__go');
            document.querySelectorAll(`[data-tab-action="${n}"]`).forEach(b => go.insertBefore(b, go.firstChild));
            const last = parts(n).pop();
            if (last.classList.contains('sg-panel')) last.appendChild(nav); else last.after(nav);
            nav.dataset.panel = n;
        });
        main.addEventListener('click', e => {
            const btn = e.target.closest('[data-go]');
            if (btn) showTab(btn.dataset.go, true);
        });
        doneStepper.addEventListener('click', e => {
            const li = e.target.closest('[data-tab]');
            if (!li) return;
            e.preventDefault();
            showTab(li.dataset.tab, true);
        });
        gateTabs.reveal = el => {
            const panel = el.closest('[data-panel]');
            if (panel && panel.dataset.panel !== activeTab) showTab(panel.dataset.panel, false);
        };
        gateTabs.sync = () => tabs.forEach(li => {
            li.classList.toggle('has-error', parts(li.dataset.tab).some(p => p.querySelector('.is-error')));
        });
        showTab(names.includes(main.dataset.startTab) ? main.dataset.startTab : names[0], false);
        // dalam perjalanan pindah MIF / container di MIF lain: isian muat / seal / gate out & tombol simpan terkunci
        if (main.dataset.locked === '1') {
            document.querySelectorAll('#outForm input, #outForm select, #outForm textarea, #outForm button, [data-tab-action]')
                .forEach(el => { if (!el.closest('.sg-panel__nav') || el.matches('[data-tab-action]')) el.disabled = true; });
            document.querySelectorAll('#outForm [data-sign]').forEach(el => { el.style.pointerEvents = 'none'; });
        }
    }

    // ---------- review data di tab Gate out (partials/review): diperbarui dari server setelah simpan / upload ----------
    let reviewTimer = null;
    function refreshReview() {
        if (!document.getElementById('outReview')) return;
        clearTimeout(reviewTimer);
        reviewTimer = setTimeout(async () => {
            try {
                const html = await (await fetch(location.href, { headers: { 'Accept': 'text/html' } })).text();
                const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('outReview');
                const box = document.getElementById('outReview');
                if (fresh && box) box.innerHTML = fresh.innerHTML;
            } catch (e) { /* review tetap yang lama */ }
        }, 800);
    }
    document.addEventListener('sg:media', refreshReview);

    // ---------- catat keluar (halaman container yang sudah tiba) ----------
    const outForm = document.getElementById('outForm');
    if (outForm) {
        const outErr = errorBox(outForm, document.getElementById('outAlert'), document.getElementById('outAlertList'));
        const btnOut = document.getElementById('btnOut');
        const pads = Array.from(outForm.querySelectorAll('[data-sign]')).map(initSignPad);
        // dokumentasi tab Muat & seal (out_media) dan tab Gate out (out_exit_media)
        const outMedia = Array.from(outForm.querySelectorAll('[data-out-media]')).map(initOutMedia);
        const mediaOf = name => outMedia.find(m => m.field === name);
        // isian yang belum disimpan, per tab (load / seal); foto & video langsung tersimpan saat diambil
        const dirtyTabs = new Set();
        const markDirty = e => {
            if (e.target.type === 'file') return;
            const panel = e.target.closest('[data-panel]');
            if (panel) dirtyTabs.add(panel.dataset.panel);
        };
        outForm.addEventListener('input', markDirty);
        outForm.addEventListener('change', markDirty);
        window.addEventListener('beforeunload', e => { if (dirtyTabs.size) { e.preventDefault(); e.returnValue = ''; } });

        // simpan per tab tanpa catat keluar: Muat (jam buka, petugas muat, dst.) dan Seal (langkah VVTT,
        // petugas seal, tanda tangan). Isian yang belum lengkap boleh disimpan dulu.
        function saveButton(btn, url, tab, label, extra) {
            if (!btn) return;
            btn.addEventListener('click', async () => {
                outErr.clear();
                setLoading(btn, true);
                try {
                    const fd = new FormData(outForm);
                    if (extra) extra(fd);
                    const res = await post(url, fd);
                    dirtyTabs.delete(tab);
                    if (tab === 'seal') pads.forEach(p => p.markSaved());
                    refreshReview();
                    btn.lastElementChild.textContent = res.message || 'Tersimpan';
                    setTimeout(() => { btn.lastElementChild.textContent = label; }, 2000);
                } catch (err) {
                    outErr.show(err.errors || { general: [err.message] }, !!err.errors);
                } finally {
                    setLoading(btn, false);
                }
            });
        }
        saveButton(document.getElementById('btnStuffSave'), outForm.dataset.stuffingUrl, 'load', 'Simpan draft');
        saveButton(document.getElementById('btnSealSave'), outForm.dataset.sealUrl, 'seal', 'Simpan draft',
            fd => pads.filter(p => p.changed()).forEach(p => fd.append('sign_' + p.key, p.data())));

        // warna tab: hijau = isian tab lengkap, kuning = tahap berikutnya yang perlu dikerjakan.
        // Gate out baru hijau setelah Catat keluar (halaman berganti ke tampilan baca saja)
        function syncSteps() {
            if (!doneStepper || outForm.dataset.rejected === '1') return;
            const filled = n => !!outForm.elements[n] && outForm.elements[n].value.trim() !== '';
            const people = n => outForm.querySelectorAll(`input[name="${n}[]"]`).length > 0;
            const sealPanel = outForm.querySelector('#panel-seal');
            const boxes = Array.from(outForm.querySelectorAll('input[name="seal_check[]"]'));
            const done = {
                load: !outForm.querySelector('[data-stuffing]') || (['gate_lokasi', 'gate_country', 'gate_open_at'].every(filled)
                    && people('gate_loaders') && people('gate_guards')),
                seal: !!sealPanel && boxes.length > 0 && boxes.every(b => b.checked)
                    && Array.from(sealPanel.querySelectorAll('[data-person] input[type=hidden]')).every(i => i.value.trim() !== '')
                    && (!mediaOf('out_media') || !mediaOf('out_media').missing().length)
                    && pads.every(p => !p.empty()),
                out: false,
            };
            let current = false;
            Object.entries(done).forEach(([name, ok]) => {
                const li = doneStepper.querySelector(`[data-tab="${name}"]`);
                if (!li) return;
                li.classList.toggle('is-done', ok);
                li.classList.toggle('is-current', !ok && !current);
                if (!ok) current = true;
            });
        }
        ['input', 'change', 'sg:media'].forEach(t => outForm.addEventListener(t, syncSteps));
        syncSteps();

        btnOut.addEventListener('click', async () => {
            outErr.clear();
            const unsigned = {};
            if (outMedia.some(m => m.busy())) unsigned.general = ['Tunggu upload foto/video dokumentasi selesai.'];
            // urut sesuai halaman: error pertama yang ditampilkan (tab Muat & seal dulu, lalu Gate out)
            const loadMissing = mediaOf('out_media') ? mediaOf('out_media').missing() : [];
            if (loadMissing.length) unsigned.out_media = loadMissing;
            pads.filter(p => p.empty()).forEach(p => { unsigned['sign_' + p.key] = [`Tanda tangan ${p.label} belum diisi.`]; });
            const exitMissing = mediaOf('out_exit_media') ? mediaOf('out_exit_media').missing() : [];
            if (exitMissing.length) unsigned.out_exit_media = exitMissing;
            // petugas security gate out (scan ID card / cari) wajib kalau bagiannya tampil
            if (outForm.querySelector('[data-field="gate_out_guards"]') && !outForm.querySelector('input[name="gate_out_guards[]"]')) {
                unsigned.gate_out_guards = ['Scan ID card minimal 1 petugas security gate out.'];
            }
            if (Object.keys(unsigned).length) {
                outErr.show(unsigned);
                const first = outForm.querySelector(`[data-field="${Object.keys(unsigned).find(k => k !== 'general')}"]`);
                if (first) {
                    gateTabs.reveal(first);
                    first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
            const rejectedOut = outForm.dataset.rejected === '1';
            const exitTime = (outForm.querySelector('[data-out-exit-time]') || {}).textContent || 'saat ini';
            const ok = await sgConfirm(rejectedOut
                ? 'Jam keluar diambil saat ini dan tidak bisa diubah.'
                : `Jam keluar: ${exitTime}.\nPastikan pemuatan selesai dan seal terpasang. Jam keluar tidak bisa diubah.`,
                { title: rejectedOut ? 'Catat truk keluar sekarang?' : 'Catat container keluar?', okText: 'Ya, catat keluar' });
            if (!ok) return;
            setLoading(btnOut, true);
            try {
                const fd = new FormData(outForm);
                pads.filter(p => p.changed()).forEach(p => fd.append('sign_' + p.key, p.data()));
                const res = await post(outForm.dataset.url, fd);
                dirtyTabs.clear();
                window.location.href = res.redirect;
            } catch (err) {
                outErr.show(err.errors || { general: [err.message] }, !!err.errors);
                setLoading(btnOut, false);
            }
        });
    }

    // ---------- scan ID card karyawan (QR berisi NRK) untuk petugas seal ----------
    // Hanya kamera live (tanpa upload foto); tanpa kamera: cari nama / NRK. Pembaca QR dimuat di awal,
    // dan data karyawan yang sudah pernah dicari disimpan supaya scan ulang langsung terisi.
    const scanDlg = document.getElementById('scanner');
    if (scanDlg) {
        const video = scanDlg.querySelector('video');
        const liveBox = scanDlg.querySelector('[data-scan-live]');
        const statusEl = scanDlg.querySelector('[data-scan-status]');
        const titleEl = scanDlg.querySelector('[data-scan-title]');
        const manualForm = scanDlg.querySelector('[data-scan-manual]');
        const manualInput = manualForm.querySelector('input');
        const warnEl = scanDlg.querySelector('[data-scan-warn]');
        const resultsEl = scanDlg.querySelector('[data-scan-results]');
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        // getUserMedia & BarcodeDetector hanya tersedia di HTTPS / localhost
        const canLive = window.isSecureContext && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        let detector = null;
        try { if ('BarcodeDetector' in window) detector = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e) {}
        // pick(emp) mengisi target (slot / daftar petugas); kembalikan pesan error kalau ditolak
        let pick = null, opener = null, stream = null, timer = null, looking = false, lastBad = null, libLoading = null;
        // hl = target yang sedang diisi boleh karyawan harian lepas (petugas muat)
        let opts = { hl: false };
        const known = {};    // sumber|NRK => data karyawan yang sudah pernah dicari di halaman ini

        const loadLib = () => window.jsQR ? Promise.resolve() : (libLoading = libLoading || new Promise((resolve, reject) => {
            const tag = document.createElement('script');
            tag.src = scanDlg.dataset.lib;
            tag.onload = resolve;
            tag.onerror = () => { libLoading = null; tag.remove(); reject(new Error('Pembaca QR gagal dimuat. Periksa sinyal lalu coba lagi.')); };
            document.head.appendChild(tag);
        }));
        // muat pembaca QR di awal supaya scan pertama tidak menunggu download
        (window.requestIdleCallback || (fn => setTimeout(fn, 800)))(() => loadLib().catch(() => {}));

        function setStatus(msg, kind) {
            statusEl.textContent = msg;
            statusEl.className = 'sg-scan__status' + (kind ? ' is-' + kind : '');
        }

        // ---- membaca QR ----
        // pembaca bawaan browser: undefined = tidak tersedia / gagal, null = tidak ada QR
        async function nativeScan(source) {
            if (!detector) return undefined;
            try {
                const found = await detector.detect(source);
                return found.length && found[0].rawValue.trim() ? found[0].rawValue.trim() : null;
            } catch (e) { return undefined; }
        }
        function jsqrScan(source, sx, sy, sw, sh, maxSide, inversion) {
            const scale = Math.min(1, maxSide / Math.max(sw, sh));
            canvas.width = Math.round(sw * scale);
            canvas.height = Math.round(sh * scale);
            ctx.drawImage(source, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
            const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = window.jsQR(img.data, canvas.width, canvas.height, { inversionAttempts: inversion });
            return code && code.data.trim() ? code.data.trim() : null;
        }
        // ---- data karyawan & slot petugas ----
        async function fetchEmployee(karid) {
            const key = (opts.hl ? 'hl|' : 'hrd|') + karid;
            if (known[key]) return known[key];
            const res = await fetch(`${scanDlg.dataset.url}?karid=${encodeURIComponent(karid)}${opts.hl ? '&hl=1' : ''}`, { headers: { 'Accept': 'application/json' } });
            let json = {};
            try { json = await res.json(); } catch (e) {}
            if (!res.ok) throw new Error(json.message || 'Gagal terhubung ke server. Coba lagi.');
            return (known[key] = json.employee);
        }
        // keterangan di bawah nama (sama dengan GateController::personMeta)
        function personMeta(emp) {
            return ['NRK ' + emp.karid, emp.depnm].filter(Boolean).join(' · ');
        }
        // ---- daftar petugas (orang muat, security): tambah dari scan, hapus per orang ----
        function syncPeople(list) {
            const n = list.querySelectorAll('[data-people-list] li').length;
            const count = list.closest('.sg-field').querySelector('[data-people-count]');
            count.textContent = `${n}/${list.dataset.max}`;
            count.classList.toggle('is-done', n > 0);
            list.querySelector('[data-people-add]').hidden = n >= parseInt(list.dataset.max, 10);
        }
        // foto HRD hasil scan (emp.foto) + inisial cadangan; markup sama dengan partials/person-avatar
        function personAvatar(emp) {
            const span = document.createElement('span');
            span.className = 'sg-avatar' + (emp.foto ? '' : ' is-broken');
            span.setAttribute('aria-hidden', 'true');
            if (emp.foto) {
                const img = document.createElement('img');
                img.alt = '';
                img.referrerPolicy = 'no-referrer';
                img.onerror = () => span.classList.add('is-broken');
                img.src = emp.foto;
                span.appendChild(img);
            }
            const ini = document.createElement('span');
            ini.className = 'sg-avatar__initials';
            ini.textContent = String(emp.nama || '').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || '?';
            span.appendChild(ini);
            return span;
        }
        function addPerson(list, emp) {
            const inputs = Array.from(list.querySelectorAll('input[type=hidden]'));
            const token = emp.token || emp.karid;
            if (inputs.some(i => i.value === token)) return `${emp.nama} sudah ada di daftar ${list.dataset.label.toLowerCase()}.`;
            if (inputs.length >= parseInt(list.dataset.max, 10)) return `${list.dataset.label} maksimal ${list.dataset.max} orang.`;
            const li = document.createElement('li');
            li.className = 'sg-people__item';
            li.innerHTML = `<input type="hidden"><span class="sg-person__body"><strong></strong><small></small></span>
                <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-people-remove>${document.querySelector('[data-icon-close]').innerHTML}</button>`;
            const input = li.querySelector('input');
            input.name = list.dataset.name + '[]';
            input.value = token;
            li.querySelector('strong').textContent = emp.nama;
            li.querySelector('small').textContent = personMeta(emp);
            input.after(personAvatar(emp));
            li.querySelector('button').setAttribute('aria-label', 'Hapus ' + emp.nama);
            list.querySelector('[data-people-list]').appendChild(li);
            syncPeople(list);
            const field = list.closest('.sg-field');
            field.classList.remove('is-error');
            const hint = field.querySelector('.sg-hint');
            if (hint) hint.hidden = true;
            list.dispatchEvent(new Event('input', { bubbles: true }));
            return null;
        }

        function fillSlot(el, emp) {
            el.querySelector('input[type=hidden]').value = emp.karid;
            el.querySelector('[data-person-name]').textContent = emp.nama;
            el.querySelector('[data-person-meta]').textContent = 'NRK ' + emp.karid + (emp.depnm ? ' · ' + emp.depnm : '');
            el.querySelector('[data-person-btn]').textContent = 'Ganti';
            // foto HRD menggantikan ikon ID card (scan ulang: foto lama diganti)
            el.querySelectorAll('.sg-avatar').forEach(a => a.remove());
            const icon = el.querySelector('.sg-person__icon');
            icon.hidden = true;
            icon.before(personAvatar(emp));
            el.classList.add('is-filled');
            const field = el.closest('.sg-field');
            field.classList.remove('is-error');
            const hint = field.querySelector('.sg-hint');
            if (hint) hint.hidden = true;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
        // ---- dialog (kamera live / foto ulang / ketik NRK) ----
        // isi QR ID card -> NRK: tanpa spasi; lebih dari 6 karakter diambil 6 terakhir (sama dengan server)
        function normalizeKarid(raw) {
            const v = String(raw).replace(/\s+/g, '');
            return v.length > 6 ? v.slice(-6) : v;
        }
        async function lookup(raw) {
            const karid = normalizeKarid(raw);
            looking = true;
            setStatus(`Mencari NRK ${karid}…`);
            try {
                const problem = pick(await fetchEmployee(karid));
                if (problem) throw new Error(problem);
                closeScanner();
            } catch (err) {
                setStatus(err.message, 'error');
                // QR yang sama tidak dicari ulang terus-menerus selama masih di depan kamera
                lastBad = karid;
                setTimeout(() => { if (lastBad === karid) lastBad = null; }, 3000);
            } finally {
                looking = false;
            }
        }
        function stopLive() {
            clearTimeout(timer);
            if (stream) stream.getTracks().forEach(t => t.stop());
            stream = null;
            video.srcObject = null;
        }
        function tick() {
            timer = setTimeout(async () => {
                if (!stream) return;
                if (!looking && video.readyState >= 2) {
                    let code = await nativeScan(video);
                    if (code === undefined && window.jsQR) {
                        // cukup area tengah (kotak bidik) supaya cepat
                        const w = video.videoWidth, h = video.videoHeight, c = Math.min(w, h) * 0.75;
                        code = jsqrScan(video, (w - c) / 2, (h - c) / 2, c, c, 640, 'dontInvert');
                    }
                    if (code && normalizeKarid(code) !== lastBad) await lookup(code);
                }
                if (stream) tick();
            }, 120);
        }
        async function startLive() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
                if (scanDlg.hidden) { stopLive(); return; }
                video.srcObject = stream;
                await video.play();
                setStatus('Arahkan kamera ke QR code di ID card karyawan.');
                tick();
            } catch (e) {
                stopLive();
                liveBox.hidden = true;
                const denied = e && (e.name === 'NotAllowedError' || e.name === 'SecurityError');
                setStatus(denied ? 'Izin kamera ditolak. Izinkan kamera untuk situs ini di Chrome.'
                    : 'Kamera tidak bisa dibuka. Tutup lalu buka lagi scanner, atau periksa izin kamera Chrome.', 'warn');
            }
        }
        // o.hl: boleh karyawan harian lepas (petugas muat)
        function openScanner(label, onPick, from, o = {}) {
            pick = onPick;
            opener = from;
            lastBad = null;
            opts = { hl: !!o.hl };
            titleEl.textContent = label;
            manualInput.value = '';
            resetSearch();
            liveBox.hidden = !canLive;
            setStatus(canLive ? 'Membuka kamera…' : 'Kamera scan tidak tersedia di koneksi ini (perlu HTTPS / izin kamera Chrome).', canLive ? null : 'warn');
            scanDlg.hidden = false;
            document.body.classList.add('sg-noscroll');
            scanDlg.querySelector('[data-scan-close]').focus();
            // kamera langsung dinyalakan; pembaca QR dimuat paralel (tick menunggu sampai siap)
            if (canLive) {
                loadLib().catch(err => setStatus(err.message, 'error'));
                startLive();
            }
        }
        // dipakai script lain (Catat jam tiba di form gate in): pilih 1 karyawan lewat scan ID card / cari NRK
        window.sgOpenScanner = openScanner;
        window.sgAddPerson = addPerson;
        function closeScanner() {
            stopLive();
            scanDlg.hidden = true;
            document.body.classList.remove('sg-noscroll');
            if (opener && document.contains(opener)) opener.focus();
            pick = opener = null;
        }

        document.addEventListener('click', e => {
            const slotBtn = e.target.closest('[data-person-scan]');
            if (slotBtn) {
                const el = slotBtn.closest('[data-person]');
                openScanner(el.dataset.label, emp => { fillSlot(el, emp); return null; }, slotBtn);
                return;
            }
            const addBtn = e.target.closest('[data-people-scan]');
            if (addBtn) {
                const list = addBtn.closest('[data-people]');
                openScanner(list.dataset.label, emp => addPerson(list, emp), addBtn, { hl: list.dataset.hl === '1' });
                return;
            }
            const removeBtn = e.target.closest('[data-people-remove]');
            if (removeBtn) {
                const list = removeBtn.closest('[data-people]');
                removeBtn.closest('li').remove();
                syncPeople(list);
                list.dispatchEvent(new Event('input', { bubbles: true }));
                list.querySelector('[data-people-scan]').focus();
            }
        });
        scanDlg.querySelector('[data-scan-close]').addEventListener('click', closeScanner);
        scanDlg.addEventListener('click', e => { if (e.target === scanDlg) closeScanner(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !scanDlg.hidden) closeScanner(); });
        // ---- cari nama / NRK (petugas tanpa ID card) ----
        let searchTimer = null, searchSeq = 0;
        const searchCache = {};   // sumber|kata kunci => hasil
        function resetSearch() {
            clearTimeout(searchTimer);
            searchSeq++;
            resultsEl.hidden = true;
            resultsEl.innerHTML = '';
            warnEl.hidden = true;
        }
        async function search(q) {
            const seq = ++searchSeq;
            const key = (opts.hl ? 'hl|' : 'hrd|') + q.toLowerCase();
            setStatus('Mencari…');
            try {
                let json = searchCache[key];
                if (!json) {
                    const res = await fetch(`${scanDlg.dataset.searchUrl}?q=${encodeURIComponent(q)}${opts.hl ? '&hl=1' : ''}`, { headers: { 'Accept': 'application/json' } });
                    try { json = await res.json(); } catch (e) { json = {}; }
                    if (!res.ok) throw new Error(json.message || 'Gagal terhubung ke server. Coba lagi.');
                    searchCache[key] = json;
                }
                if (seq !== searchSeq) return;   // sudah ada ketikan baru
                renderResults(json.results || [], q);
                warnEl.textContent = json.warning || '';
                warnEl.hidden = !json.warning;
            } catch (err) {
                if (seq === searchSeq) setStatus(err.message, 'error');
            }
        }
        function renderResults(list, q) {
            resultsEl.innerHTML = '';
            list.forEach(emp => {
                const li = document.createElement('li');
                li.innerHTML = '<button type="button" class="sg-scan__result"><strong></strong><dl></dl></button>';
                li.querySelector('strong').textContent = emp.nama;
                const dl = li.querySelector('dl');
                [['NRK', emp.karid], ['Department', emp.depnm]]
                    .forEach(([k, v]) => {
                        const dt = document.createElement('dt'), dd = document.createElement('dd');
                        dt.textContent = k;
                        dd.textContent = v || '-';
                        dl.append(dt, dd);
                    });
                li.querySelector('button').addEventListener('click', () => choose(emp));
                resultsEl.appendChild(li);
            });
            resultsEl.hidden = !list.length;
            setStatus(list.length
                ? `${list.length} karyawan cocok. Ketuk nama untuk memilih.`
                : `Tidak ada karyawan aktif yang cocok dengan "${q}".`, list.length ? '' : 'warn');
        }
        function choose(emp) {
            const problem = pick(emp);
            if (problem) { setStatus(problem, 'error'); return; }
            closeScanner();
        }
        manualInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const v = manualInput.value.trim();
            if (v.length < 2) { resetSearch(); setStatus(''); return; }
            searchTimer = setTimeout(() => search(v), 300);
        });
        // NRK + Enter (juga scanner barcode USB/Bluetooth) langsung dipilih; selain itu cari nama
        manualForm.addEventListener('submit', e => {
            e.preventDefault();
            const v = manualInput.value.trim();
            if (!v || looking) return;
            if (/^\d{3,}$/.test(v.replace(/\s+/g, ''))) { resetSearch(); lookup(v); return; }
            if (v.length >= 2) { clearTimeout(searchTimer); search(v); }
        });
    }

    const form = document.getElementById('gateForm');
    if (!form) return;

    const editing = form.dataset.mode === 'edit';   // perbaiki data container yang sudah tiba / keluar
    const chunkSize = parseInt(form.dataset.chunk, 10);
    const btnSubmit = document.getElementById('btnSubmit');
    const thumbs = document.getElementById('contThumbs');
    const busy = new Set();          // upload yang sedang berjalan
    let dirty = false;
    const { clear: clearErrors, show: showErrors } = errorBox(form, document.getElementById('formAlert'), document.getElementById('formAlertList'));

    // ---------- tab per bagian (Container, Truk & driver, Pemeriksaan, ...) ----------
    // menu langkah di atas form berfungsi sebagai tab: hanya bagian yang dipilih yang tampil
    const stepper = document.getElementById('gateStepper');
    const tabs = Array.from(stepper.querySelectorAll('[data-tab]'));
    const panels = Array.from(form.querySelectorAll('[data-panel]'));
    let activeTab = null;
    function showTab(name, scroll) {
        activeTab = name;
        tabs.forEach(li => {
            const on = li.dataset.tab === name;
            li.classList.toggle('is-active', on);
            li.querySelector('a').setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(p => { p.hidden = p.dataset.panel !== name; });
        if (scroll) stepper.scrollIntoView({ block: 'start' });
    }
    // tombol sebelumnya / berikutnya di bawah tiap tab; form baru: Simpan draft di kiri tombol berikutnya,
    // tab terakhir (Hasil): Simpan draft + Simpan pemeriksaan
    // satu tab bisa terdiri dari beberapa elemen [data-panel] (mode edit, tab Muat: lokasi + data muat + centang carton):
    // navigasi di bawah elemen terakhir tab itu
    const tabNames = [...new Set(panels.map(p => p.dataset.panel))]
        .sort((a, b) => tabs.findIndex(li => li.dataset.tab === a) - tabs.findIndex(li => li.dataset.tab === b));
    tabNames.forEach((name, i) => {
        const nav = document.createElement('div');
        nav.className = 'sg-panel__nav';
        const prev = tabNames[i - 1], next = tabNames[i + 1];
        const label = n => stepper.querySelector(`[data-tab="${n}"] a`).textContent.replace(/^\d+\.\s*/, '');
        nav.innerHTML = (prev ? `<button type="button" class="sg-btn" data-go="${prev}">‹ ${label(prev)}</button>` : '<span></span>')
            + '<div class="sg-panel__go">'
            + (editing ? `<button type="button" class="sg-btn ${next ? '' : 'sg-btn--primary'}" data-save disabled>Belum ada perubahan</button>`
                : '<button type="button" class="sg-btn" data-draft>Simpan draft</button>')
            + (next ? `<button type="button" class="sg-btn sg-btn--primary" data-go="${next}">${label(next)} ›</button>` : '')
            + '</div>';
        if (!next && !editing) nav.querySelector('.sg-panel__go').appendChild(btnSubmit);
        const last = panels.filter(p => p.dataset.panel === name).pop();
        nav.dataset.panel = name;
        if (last.classList.contains('sg-panel')) last.appendChild(nav); else { last.after(nav); panels.push(nav); }   // ikut disembunyikan showTab
    });
    const draftBtns = Array.from(form.querySelectorAll('[data-draft]'));
    const saveBtns = Array.from(form.querySelectorAll('[data-save]'));   // mode edit: Simpan perubahan per tab
    const editState = form.querySelector('[data-edit-state]');
    // bar "Mode edit" menempel tepat di bawah baris tab
    const syncStepperH = () => document.documentElement.style.setProperty('--stepper-h', stepper.offsetHeight + 'px');
    syncStepperH();
    window.addEventListener('resize', syncStepperH);
    // mode edit: foto & video muat / seal / keluar (process-input) langsung tersimpan saat diambil; tanda tangan ikut Simpan perubahan
    form.querySelectorAll('[data-out-media]').forEach(initOutMedia);
    const editPads = Array.from(form.querySelectorAll('[data-sign]')).map(initSignPad);
    // mode edit, container di MIF lain / dalam perjalanan: tab Muat, Seal, Gate out hanya dilihat (server melewati data ini)
    if (form.dataset.processLocked === '1') {
        // tab Muat tetap terbuka untuk MIF yang sudah pernah memuat container ini (data-load-locked="0")
        const lockedSel = form.dataset.loadLocked === '1' ? '[data-panel="load"], [data-panel="seal"], [data-panel="out"]' : '[data-panel="seal"], [data-panel="out"]';
        form.querySelectorAll(lockedSel).forEach(p => {
            if (p.matches('[data-door], #ckSection')) return;
            p.querySelectorAll('input, select, textarea, button').forEach(el => { if (!el.closest('.sg-panel__nav')) el.disabled = true; });
            p.querySelectorAll('[data-sign]').forEach(el => { el.style.pointerEvents = 'none'; });
        });
    }
    // truk sudah keluar: hanya foto & video, isian tab Muat, centang carton (termasuk jendela daftar / detail / QR-nya)
    // dan petugas security gate out yang bisa diubah, isian lain terkunci (server hanya menyimpan itu)
    if (form.dataset.mediaOnly === '1') {
        const keep = el => el.closest('[data-upload], [data-sim-open], [data-out-media], .sg-sim__upload, #contThumbs, .sg-panel__nav, #ckSection, #ckModal, #ckDetail, [data-door], [data-field="gate_port_at"], #panel-load, [data-field="gate_out_guards"]');
        form.querySelectorAll('input, select, textarea, button').forEach(el => { if (!keep(el)) el.disabled = true; });
        form.classList.add('is-media-only');
    }
    form.addEventListener('click', e => {
        const btn = e.target.closest('[data-go]');
        if (btn) showTab(btn.dataset.go, true);
    });
    stepper.addEventListener('click', e => {
        const li = e.target.closest('[data-tab]');
        if (!li) return;
        e.preventDefault();
        showTab(li.dataset.tab, true);
    });
    gateTabs.reveal = el => {
        const panel = el.closest('[data-panel]');
        if (panel && panel.dataset.panel !== activeTab) showTab(panel.dataset.panel, false);
    };
    // tab yang berisi error / pertanyaan belum dijawab diberi tanda merah
    gateTabs.sync = () => tabs.forEach(li => {
        const panel = form.querySelector(`[data-panel="${li.dataset.tab}"]`);
        li.classList.toggle('has-error', !!(panel && panel.querySelector('.is-error, .is-missing')));
    });

    // ---------- checklist pemeriksaan ----------
    const checks = Array.from(form.querySelectorAll('[data-check]'));
    const summary = document.getElementById('checkSummary');
    function checkState(item) {
        const picked = item.querySelector('input[type=radio]:checked');
        const v = picked ? picked.value : null;
        return { v, issue: !!v && v !== item.dataset.expect, note: item.querySelector('.sg-check__note input').value.trim() };
    }
    // item opsional (hanging truk LCL) boleh tidak dijawab; kalau dijawab dan temuan tetap wajib catatan
    function checkComplete(st, item) {
        if (!st.v) return !!(item && item.dataset.optional);
        return !st.issue || !!st.note;
    }
    const requiredChecks = checks.filter(i => !i.dataset.optional);
    function syncChecklist() {
        let answered = 0, issues = 0;
        checks.forEach(item => {
            const st = checkState(item);
            item.classList.toggle('is-ok', !!st.v && !st.issue);
            item.classList.toggle('is-issue', st.issue);
            item.querySelector('.sg-check__note').hidden = !st.issue;
            if (checkComplete(st, item)) item.classList.remove('is-missing');
            if (st.v && !item.dataset.optional) answered++;
            if (st.issue) issues++;
        });
        form.querySelectorAll('[data-check-section]').forEach(sec => {
            const items = Array.from(sec.querySelectorAll('[data-check]:not([data-optional])'));
            const done = items.filter(i => checkState(i).v).length;
            const badge = sec.querySelector('[data-check-count]');
            badge.textContent = `${done}/${items.length}`;
            badge.classList.toggle('is-done', done === items.length);
        });
        const left = requiredChecks.length - answered;
        summary.textContent = left
            ? `${left} dari ${requiredChecks.length} pertanyaan pemeriksaan belum dijawab.` + (issues ? ` ${issues} temuan sejauh ini.` : '')
            : (issues ? `Semua pertanyaan dijawab · ${issues} temuan. Periksa lagi sebelum memilih Lulus.` : 'Semua pertanyaan dijawab · tidak ada temuan.');
        summary.classList.toggle('is-warn', issues > 0);
    }
    function checklistJson() {
        const out = {};
        checks.forEach(item => {
            const st = checkState(item);
            if (st.v) out[item.dataset.check] = st.issue && st.note ? { v: st.v, n: st.note } : { v: st.v };
        });
        return JSON.stringify(out);
    }
    // tandai pertanyaan yang belum dijawab / temuan tanpa catatan; kembalikan pesan error
    function checklistProblems() {
        const missing = [], noNote = [];
        checks.forEach(item => {
            const st = checkState(item);
            item.classList.remove('is-missing');
            if (!st.v) { if (!item.dataset.optional) missing.push(item); } else if (!checkComplete(st, item)) noNote.push(item);
        });
        missing.concat(noNote).forEach(i => i.classList.add('is-missing'));
        const msgs = [];
        if (missing.length) msgs.push(`Jawab semua pertanyaan pemeriksaan (${missing.length} belum dijawab).`);
        if (noNote.length) msgs.push(`Isi catatan untuk setiap temuan (${noNote.length} belum ada catatan).`);
        return { msgs, first: missing[0] || noNote[0] };
    }

    // ---------- stepper ----------
    function val(name) {
        if (form.querySelector(`input[type=radio][name="${name}"]`)) {
            const picked = form.querySelector(`input[name="${name}"]:checked`);
            return picked ? picked.value : '';
        }
        const el = form.elements[name];
        return el ? el.value.trim() : '';
    }
    function syncStepper() {
        const done = {
            truck: ['gate_driver', 'gate_sim_no', 'gate_sim_exp'].every(n => val(n))
                && form.querySelector('[data-upload="id"]').classList.contains('is-done'),
            check: checks.every(i => checkComplete(checkState(i), i)),
            // container lama yang sudah tiba tetap sah dengan min. 3 foto lama
            media: Array.from(form.querySelectorAll('[data-upload]:not([data-upload="id"])')).every(t => t.classList.contains('is-done')
                || (t.dataset.upload === 'cont' && editing && thumbs.children.length >= 3)),
            result: (val('gate_result') === '1' || (val('gate_result') === '0' && !!val('gate_result_note')))
                // petugas security gate in (kalau bagiannya ada; edit data lama boleh kosong)
                && (editing || !form.querySelector('[data-field="gate_in_guards"]') || !!form.querySelector('input[name="gate_in_guards[]"]')),
        };
        let currentSet = false;
        Object.entries(done).forEach(([step, ok]) => {
            const li = document.querySelector(`[data-step="${step}"]`);
            li.classList.toggle('is-done', ok);
            li.classList.toggle('is-current', !ok && !currentSet);
            if (!ok) currentSet = true;
        });
    }

    const simExpired = document.getElementById('simExpired');
    const resultNote = form.querySelector('[data-field="gate_result_note"]');
    const localToday = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    function syncAll() {
        syncChecklist();
        resultNote.hidden = val('gate_result') !== '0';
        simExpired.hidden = !(val('gate_sim_exp') && val('gate_sim_exp') < localToday);
        syncStepper();
        gateTabs.sync();
    }
    // ada perubahan yang perlu disimpan (foto / video, centang carton, lokasi pintu langsung tersimpan sendiri)
    function syncSave() {
        saveBtns.forEach(b => {
            if (b.classList.contains('is-loading')) return;
            b.disabled = !dirty;
            b.textContent = dirty ? 'Simpan perubahan' : 'Belum ada perubahan';
        });
        if (editState) {
            editState.textContent = dirty ? 'Ada perubahan belum disimpan' : 'Belum ada perubahan';
            editState.classList.toggle('is-dirty', dirty);
        }
    }
    function markDirty(target) {
        if (target.type === 'file' || target.closest('#ckSection, [data-door], [data-out-media], [data-upload], .sg-sim__upload')) return;
        dirty = true;
        // tab yang isiannya berubah diberi titik sampai disimpan
        const panel = target.closest('[data-panel]');
        const li = panel && stepper.querySelector(`[data-tab="${panel.dataset.panel}"]`);
        if (li && editing) li.classList.add('is-dirty');
        syncSave();
    }
    form.addEventListener('input', e => {
        markDirty(e.target);
        if (e.target.name === 'contno') upperOnInput(e.target);
        syncAll();
    });
    form.addEventListener('change', e => markDirty(e.target));
    syncSave();
    // tanda tangan baru di pad (canvas tidak memicu input)
    form.querySelectorAll('[data-sign] canvas').forEach(cv => cv.addEventListener('pointerup', () => markDirty(cv)));
    const cancelLink = form.querySelector('[data-edit-cancel]');
    if (cancelLink) cancelLink.addEventListener('click', async e => {
        if (!dirty) return;
        e.preventDefault();
        if (await sgConfirm('Perubahan yang belum disimpan akan hilang.', { title: 'Batalkan edit?', type: 'warning', okText: 'Ya, batalkan', cancelText: 'Lanjut edit' })) {
            dirty = false;
            location.href = cancelLink.href;
        }
    });
    form.addEventListener('change', syncAll);
    syncAll();
    // pindah SP centang carton (?sp=, partials/cartons) di mode edit: langsung kembali ke tab Muat
    showTab(new URLSearchParams(location.search).has('sp') && tabNames.includes('load') ? 'load' : 'container', false);

    // jenis truk: pilihan dropdown, atau teks ketikan kalau memilih "Lainnya"
    const truckPick = form.elements.gate_truck_type_pick, truckOther = form.elements.gate_truck_type_other;
    function truckTypeValue() {
        if (truckPick.value !== @json($truckTypeOther ?? 'Lainnya')) return truckPick.value;
        return truckOther.value.trim() || truckPick.value;   // kosong -> server minta diisi
    }
    if (truckPick && truckOther) truckPick.addEventListener('change', () => {
        const other = truckPick.value === @json($truckTypeOther ?? 'Lainnya');
        truckOther.hidden = !other;
        if (other) truckOther.focus();
    });

    function fields() {
        const fd = new FormData();
        ['contno', 'gate_unit', 'gate_driver', 'gate_driver_hp', 'gate_sim_no', 'gate_sim_exp',
            'gate_result', 'gate_result_note'].forEach(n => {
            if (form.elements[n]) fd.append(n, n === 'gate_result_note' && val('gate_result') !== '0' ? '' : val(n));
        });
        fd.append('checklist', checklistJson());
        if (form.elements.gate_check_note) fd.append('gate_check_note', form.elements.gate_check_note.value);
        if (form.elements.gate_truck_type_pick) fd.append('gate_truck_type', truckTypeValue());
        form.querySelectorAll('input[name="gate_in_guards[]"]').forEach(i => fd.append(i.name, i.value));
        // petugas security gate out (mode edit setelah truk keluar); penanda supaya daftar kosong tetap dicek server
        if (form.querySelector('[data-field="gate_out_guards"]')) {
            fd.append('gate_out_guards_sent', '1');
            form.querySelectorAll('input[name="gate_out_guards[]"]').forEach(i => fd.append(i.name, i.value));
        }
        // data seal & muat: tab Seal / Muat di mode edit (process-input)
        ['gate_seal_receiver_nrk', 'gate_seal_installer_nrk', 'gate_seal_supervisor_nrk', 'gate_seal_inspector_nrk'].forEach(n => {
            if (form.elements[n]) fd.append(n, val(n));
        });
        form.querySelectorAll('input[name="seal_check[]"]:checked').forEach(cb => fd.append('seal_check[]', cb.value));
        // data muat (berita acara stuffing & dokumen pengiriman)
        form.querySelectorAll('[data-stuffing] input[name]').forEach(i => fd.append(i.name, i.value));
        editPads.filter(p => p.changed()).forEach(p => fd.append('sign_' + p.key, p.data()));
        return fd;
    }

    function renderMedia(data) {
        const idTile = form.querySelector('[data-upload="id"]');
        const idImg = idTile.querySelector('.sg-upload__thumb');
        idTile.classList.toggle('is-done', !!data.id);
        idImg.hidden = !data.id;
        if (data.id) idImg.src = data.id;

        // foto 5 sisi container: { depan: url|null, ... }
        form.querySelectorAll('[data-upload="cont"]').forEach(tile => {
            const url = data.cont[tile.dataset.slot];
            const img = tile.querySelector('.sg-upload__thumb');
            tile.classList.toggle('is-done', !!url);
            img.hidden = !url;
            if (url) img.src = url;
        });
        document.getElementById('contOld').hidden = !data.cont_old.length;
        thumbs.innerHTML = data.cont_old.map((f, i) => `
            <div class="sg-thumb" data-file="${f.file}">
                <img src="${f.url}" alt="Foto container lama ${i + 1}">
                <button type="button" class="sg-thumb__del" aria-label="Hapus foto">${document.querySelector('[data-icon-trash]').innerHTML}</button>
            </div>`).join('');

        const vTile = form.querySelector('[data-upload="video"]');
        vTile.classList.toggle('is-done', !!data.video);
        const link = document.getElementById('videoLink');
        link.hidden = !data.video;
        if (data.video) link.href = data.video;
        syncStepper();
    }

    form.querySelectorAll('[data-upload]').forEach(tile => {
        const kind = tile.dataset.upload;
        const input = tile.querySelector('input[type=file]');
        const bar = tile.querySelector('.sg-progress');
        const hint = tile.querySelector('.sg-upload__hint');
        if (!input) return;   // identitas driver: lewat dialog Foto SIM

        input.addEventListener('change', async () => {
            const file = input.files[0];
            input.value = '';
            if (!file) return;
            clearErrors();
            tile.classList.remove('is-error');

            const wasDone = tile.classList.contains('is-done');
            busy.add(tile);
            try {
                const res = await uploadMedia(form.dataset.uploadUrl, chunkSize, kind, file, {
                    video: kind === 'video', maxSec: parseInt(tile.dataset.maxSec || '60', 10), tile, hint,
                    extra: tile.dataset.slot ? { slot: tile.dataset.slot } : null,
                });
                hint.textContent = hint.dataset.hint;
                renderMedia(res);
            } catch (err) {
                hint.textContent = '⚠ ' + err.message;
                tile.classList.add('is-error');
                tile.classList.toggle('is-done', wasDone);
            } finally {
                busy.delete(tile);
                tile.classList.remove('is-uploading');
                bar.hidden = true;
            }
        });
    });

    // ---------- Foto SIM driver (dialog #simDlg) ----------
    // Seperti scan ID card: kamera live, SIM diarahkan ke bingkai; begitu gambar diam, frame dikirim ke server untuk dibaca
    // (App\Services\SimOcr). Terbaca (no. SIM + nama / masa berlaku) -> foto dibekukan & data terisi; belum -> coba lagi.
    // Tombol Ambil foto = ambil manual. Tanpa kamera live (HTTP): kamera bawaan / galeri.
    // Security mencocokkan & memperbaiki -> Simpan: foto diunggah & data masuk ke form.
    // Sebelum Simpan tidak ada yang tersimpan; Batal membuang foto.
    const simDlg = document.getElementById('simDlg');
    const idTile = form.querySelector('[data-sim-open]');
    if (simDlg && idTile) {
        const q = sel => simDlg.querySelector(sel);
        const liveBox = q('[data-sim-live]'), video = liveBox.querySelector('video');
        const shotBox = q('[data-sim-shot]'), shotImg = shotBox.querySelector('img');
        const captureBtn = q('[data-sim-capture]'), cameraBtn = q('[data-sim-camera]'), retakeBtn = q('[data-sim-retake]');
        const statusEl = q('[data-sim-status]'), noteEl = q('[data-sim-note]'), saveBtn = q('[data-sim-save]');
        const canLive = window.isSecureContext && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        // field dialog -> field form
        const FIELDS = { nama: ['simNama', 'gate_driver'], sim_no: ['simNo', 'gate_sim_no'], sim_exp: ['simExp', 'gate_sim_exp'] };
        const dlgInput = key => document.getElementById(FIELDS[key][0]);
        let stream = null, shot = null, shotUrl = null, seq = 0, saving = false;
        // scan otomatis: frame kecil untuk cek gambar diam, jeda antar percobaan baca
        const probe = document.createElement('canvas');
        probe.width = 80;
        probe.height = 60;
        const probeCtx = probe.getContext('2d', { willReadFrequently: true });
        let autoTimer = null, reading = false, prevFrame = null, still = 0, nextTry = 0, tries = 0;

        const setStatus = (msg, kind) => {
            statusEl.textContent = msg || '';
            statusEl.className = 'sg-scan__status' + (kind ? ' is-' + kind : '');
        };
        function fieldError(key, msg) {
            const field = q(`[data-sim-field="${key}"]`);
            const hintEl = field.querySelector('.sg-hint');
            field.classList.toggle('is-error', !!msg);
            hintEl.hidden = !msg;
            hintEl.textContent = msg || '';
        }
        function markAuto(key, on) {
            q(`[data-sim-field="${key}"]`).classList.toggle('is-ocr', on);
            noteEl.hidden = !simDlg.querySelector('.sg-sim__fields .is-ocr');
        }
        function stopLive() {
            clearTimeout(autoTimer);
            autoTimer = null;
            liveBox.classList.remove('is-reading');
            if (stream) stream.getTracks().forEach(t => t.stop());
            stream = null;
            video.srcObject = null;
        }
        // tampilan: kamera (belum ada foto) atau hasil foto
        function showCamera() {
            seq++;
            shot = null;
            shotBox.hidden = true;
            retakeBtn.hidden = true;
            liveBox.hidden = !canLive;
            captureBtn.hidden = !canLive;
            cameraBtn.hidden = canLive;
            saveBtn.disabled = true;
            if (!canLive) {
                // HTTP tanpa izin kamera browser: preview langsung tidak bisa, pakai kamera bawaan tablet
                setStatus('Preview kamera tidak tersedia di koneksi ini (perlu HTTPS / izin kamera Chrome). Tekan Foto SIM untuk membuka kamera tablet.', 'warn');
                return;
            }
            setStatus('Membuka kamera…');
            captureBtn.disabled = true;
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false })
                .then(async s => {
                    if (simDlg.hidden || shot) { s.getTracks().forEach(t => t.stop()); return; }
                    stream = s;
                    video.srcObject = s;
                    await video.play().catch(() => {});
                    captureBtn.disabled = false;
                    setStatus('Arahkan kamera ke SIM di dalam bingkai, tahan sebentar. Data terbaca otomatis.');
                    prevFrame = null;
                    still = tries = 0;
                    nextTry = Date.now() + 600;
                    autoTick();
                })
                .catch(err => {
                    stopLive();
                    liveBox.hidden = captureBtn.hidden = true;
                    cameraBtn.hidden = false;
                    const denied = err && (err.name === 'NotAllowedError' || err.name === 'SecurityError');
                    setStatus(denied ? 'Izin kamera ditolak. Izinkan kamera untuk situs ini di Chrome, atau pakai tombol Foto SIM.'
                        : 'Kamera tidak bisa dibuka. Pakai tombol Foto SIM.', 'warn');
                });
        }
        // bekukan foto di dialog (kamera dimatikan)
        function showShot(blob) {
            stopLive();
            shot = blob;
            if (shotUrl) URL.revokeObjectURL(shotUrl);
            shotUrl = URL.createObjectURL(blob);
            shotImg.src = shotUrl;
            shotBox.hidden = false;
            liveBox.hidden = captureBtn.hidden = cameraBtn.hidden = true;
            retakeBtn.hidden = false;
            saveBtn.disabled = false;
        }
        // hasil baca -> isian dialog (biru = otomatis); kembalikan jumlah yang terisi
        function fillFields(r) {
            let got = 0;
            Object.keys(FIELDS).forEach(key => {
                if (!r[key]) return;
                dlgInput(key).value = r[key];
                markAuto(key, true);
                fieldError(key, null);
                got++;
            });
            setStatus(got === 3 ? 'Data SIM terbaca. Cocokkan dengan kartu, lalu Simpan.'
                : got ? 'Sebagian data terbaca. Lengkapi yang kosong atau Foto ulang, lalu Simpan.'
                : 'Data SIM tidak terbaca. Isi manual atau Foto ulang lebih dekat.', got === 3 ? null : 'warn');
            return got;
        }
        function readSim(blob) {
            const fd = new FormData();
            fd.append('foto', blob, 'sim.jpg');
            return post(form.dataset.ocrUrl, fd);
        }
        function grabFrame() {
            const c = document.createElement('canvas');
            c.width = video.videoWidth;
            c.height = video.videoHeight;
            c.getContext('2d').drawImage(video, 0, 0);
            return new Promise(resolve => c.toBlob(resolve, 'image/jpeg', 0.92));
        }
        // ambil manual (tombol / kamera bawaan / galeri): langsung dibekukan lalu dibaca
        async function useShot(file) {
            const my = ++seq;
            const blob = await compressImage(file);
            if (my !== seq) return;
            showShot(blob);
            setStatus('Membaca data SIM…');
            try {
                const r = await readSim(blob);
                if (my === seq) fillFields(r);
            } catch (err) {
                if (my === seq) setStatus((err.message || 'SIM tidak bisa dibaca.') + ' Isi data manual.', 'warn');
            }
        }
        // scan otomatis: tiap 250 ms bandingkan frame kecil; diam +-0.75 dtk & cukup terang -> kirim ke server
        function autoTick() {
            autoTimer = setTimeout(async () => {
                if (!stream) return;
                if (!reading && video.readyState >= 2) {
                    probeCtx.drawImage(video, 0, 0, probe.width, probe.height);
                    const px = probeCtx.getImageData(0, 0, probe.width, probe.height).data;
                    const gray = new Uint8Array(px.length / 4);
                    let sum = 0;
                    for (let i = 0; i < gray.length; i++) { gray[i] = (px[i * 4] + px[i * 4 + 1] + px[i * 4 + 2]) / 3; sum += gray[i]; }
                    let diff = 0;
                    if (prevFrame) for (let i = 0; i < gray.length; i++) diff += Math.abs(gray[i] - prevFrame[i]);
                    diff = prevFrame ? diff / gray.length : 99;
                    prevFrame = gray;
                    still = diff < 7 && sum / gray.length > 40 ? still + 1 : 0;
                    if (still >= 3 && Date.now() >= nextTry) await autoRead();
                }
                if (stream) autoTick();
            }, 250);
        }
        async function autoRead() {
            const my = seq;
            reading = true;
            liveBox.classList.add('is-reading');
            setStatus('Membaca SIM… tahan posisi kamera.');
            try {
                const blob = await compressImage(await grabFrame());
                const r = await readSim(blob);
                if (my !== seq || !stream) return;
                if (r.sim_no && (r.nama || r.sim_exp)) {
                    showShot(blob);
                    fillFields(r);
                    return;
                }
                tries++;
                setStatus(tries >= 3
                    ? 'SIM belum terbaca. Dekatkan kamera, hindari pantulan cahaya, atau tekan Ambil foto lalu isi manual.'
                    : 'SIM belum terbaca jelas. Pastikan seluruh kartu di dalam bingkai dan tidak silau.', 'warn');
            } catch (err) {
                if (my === seq && stream) setStatus(err.message || 'SIM tidak bisa dibaca. Coba lagi.', 'warn');
            } finally {
                reading = false;
                liveBox.classList.remove('is-reading');
                still = 0;
                nextTry = Date.now() + 800;
            }
        }
        function openSim(camera = true) {
            // data driver yang sudah ada di form jadi isian awal
            Object.keys(FIELDS).forEach(key => {
                dlgInput(key).value = document.getElementById(FIELDS[key][1]).value;
                markAuto(key, false);
                fieldError(key, null);
            });
            simDlg.hidden = false;
            document.body.classList.add('sg-noscroll');
            if (camera) showCamera();
            q('[data-sim-close]').focus();
        }
        function closeSim() {
            if (saving) return;
            seq++;
            stopLive();
            shot = null;
            if (shotUrl) { URL.revokeObjectURL(shotUrl); shotUrl = null; }
            shotImg.removeAttribute('src');
            simDlg.hidden = true;
            document.body.classList.remove('sg-noscroll');
            idTile.focus();
        }

        idTile.addEventListener('click', () => { if (!busy.has(idTile)) openSim(); });
        idTile.addEventListener('keydown', e => { if ((e.key === 'Enter' || e.key === ' ') && !busy.has(idTile)) { e.preventDefault(); openSim(); } });
        simDlg.querySelectorAll('[data-sim-close]').forEach(b => b.addEventListener('click', closeSim));
        simDlg.addEventListener('click', e => { if (e.target === simDlg) closeSim(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !simDlg.hidden) closeSim(); });
        retakeBtn.addEventListener('click', showCamera);
        // upload foto SIM dari galeri / file (tombol di bawah kotak identitas): langsung ke dialog tanpa kamera
        const fileBtn = form.querySelector('[data-sim-file]');
        if (fileBtn) fileBtn.addEventListener('change', () => {
            const file = fileBtn.files[0];
            fileBtn.value = '';
            if (!file || busy.has(idTile)) return;
            openSim(false);
            useShot(file);
        });
        captureBtn.addEventListener('click', async () => {
            if (!stream || video.readyState < 2) return;
            const b = await grabFrame();
            if (b) useShot(b);
        });
        simDlg.querySelectorAll('input[type=file]').forEach(input => input.addEventListener('change', () => {
            const file = input.files[0];
            input.value = '';
            if (file) useShot(file);
        }));
        Object.keys(FIELDS).forEach(key => dlgInput(key).addEventListener('input', () => {
            markAuto(key, false);
            fieldError(key, null);
        }));
        dlgInput('nama').addEventListener('input', e => upperOnInput(e.target));

        saveBtn.addEventListener('click', async () => {
            if (!shot) return;
            let bad = false;
            Object.keys(FIELDS).forEach(key => {
                const empty = !dlgInput(key).value.trim();
                fieldError(key, empty ? 'Wajib diisi.' : null);
                bad = bad || empty;
            });
            if (bad) { setStatus('Lengkapi data driver dulu.', 'error'); return; }

            saving = true;
            setLoading(saveBtn, true);
            busy.add(idTile);
            try {
                const res = await uploadChunked(form.dataset.uploadUrl, chunkSize, 'id', shot,
                    p => setStatus(`Menyimpan foto · ${Math.round(p * 100)}%`));
                renderMedia(res);
                // preview langsung dari foto di perangkat (tidak menunggu diambil ulang dari server)
                const thumb = idTile.querySelector('.sg-upload__thumb');
                if (thumb.dataset.localUrl) URL.revokeObjectURL(thumb.dataset.localUrl);
                thumb.dataset.localUrl = URL.createObjectURL(shot);
                thumb.src = thumb.dataset.localUrl;
                thumb.hidden = false;
                Object.keys(FIELDS).forEach(key => {
                    const input = document.getElementById(FIELDS[key][1]);
                    input.value = dlgInput(key).value.trim();
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                });
                saving = false;
                closeSim();
            } catch (err) {
                setStatus(err.message || 'Gagal menyimpan. Coba lagi.', 'error');
            } finally {
                saving = false;
                busy.delete(idTile);
                setLoading(saveBtn, false);
            }
        });
    }

    thumbs.addEventListener('click', async e => {
        const btn = e.target.closest('.sg-thumb__del');
        if (!btn) return;
        if (!await sgConfirm('Foto lama akan dihapus dan tidak bisa dikembalikan.', { type: 'danger', title: 'Hapus foto ini?', okText: 'Ya, hapus' })) return;
        const fd = new FormData();
        fd.append('kind', 'cont');
        fd.append('file', btn.closest('.sg-thumb').dataset.file);
        try {
            renderMedia(await post(form.dataset.deleteUrl, fd));
        } catch (err) {
            showErrors({ media: [err.message] }, false);
        }
    });

    // ---------- simpan draft / pemeriksaan / perubahan ----------
    // Simpan draft (tombol di setiap tab)
    draftBtns.forEach(btn => btn.addEventListener('click', async () => {
        clearErrors();
        setLoading(btn, true);
        try {
            await post(form.dataset.draftUrl, fields());
            dirty = false;
            draftBtns.forEach(b => { b.textContent = 'Draft tersimpan'; });
            setTimeout(() => draftBtns.forEach(b => { b.textContent = 'Simpan draft'; }), 2000);
        } catch (err) {
            showErrors(err.errors || { media: [err.message] }, !!err.errors);
        } finally {
            setLoading(btn, false);
        }
    }));

    async function submitForm(e) {
        const btn = e.currentTarget;
        clearErrors();
        if (busy.size) {
            showErrors({ media: ['Tunggu upload foto/video selesai.'] }, false);
            return;
        }
        const problems = checklistProblems();
        if (problems.msgs.length) {
            showErrors({ checklist: problems.msgs });
            gateTabs.reveal(problems.first);
            gateTabs.sync();
            problems.first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        // [judul, pesan, jenis, tombol]
        let ask;
        if (editing) {
            const from = form.dataset.origResult, to = val('gate_result');
            ask = from !== to && to === '0'
                ? ['Ubah hasil menjadi TIDAK LULUS?', 'Container tidak boleh dimuat dan EXIM harus mengganti container ini.', 'warning', 'Ya, tidak lulus']
                : from !== to && to === '1'
                    ? ['Ubah hasil menjadi LULUS?', 'Container boleh dimuat EXIM.', 'question', 'Ya, lulus']
                    : ['Simpan perubahan?', 'Jam tiba dan jam keluar tidak berubah.', 'question', 'Ya, simpan'];
        } else {
            ask = val('gate_result') === '0'
                ? ['Simpan pemeriksaan TIDAK LULUS?', 'Container tidak boleh dimuat. Jam gate in diambil saat ini dan tidak bisa diubah.', 'warning', 'Ya, simpan']
                : ['Simpan pemeriksaan sekarang?', 'Jam gate in diambil saat ini dan tidak bisa diubah.', 'question', 'Ya, simpan'];
        }
        if (!await sgConfirm(ask[1], { title: ask[0], type: ask[2], okText: ask[3] })) return;
        setLoading(btn, true);
        try {
            const res = await post(editing ? form.dataset.updateUrl : form.dataset.storeUrl, fields());
            dirty = false;
            window.location.href = res.redirect;
        } catch (err) {
            showErrors(err.errors || { media: [err.message] }, !!err.errors);
            setLoading(btn, false);
            syncSave();
        }
    }
    btnSubmit.addEventListener('click', submitForm);
    saveBtns.forEach(b => b.addEventListener('click', submitForm));

    window.addEventListener('beforeunload', e => {
        if (dirty || busy.size) { e.preventDefault(); e.returnValue = ''; }
    });
})();
</script>
<template data-icon-trash>@include('menu.exim-export.security.partials.icon', ['name' => 'trash'])</template>
<template data-icon-check>@include('menu.exim-export.security.partials.icon', ['name' => 'check'])</template>
<template data-icon-close>@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</template>
@include('menu.exim-export.security.partials.stuffing-scan')
@include('menu.exim-export.security.partials.realtime')
<script>
// Realtime websocket (window.ShipRT): event "cont" = container berubah (Security Gate HP lain,
// mulai / selesai stuffing, shipment plan) -> daftar container & jumlah filter dimuat ulang tanpa
// reload halaman; event "pack" = carton berubah (scan stuffing) -> centang carton container terpilih.
(function () {
    const RT = window.ShipRT;
    // truk LCL bersama: perubahan SP mana pun di truk ini dianggap container terpilih; carton mengikuti SP yang dicentang
    @php
        $rtSel = $hasSel ? [
            'contpk'   => (int) $selected->contpk,
            'contpks'  => $selected->members->pluck('contpk')->map(fn($v) => (int) $v)->values(),
            'exportpk' => (int) ($selected->ck->exportpk ?? $selected->exportpk ?? 0),
        ] : null;
    @endphp
    const SEL = @json($rtSel);
    const timers = {};
    const later = (key, fn) => { clearTimeout(timers[key]); timers[key] = setTimeout(fn, 200 + Math.random() * 500); };
    let listBusy = false;

    async function refreshList() {
        if (listBusy) return;
        listBusy = true;
        const list = document.querySelector('.sg-cards');
        if (list) list.classList.add('is-refreshing');   // garis tipis di atas daftar selama data dimuat
        try {
            const res = await fetch(location.href, { headers: { 'Accept': 'text/html' }, cache: 'no-store' });
            if (!res.ok || res.redirected) return; // sesi habis -> biarkan, halaman berikutnya minta login
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const cur = document.querySelector('.sg-cards'), next = doc.querySelector('.sg-cards');
            if (cur && next && cur.innerHTML !== next.innerHTML) cur.innerHTML = next.innerHTML;
            const nextCounts = doc.querySelectorAll('.sg-chip__count');
            document.querySelectorAll('.sg-chip__count').forEach((el, i) => {
                if (nextCounts[i] && el.textContent !== nextCounts[i].textContent) el.textContent = nextCounts[i].textContent;
            });
            const badge = document.querySelector('.sg-appbar__badge'), nextBadge = doc.querySelector('.sg-appbar__badge');
            if (badge && nextBadge) badge.textContent = nextBadge.textContent;
            // status pindah MIF di header (partials/transit): muncul / hilang tanpa reload
            const transit = document.getElementById('sgTransit'), nextTransit = doc.getElementById('sgTransit');
            if (transit && nextTransit && transit.innerHTML !== nextTransit.innerHTML) transit.innerHTML = nextTransit.innerHTML;
        } catch (e) {
        } finally {
            listBusy = false;
            document.querySelectorAll('.sg-cards.is-refreshing').forEach(l => l.classList.remove('is-refreshing'));
        }
    }

    // container yang sedang dibuka diubah di perangkat lain: jangan timpa isian, cukup beri tahu
    function notifyChanged() {
        if (document.getElementById('sgRtChanged')) return;
        const host = document.querySelector('.sg-split__detail .sg-main') || document.querySelector('.sg-split__detail');
        if (!host) return;
        const box = document.createElement('div');
        box.id = 'sgRtChanged';
        box.className = 'sg-alert sg-alert--warn';
        box.setAttribute('role', 'status');
        box.innerHTML = '<div><strong>Data container ini baru diubah di perangkat lain</strong>'
            + 'Muat ulang supaya yang tampil data terbaru. <button type="button" class="sg-btn" style="margin-top:6px">Muat ulang</button></div>';
        box.querySelector('button').addEventListener('click', () => location.reload());
        host.prepend(box);
    }

    RT.on(function (ev, d) {
        // pindah MIF / terima / batalkan pindah: badge di header (& daftar) langsung diperbarui
        if (ev === 'transit') { later('list', refreshList); return; }
        const mine = SEL && (!d.exportpk || d.exportpk === SEL.exportpk);
        if (ev === 'pack') {
            if (mine && window.sgCartonsReload) later('ck', window.sgCartonsReload);
            return;
        }
        if (!d.self) later('list', refreshList);
        if (mine && window.sgCartonsReload) later('ck', window.sgCartonsReload); // mulai / selesai stuffing ikut mengunci centang
        if (SEL && (d.contpk === SEL.contpk || SEL.contpks.includes(d.contpk)) && !d.self) notifyChanged();
    });
    // baru tersambung lagi setelah putus: kejar perubahan selama offline
    let wasOn = false;
    RT.onState(function (on) {
        if (on && wasOn) later('list', refreshList);
        wasOn = wasOn || on;
    });
    // cadangan saat websocket putus / belum tersambung (WiFi lemah): daftar & status pindah MIF di header
    // tetap diperbarui tiap 15 detik selama halaman terlihat
    setInterval(function () {
        if (document.visibilityState === 'visible' && !RT.connected) later('list', refreshList);
    }, 15000);
})();
</script>
</body>
</html>
