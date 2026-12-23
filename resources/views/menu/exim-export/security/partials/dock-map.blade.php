{{-- Peta live halaman Pintu (tab "Peta live" dock.blade.php). Data: GateDoorController::dockMap ($map), Leaflet lokal
     (public/leaflet-1.9.4), peta dasar Google satelit / OpenStreetMap (butuh internet di perangkat).
     Truk tanpa GPS: posisi dari status lokasi stuffing -- di pintu, area tunggu MIF (menunggu pintu / selesai muat),
     di jalan antar MIF (pindah belum diterima). Pilih truk = rute riwayat lokasi (cont_stuffing), termasuk muat 2 lokasi.
     Garis antar MIF mengikuti jalan (geo.road: titik belok dari area tunggu MIF pertama ke MIF kedua): dipakai garis jalan,
     posisi truk pindah MIF & rute truk terpilih.
     Atur posisi (security.gate.dock.geo): geser pabrik / area tunggu / pintu (pos security: MIF-nya sendiri; akun lain semua),
     gambar jalan (geser titik putih, ketuk garis = tambah titik, ketuk 2x titik = hapus), Ikuti jalan otomatis (rute
     OSRM / OpenStreetMap dari perangkat), Garis lurus, Impor GeoJSON pabrik & pintu ($geoEdit, akun bukan pos security).
     Batas lahan pabrik (geo.area, gaya peta bidang tanah): poligon kuning + label luas; belum diatur = kotak otomatis di
     sekeliling pabrik, pintu & area tunggu. Atur posisi: geser sudut, ketuk garis batas = tambah sudut, ketuk 2x = hapus. --}}
<section class="dkm" id="dkMap" data-pos="{{ $posMif ?? '' }}" data-edit-all="{{ $geoEdit ? 1 : 0 }}" data-geo-url="{{ route('security.gate.dock.geo') }}" data-link="{{ route('security.gate.index', ['cont' => '__CONT__']) }}">
    <div class="dkm__bar">
        <div class="dkm__filters" role="group" aria-label="Filter truk" id="dkmFilters"></div>
        <div class="dkm__tools">
            <div class="dkm__seg" role="group" aria-label="Peta dasar">
                <button type="button" data-base="sat">Satelit</button>
                <button type="button" data-base="osm">Peta</button>
            </div>
            <button type="button" class="sg-btn sg-btn--sm" id="dkmAreas" aria-pressed="true" title="Tampilkan / sembunyikan batas lahan pabrik">▭ Batas</button>
            <button type="button" class="sg-btn sg-btn--sm" id="dkmFit" title="Tampilkan semua lokasi">@include('menu.exim-export.security.partials.icon', ['name' => 'expand']) Semua</button>
            <button type="button" class="sg-btn sg-btn--sm" id="dkmEdit" aria-pressed="false" title="Geser area tunggu, pintu, pabrik & jalur jalan sesuai lokasi sebenarnya">✎ Atur posisi</button>
        </div>
    </div>
    <div class="dkm__body">
        <aside class="dkm__side">
            <div class="dkm__search">
                @include('menu.exim-export.security.partials.icon', ['name' => 'search'])
                <input type="search" id="dkmQ" class="form-control" placeholder="Cari container / pelat / SP" autocomplete="off" aria-label="Cari truk">
            </div>
            <ul class="dkm__list" id="dkmList" aria-label="Daftar truk"></ul>
        </aside>
        <div class="dkm__mapwrap">
            <div id="dkmMap" class="dkm__map" aria-label="Peta lokasi truk"></div>
            <div class="dkm__legend" aria-hidden="true">
                <span><i class="is-door"></i>Di pintu</span>
                <span><i class="is-long"></i>Di pintu &gt; 4 jam</span>
                <span><i class="is-gate"></i>Belum gate in</span>
                <span><i class="is-waiting"></i>Menunggu pintu</span>
                <span><i class="is-done"></i>Selesai muat</span>
                <span><i class="is-transit"></i>Pindah MIF</span>
                <span><i class="is-empty"></i>Pintu kosong</span>
            </div>
            <div class="dkm__editbar" id="dkmEditBar" hidden>
                <span>Geser area tunggu <b>P</b>, pintu, atau pabrik{{ $posMif ? ' MIF ' . $posMif : '' }}. Jalan (titik putih) & batas pabrik (sudut kuning): geser titik, ketuk garis untuk tambah titik, ketuk 2x titik untuk hapus. Tersimpan otomatis.</span>
                <span class="dkm__editbtns">
                    <button type="button" class="sg-btn sg-btn--sm sg-btn--primary" id="dkmRoute">Ikuti jalan otomatis</button>
                    <button type="button" class="sg-btn sg-btn--sm" id="dkmStraight">Garis lurus</button>
                    <button type="button" class="sg-btn sg-btn--sm" id="dkmAreaReset" title="Batas pabrik kembali ke kotak otomatis">Batas kotak otomatis</button>
                    @if ($geoEdit)
                        <button type="button" class="sg-btn sg-btn--sm" id="dkmImport">Impor GeoJSON</button>
                        <input type="file" id="dkmFile" accept=".geojson,.json,application/geo+json,application/json" hidden>
                    @endif
                </span>
            </div>
            <div class="dkm__detail" id="dkmDetail" hidden></div>
            <div class="dkm__toast" id="dkmToast" role="status" aria-live="polite" hidden></div>
        </div>
    </div>
</section>

<script src="{{ asset('public/leaflet-1.9.4/leaflet.min.js') }}"></script>
<script>
(function () {
    const D = @json($map);
    const root = document.getElementById('dkMap');
    if (!root || !window.L) return;
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const POS = root.dataset.pos ? +root.dataset.pos : null, EDIT_ALL = root.dataset.editAll === '1';
    const canEdit = m => EDIT_ALL || POS === null || POS === m;
    const link = id => root.dataset.link.replace('__CONT__', id);
    const STATE = { door: 'Di pintu', waiting: 'Menunggu pintu', done: 'Selesai muat', transit: 'Pindah MIF', gate: 'Di gerbang · belum gate in', unplaced: 'Posisi belum diketahui' };
    const ORDER = ['transit', 'door', 'done', 'waiting', 'gate', 'unplaced'];
    const TRUCK_SVG = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h11v9H3zM14 9h4l3 3v3h-7z"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/></svg>';

    // ---------- waktu ----------
    const now = new Date();
    const pd = n => String(n).padStart(2, '0');
    const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const tm = iso => { if (!iso) return '-'; const d = new Date(iso); const t = pd(d.getHours()) + ':' + pd(d.getMinutes());
        return d.toDateString() === now.toDateString() ? t : d.getDate() + ' ' + BLN[d.getMonth()] + ' ' + t; };
    const dur = iso => { if (!iso) return ''; const m = Math.max(0, Math.round((now - new Date(iso)) / 60000));
        return m < 60 ? m + ' mnt' : m < 1440 ? Math.floor(m / 60) + ' j ' + (m % 60) + ' mnt' : Math.floor(m / 1440) + ' hr ' + Math.floor(m % 1440 / 60) + ' j'; };
    const mins = iso => iso ? (now - new Date(iso)) / 60000 : 0;

    // ---------- koordinat ----------
    const geo = D.geo;
    const fac = m => geo.factory[m];
    const yard = m => geo.yard[m] || [fac(m)[0] - 0.0002, fac(m)[1] - 0.0002];
    const doorLL = (m, p) => (geo.door[m] || {})[p] || (() => { const f = fac(m), a = p * 0.9; return [f[0] + 0.00018 * Math.sin(a), f[1] + 0.00018 * Math.cos(a)]; })();
    const doorOf = (m, p) => D.doors.find(d => d.mif === m && d.pintu === p);
    // jalan antar MIF: area tunggu MIF a -> titik belok (geo.road, arah MIF pertama -> kedua) -> area tunggu MIF b
    const roadPath = (a, b) => {
        if (a === b) return [yard(a)];
        const mid = (geo.road || []).slice();
        return [yard(a), ...(a === D.mifs[0] ? mid : mid.reverse()), yard(b)];
    };
    // titik di tengah (frac) panjang garis
    const along = (pts, frac) => {
        if (pts.length < 2) return pts[0];
        const seg = []; let total = 0;
        for (let i = 1; i < pts.length; i++) { const d = map.distance(pts[i - 1], pts[i]); seg.push(d); total += d; }
        let goal = total * frac;
        for (let i = 0; i < seg.length; i++) {
            if (goal <= seg[i] || i === seg.length - 1) { const r = seg[i] ? Math.min(1, goal / seg[i]) : 0, a = pts[i], b = pts[i + 1];
                return [a[0] + (b[0] - a[0]) * r, a[1] + (b[1] - a[1]) * r]; }
            goal -= seg[i];
        }
        return pts[pts.length - 1];
    };
    // batas lahan pabrik: tersimpan, atau kotak otomatis di sekeliling pabrik + pintu + area tunggu (± 25 m)
    const areaAuto = m => {
        const pts = [fac(m), yard(m), ...D.doors.filter(d => d.mif === m).map(d => doorLL(m, d.pintu))];
        const la = pts.map(p => p[0]), ln = pts.map(p => p[1]), pad = 0.00025;
        const s = Math.min(...la) - pad, n = Math.max(...la) + pad, w = Math.min(...ln) - pad, e = Math.max(...ln) + pad;
        return [[n, w], [n, e], [s, e], [s, w]];
    };
    const areaOf = m => (geo.area && geo.area[m] && geo.area[m].length >= 3) ? geo.area[m] : areaAuto(m);
    // luas poligon (m²), proyeksi datar di sekitar titik tengah
    const areaM2 = pts => {
        const lat0 = pts.reduce((a, p) => a + p[0], 0) / pts.length * Math.PI / 180, R = 6378137;
        const xy = pts.map(p => [p[1] * Math.PI / 180 * R * Math.cos(lat0), p[0] * Math.PI / 180 * R]);
        let a = 0;
        for (let i = 0; i < xy.length; i++) { const j = (i + 1) % xy.length; a += xy[i][0] * xy[j][1] - xy[j][0] * xy[i][1]; }
        return Math.abs(a / 2);
    };
    const fmtArea = m2 => m2 >= 10000 ? (m2 / 10000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' ha' : Math.round(m2).toLocaleString('id-ID') + ' m²';
    const trucks = D.trucks;
    const byId = id => trucks.find(t => t.contpk === id);

    // ---------- tampilan tersimpan (halaman dimuat ulang tiap menit / realtime) ----------
    let saved = {};
    try { saved = JSON.parse(sessionStorage.getItem('dkm') || '{}'); } catch (e) {}
    let showAreas = saved.areas !== false;
    let base = saved.base || 'sat', filter = saved.f || 'all', sel = saved.sel || null, q = '', editing = false;
    const store = () => { try { sessionStorage.setItem('dkm', JSON.stringify({ base, areas: showAreas, f: filter, sel, c: map.getCenter(), z: map.getZoom() })); } catch (e) {} };

    // ---------- peta ----------
    const map = L.map('dkmMap', { zoomSnap: 0.25, zoomDelta: 0.5, attributionControl: false, maxZoom: 21 });
    const bases = {
        sat: L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', { maxZoom: 21, maxNativeZoom: 20 }),
        osm: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 21, maxNativeZoom: 19 }),
    };
    let baseLayer = null;
    function setBase(b) {
        base = bases[b] ? b : 'sat';
        if (baseLayer) map.removeLayer(baseLayer);
        baseLayer = bases[base].addTo(map);
        root.querySelectorAll('[data-base]').forEach(x => x.classList.toggle('is-on', x.dataset.base === base));
        store();
    }
    L.control.scale({ metric: true, imperial: false, position: 'bottomleft' }).addTo(map);
    const allLL = () => D.mifs.flatMap(m => [fac(m), yard(m), ...areaOf(m), ...D.doors.filter(d => d.mif === m).map(d => doorLL(m, d.pintu))]);
    const fitAll = () => map.fitBounds(allLL(), { padding: [60, 60], maxZoom: 19 });
    // peta dibuat saat tab Papan pintu aktif (tersembunyi, ukuran 0): posisikan saat tab Peta live dibuka
    let needView = $('dkmMap').offsetWidth === 0;
    const initView = () => { if (saved.c && saved.z) map.setView(saved.c, saved.z); else fitAll(); };
    initView();
    map.on('moveend zoomend', () => { if (!needView) store(); });

    const lySite = L.layerGroup().addTo(map), lyTruck = L.layerGroup().addTo(map), lyTrack = L.layerGroup().addTo(map);
    const label = (m, html, dir, off, cls) => m.bindTooltip(html, { permanent: true, direction: dir, offset: off, className: 'dkm-lbl ' + (cls || '') });
    const icon = (html, cls, anchor) => L.divIcon({ className: 'dkm-ic ' + (cls || ''), html, iconSize: null, iconAnchor: anchor || [0, 0] });

    // pabrik, area tunggu, jalan antar MIF, pintu
    function drawSite() {
        lySite.clearLayers();
        if (showAreas || editing) D.mifs.forEach(drawArea);
        if (D.mifs.length > 1) drawRoad();
        D.mifs.forEach(m => {
            const busy = D.doors.filter(d => d.mif === m && d.cont).length, all = D.doors.filter(d => d.mif === m).length;
            const ed = editing && canEdit(m);
            const f = L.marker(fac(m), { icon: icon('<b>' + m + '</b>', 'dkm-fac' + (ed ? ' is-edit' : ''), [16, 16]), draggable: ed, keyboard: false }).addTo(lySite);
            label(f, '<b>MIF ' + m + '</b><small>' + busy + '/' + all + ' pintu terisi</small>', 'top', [0, -18], 'is-fac');
            const y = L.marker(yard(m), { icon: icon('<span>P</span>', 'dkm-yard' + (ed ? ' is-edit' : ''), [13, 13]), draggable: ed, keyboard: false, zIndexOffset: ed ? 800 : 0 }).addTo(lySite);
            label(y, 'Area tunggu MIF ' + m + (ed ? ' · geser' : ''), 'left', [-16, 0], 'is-yard');
            if (ed) { geoDrag(f, 'factory', m); geoDrag(y, 'yard', m); }
            D.doors.filter(d => d.mif === m).forEach(d => {
                const t = d.cont ? byId(d.cont) : null;
                const cls = t ? (mins(t.at) >= 240 ? 'is-long' : 'is-door') : 'is-empty';
                const mk = L.marker(doorLL(m, d.pintu), { icon: icon('P' + d.pintu, 'dkm-door ' + cls + (t && t.contpk === sel ? ' is-sel' : '') + (ed ? ' is-edit' : ''), [13, 13]), draggable: ed, keyboard: false, riseOnHover: true }).addTo(lySite);
                label(mk, t ? '<b class="sg-mono">' + esc(t.ident) + '</b><small>' + esc(d.label) + ' · ' + dur(t.at) + '</small>' : esc(d.label) + ' · kosong', 'right', [16, 0], t ? 'is-busy' : 'is-free');
                if (ed) geoDrag(mk, 'door', m, d.pintu);
                else mk.on('click', () => t ? select(t.contpk, true) : toast(d.label + ' MIF ' + m + ' kosong'));
            });
        });
    }

    // truk yang tidak di pintu: ditumpuk di area tunggu / di tengah jalan antar MIF
    function truckPos(t) {
        if (t.state === 'transit') return along(roadPath(t.from, t.to), 0.5);
        if (t.state === 'door') return doorLL(t.mif, t.pintu);
        return t.mif ? yard(t.mif) : null;
    }
    function drawTrucks() {
        lyTruck.clearLayers();
        const stacks = {};
        // tanpa posisi (posisi belum diketahui / di gerbang tanpa MIF): hanya di daftar
        trucks.filter(t => t.state !== 'door' && t.state !== 'unplaced' && visible(t) && truckPos(t)).forEach(t => {
            const key = t.state === 'transit' ? 't' + t.from + t.to : 'y' + t.mif;
            const i = stacks[key] = (stacks[key] ?? -1) + 1;
            if (t.state === 'transit') {
                L.polyline(roadPath(t.from, t.to), { className: 'dkm-run', color: '#f59e0b', weight: 4, interactive: false }).addTo(lyTruck);
            }
            const mk = L.marker(truckPos(t), {
                icon: icon(TRUCK_SVG + '<b>' + esc(t.ident) + '</b>' + (t.multi ? '<em>2 lokasi</em>' : ''),
                    'dkm-truck is-' + t.state + (t.contpk === sel ? ' is-sel' : ''), [-14, 14 - i * 32]),
                keyboard: false, riseOnHover: true, zIndexOffset: t.contpk === sel ? 1000 : 0,
            }).addTo(lyTruck);
            mk.on('click', () => select(t.contpk, true));
        });
    }

    // ---------- rute (riwayat lokasi) ----------
    function visitText(v) {
        const where = 'MIF ' + v.mif + (v.door ? ' · ' + v.door : ' · area');
        switch (v.status) {
            case 'aktif': return [where, 'Masuk ' + tm(v.masuk) + ' · sedang muat'];
            case 'pindah': return [where, (v.pintu ? 'Masuk ' + tm(v.masuk) + ', ' : '') + 'pindah ke MIF ' + v.tujuan + ' ' + tm(v.keluar)];
            case 'diterima': return ['MIF ' + v.mif + ' · diterima', 'Tiba ' + tm(v.masuk) + (v.keluar ? ' · lanjut ' + tm(v.keluar) : '')];
            case 'selesai': return [where, 'Masuk ' + tm(v.masuk) + ' · selesai muat ' + tm(v.keluar)];
            case 'batal': return [where, 'Pintu dikosongkan ' + tm(v.keluar)];
            case 'keluar': return [where, 'Masuk ' + tm(v.masuk) + ' · keluar pabrik ' + tm(v.keluar)];
            default: return [where, tm(v.masuk)];
        }
    }
    function drawTrack(t, fit) {
        lyTrack.clearLayers();
        if (!t) return;
        // titik berhenti (pintu / area tunggu) berurutan; antar MIF lewat jalan (roadPath)
        const stops = [];
        const push = (ll, mif) => { const last = stops[stops.length - 1]; if (!last || last.ll[0] !== ll[0] || last.ll[1] !== ll[1]) stops.push({ ll, mif }); };
        const first = t.track[0];
        if (t.gate_in && (first || t.mif)) push(yard(first ? first.mif : t.mif), first ? first.mif : t.mif);
        t.track.forEach(v => { if (v.status !== 'batal') push(v.pintu ? doorLL(v.mif, v.pintu) : yard(v.mif), v.mif); });
        const last = t.track[t.track.length - 1];
        const cur = truckPos(t);
        if (t.state === 'transit') { push(yard(t.from), t.from); }
        else if (cur) push(cur, t.mif);
        const line = [];
        stops.forEach((p, i) => {
            const prev = stops[i - 1];
            if (prev && prev.mif && p.mif && prev.mif !== p.mif) line.push(...roadPath(prev.mif, p.mif));
            line.push(p.ll);
        });
        // sedang pindah: lanjut lewat jalan sampai posisi truk, sisanya putus-putus ke tujuan
        let rest = null;
        if (t.state === 'transit') {
            const road = roadPath(t.from, t.to), mid = along(road, 0.5);
            let i = 1, acc = 0, half = 0;
            for (let k = 1; k < road.length; k++) half += map.distance(road[k - 1], road[k]);
            half /= 2;
            const done = [road[0]];
            for (; i < road.length; i++) { const d = map.distance(road[i - 1], road[i]); if (acc + d >= half) break; acc += d; done.push(road[i]); }
            line.push(...done, mid);
            rest = [mid, ...road.slice(i)];
        } else if (last && last.status === 'pindah' && last.tujuan) {
            rest = roadPath(last.mif, last.tujuan);
        }
        if (line.length > 1) {
            L.polyline(line, { color: '#111827', weight: 8, opacity: .35, interactive: false }).addTo(lyTrack);
            L.polyline(line, { color: '#3b82f6', weight: 4, className: 'dkm-trackline', dashArray: '10 8', interactive: false }).addTo(lyTrack);
        }
        if (rest) L.polyline(rest, { color: '#3b82f6', weight: 3, opacity: .7, dashArray: '2 8', interactive: false }).addTo(lyTrack);
        stops.forEach((p, i) => L.marker(p.ll, { icon: icon(String(i + 1), 'dkm-stop', [11, 11]), interactive: false, zIndexOffset: 500 }).addTo(lyTrack));
        if (fit) {
            const b = L.latLngBounds(line.concat(rest || []).concat(cur ? [cur] : []));
            if (b.isValid()) map.fitBounds(b, { padding: [90, 90], maxZoom: 19 });
        }
    }

    // ---------- detail truk terpilih ----------
    function where(t) {
        switch (t.state) {
            case 'door': return (doorOf(t.mif, t.pintu)?.label || 'Pintu ' + t.pintu) + ' MIF ' + t.mif + ' · sejak ' + tm(t.at) + ' (' + dur(t.at) + ')';
            case 'waiting': return 'Area tunggu MIF ' + t.mif + ' · menunggu pintu sejak ' + tm(t.at);
            case 'done': return 'MIF ' + t.mif + ' · selesai muat ' + tm(t.at) + ', menunggu keluar pabrik';
            case 'transit': return 'Di jalan MIF ' + t.from + ' → MIF ' + t.to + ' · berangkat ' + tm(t.at) + ' (' + dur(t.at) + ')';
            case 'gate': return 'Tiba di gerbang ' + tm(t.at) + ' (' + dur(t.at) + ')' + (t.mif ? ' · MIF ' + t.mif : '') + ' · form gate in belum disimpan';
            default: return 'Gate in dicatat akun selain security pos. Buka container lalu aktifkan di pintu.';
        }
    }
    function renderDetail(t) {
        const box = $('dkmDetail');
        if (!t) { box.hidden = true; return; }
        const plan = t.plan.length > 1 ? 'MIF ' + t.plan.join(' → MIF ') : (t.plan[0] ? 'MIF ' + t.plan[0] : null);
        const steps = [];
        if (t.state === 'gate') steps.push(['Tiba di gerbang', tm(t.at) + ' · belum gate in']);
        if (t.gate_in) steps.push(['Gate in', tm(t.gate_in)]);
        t.track.forEach(v => steps.push(visitText(v)));
        box.innerHTML = '<div class="dkm-d__head"><span class="dkm-d__ic is-' + t.state + '">' + TRUCK_SVG + '</span>'
            + '<div><b class="sg-mono">' + esc(t.ident) + '</b>' + (t.lcl ? ' <span class="dkm-tag">LCL</span>' : '') + (t.multi ? ' <span class="dkm-tag is-multi">Muat 2 lokasi</span>' : '')
            + '<small>' + esc(t.idship) + ' · ' + esc(t.buyer || '-') + '</small></div>'
            + '<button type="button" class="sg-btn sg-btn--ghost sg-btn--icon sg-btn--sm" data-x aria-label="Tutup detail">✕</button></div>'
            + '<p class="dkm-d__now"><span class="dkm-pill is-' + t.state + '">' + STATE[t.state] + '</span>' + esc(where(t)) + '</p>'
            + (plan ? '<p class="dkm-d__plan">Rencana EXIM: <b>' + plan + '</b>' + (t.visited.length ? ' · sudah di MIF ' + t.visited.join(', ') : '') + '</p>' : '')
            + (steps.length ? '<ol class="dkm-d__steps">' + steps.map((s, i) => '<li><i>' + (i + 1) + '</i><div><b>' + esc(s[0]) + '</b><span>' + esc(s[1]) + '</span></div></li>').join('') + '</ol>'
                : '<p class="dkm-d__plan">Belum ada riwayat lokasi.</p>')
            + '<a class="sg-btn sg-btn--primary sg-btn--sm dkm-d__open" href="' + link(t.contpk) + '">Buka container</a>';
        box.hidden = false;
        box.querySelector('[data-x]').onclick = () => select(null);
    }

    // ---------- daftar & filter ----------
    const FILTERS = [['all', 'Semua'], ['door', 'Di pintu'], ['waiting', 'Menunggu pintu'], ['gate', 'Belum gate in'], ['done', 'Selesai muat'], ['transit', 'Pindah MIF'], ['multi', 'Muat 2 lokasi']];
    const matchF = (t, f) => f === 'all' || (f === 'multi' ? t.multi : t.state === f);
    const visible = t => matchF(t, filter) && (!q || (t.ident + ' ' + t.idship + ' ' + (t.buyer || '')).toLowerCase().includes(q));
    function renderFilters() {
        $('dkmFilters').innerHTML = FILTERS.map(([k, l]) => {
            const n = trucks.filter(t => matchF(t, k)).length;
            if (k !== 'all' && !n && filter !== k) return '';
            return '<button type="button" class="dkm-f is-' + k + (filter === k ? ' is-on' : '') + '" data-f="' + k + '" aria-pressed="' + (filter === k) + '"><i></i>' + l + ' <b>' + n + '</b></button>';
        }).join('');
    }
    function short(t) {
        switch (t.state) {
            case 'door': return 'MIF ' + t.mif + ' · P' + t.pintu;
            case 'waiting': return 'MIF ' + t.mif + ' · tunggu';
            case 'done': return 'MIF ' + t.mif + ' · selesai';
            case 'transit': return 'MIF ' + t.from + ' → ' + t.to;
            case 'gate': return (t.mif ? 'MIF ' + t.mif + ' · ' : '') + 'gerbang';
            default: return '?';
        }
    }
    function renderList() {
        const rows = trucks.filter(visible).sort((a, b) => ORDER.indexOf(a.state) - ORDER.indexOf(b.state) || String(a.at).localeCompare(String(b.at)));
        $('dkmList').innerHTML = rows.length ? rows.map(t => '<li><button type="button" class="dkm-row' + (t.contpk === sel ? ' is-sel' : '') + '" data-id="' + t.contpk + '">'
            + '<i class="dkm-dot is-' + (t.state === 'door' && mins(t.at) >= 240 ? 'long' : t.state) + '"></i>'
            + '<span class="dkm-row__main"><b class="sg-mono">' + esc(t.ident) + '</b><small>' + esc(t.idship) + ' · ' + esc(t.buyer || '-') + '</small></span>'
            + '<span class="dkm-row__side"><span>' + short(t) + '</span><small>' + (t.state === 'unplaced' ? 'cek data' : dur(t.at)) + '</small>'
            + (t.multi ? '<em>2 lokasi</em>' : '') + '</span></button></li>').join('')
            : '<li class="dkm-empty">Tidak ada truk' + (q || filter !== 'all' ? ' yang cocok' : ' di area pabrik') + '.</li>';
    }
    function renderAll() { renderFilters(); renderList(); drawSite(); drawTrucks(); }

    function select(id, fit) {
        sel = id && byId(id) ? id : null;
        const t = sel ? byId(sel) : null;
        renderList(); drawSite(); drawTrucks(); drawTrack(t, fit); renderDetail(t);
        store();
        if (t && fit) $('dkmList').querySelector('.dkm-row.is-sel')?.scrollIntoView({ block: 'nearest' });
    }

    // ---------- atur posisi ----------
    let toastT = null;
    function toast(msg) { const el = $('dkmToast'); el.textContent = msg; el.hidden = false; clearTimeout(toastT); toastT = setTimeout(() => { el.hidden = true; }, 2600); }
    function geoDrag(mk, type, mif, pintu) {
        mk.on('dragend', async () => {
            const ll = mk.getLatLng();
            const fd = new FormData();
            fd.append('type', type); fd.append('mif', mif); fd.append('lat', ll.lat); fd.append('lng', ll.lng);
            if (pintu) fd.append('pintu', pintu);
            try {
                await postGeo(fd);
                if (type === 'door') { (geo.door[mif] = geo.door[mif] || {})[pintu] = [ll.lat, ll.lng]; } else geo[type][mif] = [ll.lat, ll.lng];
                toast('Posisi ' + (type === 'door' ? 'Pintu ' + pintu : type === 'yard' ? 'area tunggu' : 'pabrik') + ' MIF ' + mif + ' disimpan.');
            } catch (e) { toast(e.message); }
            redraw();
        });
    }
    async function postGeo(fd) {
        const res = await fetch(root.dataset.geoUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd });
        const j = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Gagal menyimpan posisi.'));
        return j;
    }
    let roadT = null;
    function saveRoad(msg) {
        clearTimeout(roadT);
        roadT = setTimeout(async () => {
            const fd = new FormData();
            fd.append('type', 'road'); fd.append('points', JSON.stringify(geo.road || []));
            try { await postGeo(fd); if (msg !== ' ') toast(msg || 'Jalur jalan disimpan.'); } catch (e) { if (msg !== ' ') toast(e.message); }
        }, 250);
    }
    const redraw = () => { drawSite(); drawTrucks(); drawTrack(sel ? byId(sel) : null, false); };
    // batas lahan pabrik (gaya peta bidang tanah): garis kuning, isi transparan, label nama + luas
    const areaT = {};
    function saveArea(m, msg) {
        clearTimeout(areaT[m]);
        areaT[m] = setTimeout(async () => {
            const fd = new FormData();
            fd.append('type', 'area'); fd.append('mif', m); fd.append('points', JSON.stringify((geo.area && geo.area[m]) || []));
            try { await postGeo(fd); toast(msg || 'Batas MIF ' + m + ' disimpan.'); } catch (e) { toast(e.message); }
        }, 250);
    }
    function drawArea(m) {
        const pts = areaOf(m), ed = editing && canEdit(m), auto = !(geo.area && geo.area[m] && geo.area[m].length >= 3);
        const pg = L.polygon(pts, { color: '#facc15', weight: ed ? 3 : 2.5, opacity: .95, fillColor: '#facc15', fillOpacity: ed ? .08 : .14,
            dashArray: auto && !ed ? '8 6' : null, interactive: ed, className: ed ? 'dkm-roadedit' : '' }).addTo(lySite);
        pg.bindTooltip('<b>MIF ' + m + '</b><small>' + (auto ? 'Batas perkiraan · ' : 'Luas ± ') + fmtArea(areaM2(pts)) + '</small>',
            { permanent: true, direction: 'center', className: 'dkm-lbl is-area', interactive: false });
        if (!ed) return;
        const own = () => { if (auto || !geo.area || !geo.area[m]) { geo.area = geo.area || {}; geo.area[m] = pts.map(p => p.slice()); } return geo.area[m]; };
        pg.on('click', e => {
            const p = map.latLngToLayerPoint(e.latlng), ring = own();
            let best = 0, bd = Infinity;
            for (let i = 0; i < ring.length; i++) {
                const d = L.LineUtil.pointToSegmentDistance(p, map.latLngToLayerPoint(ring[i]), map.latLngToLayerPoint(ring[(i + 1) % ring.length]));
                if (d < bd) { bd = d; best = i + 1; }
            }
            ring.splice(best, 0, [e.latlng.lat, e.latlng.lng]);
            redraw(); saveArea(m);
        });
        pts.forEach((ll, i) => {
            const v = L.marker(ll, { icon: icon('', 'dkm-vtx is-area', [7, 7]), draggable: true, keyboard: false, zIndexOffset: 850 }).addTo(lySite);
            v.on('drag', () => { const ring = own(), x = v.getLatLng(); ring[i] = [x.lat, x.lng]; pg.setLatLngs(ring); });
            v.on('dragend', () => { redraw(); saveArea(m); });
            v.on('dblclick contextmenu', ev => {
                L.DomEvent.stop(ev);
                const ring = own();
                if (ring.length <= 3) return toast('Batas minimal 3 sudut.');
                ring.splice(i, 1); redraw(); saveArea(m, 'Sudut batas dihapus.');
            });
        });
    }
    $('dkmAreaReset')?.addEventListener('click', () => {
        const mine = D.mifs.filter(canEdit);
        mine.forEach(m => { if (geo.area) delete geo.area[m]; saveArea(m, 'Batas kembali kotak otomatis.'); });
        redraw();
    });
    $('dkmAreas').addEventListener('click', e => {
        showAreas = !showAreas;
        e.currentTarget.setAttribute('aria-pressed', showAreas);
        e.currentTarget.classList.toggle('is-on', showAreas);
        store(); drawSite();
    });
    $('dkmAreas').classList.toggle('is-on', showAreas);
    $('dkmAreas').setAttribute('aria-pressed', showAreas);
    // garis jalan antar MIF; mode Atur posisi: titik belok bisa digeser / ditambah / dihapus
    function drawRoad() {
        const path = roadPath(D.mifs[0], D.mifs[1]);
        L.polyline(path, { color: '#111827', weight: 7, opacity: .35, interactive: false }).addTo(lySite);
        const ln = L.polyline(path, { color: '#ffffff', weight: editing ? 6 : 3, opacity: .85, dashArray: editing ? null : '6 8', interactive: editing, className: editing ? 'dkm-roadedit' : '' }).addTo(lySite);
        if (!editing) return;
        ln.on('click', e => {
            // sisipkan titik di segmen terdekat
            const p = map.latLngToLayerPoint(e.latlng);
            let best = 0, bd = Infinity;
            for (let i = 1; i < path.length; i++) {
                const d = L.LineUtil.pointToSegmentDistance(p, map.latLngToLayerPoint(path[i - 1]), map.latLngToLayerPoint(path[i]));
                if (d < bd) { bd = d; best = i; }
            }
            geo.road = geo.road || [];
            geo.road.splice(best - 1, 0, [e.latlng.lat, e.latlng.lng]);
            redraw(); saveRoad();
        });
        (geo.road || []).forEach((ll, i) => {
            const v = L.marker(ll, { icon: icon('', 'dkm-vtx', [7, 7]), draggable: true, keyboard: false, zIndexOffset: 900 }).addTo(lySite);
            v.on('drag', () => { const x = v.getLatLng(); geo.road[i] = [x.lat, x.lng]; ln.setLatLngs(roadPath(D.mifs[0], D.mifs[1])); });
            v.on('dragend', () => { redraw(); saveRoad(); });
            v.on('dblclick contextmenu', ev => { L.DomEvent.stop(ev); geo.road.splice(i, 1); redraw(); saveRoad('Titik jalan dihapus.'); });
        });
    }
    // rute mengikuti jalan dari layanan rute OpenStreetMap (OSRM), dari perangkat; disederhanakan jadi titik belok.
    // Belum ada jalur tersimpan: dicari otomatis sekali saat halaman dibuka lalu disimpan (berikutnya langsung pakai jalan).
    async function autoRoad(quiet) {
        const a = yard(D.mifs[0]), b = yard(D.mifs[1]);
        const res = await fetch('https://router.project-osrm.org/route/v1/driving/' + a[1] + ',' + a[0] + ';' + b[1] + ',' + b[0] + '?overview=full&geometries=geojson');
        const j = await res.json();
        const c = j.routes && j.routes[0] && j.routes[0].geometry.coordinates;
        if (!c || c.length < 2) throw new Error('Jalan tidak ditemukan. Gambar manual: ketuk garis untuk menambah titik.');
        const pts = c.map(x => L.point(x[0] * 1e6, x[1] * 1e6));
        geo.road = L.LineUtil.simplify(pts, 3).map(pt => [pt.y / 1e6, pt.x / 1e6]).slice(1, -1).slice(0, 400);
        if (!geo.road.length) geo.road = [[(a[0] + b[0]) / 2, (a[1] + b[1]) / 2]];   // jalan lurus: tetap tandai sudah dicari
        redraw();
        saveRoad(quiet ? ' ' : 'Jalur mengikuti jalan disimpan (' + geo.road.length + ' titik). Rapikan bila perlu.');
    }
    $('dkmRoute')?.addEventListener('click', async e => {
        const btn = e.currentTarget;
        btn.disabled = true; btn.textContent = 'Mencari jalan…';
        try { await autoRoad(false); }
        catch (x) { toast(x.message && !/fetch/i.test(x.message) ? x.message : 'Layanan rute tidak bisa dihubungi. Gambar manual: ketuk garis untuk menambah titik.'); }
        btn.disabled = false; btn.textContent = 'Ikuti jalan otomatis';
    });
    // garis lurus sengaja: satu titik di tengah (tetap lurus) supaya tidak dicari otomatis lagi saat dibuka
    $('dkmStraight')?.addEventListener('click', () => {
        const a = yard(D.mifs[0]), b = yard(D.mifs[1]);
        geo.road = [[(a[0] + b[0]) / 2, (a[1] + b[1]) / 2]]; redraw(); saveRoad('Jalur kembali garis lurus.');
    });
    // impor GeoJSON pabrik (id f1/f2 atau nama "... 1/2") & pintu stuffing ("Pintu N")
    $('dkmImport')?.addEventListener('click', () => $('dkmFile').click());
    $('dkmFile')?.addEventListener('change', e => {
        const file = e.target.files[0];
        e.target.value = '';
        if (!file) return;
        const r = new FileReader();
        r.onload = async () => {
            try {
                const g = JSON.parse(r.result), out = { factory: {}, door: {} };
                const mifOf = (id, name) => { const m = String(id || '').match(/(\d+)\s*$/) || String(name || '').match(/(\d+)\s*$/); return m ? +m[1] : null; };
                let nf = 0, nd = 0, na = 0;
                (g.features || []).forEach(ft => {
                    const p = ft.properties || {}, c = ft.geometry && ft.geometry.coordinates;
                    if (!c) return;
                    if (ft.geometry.type === 'Polygon' || ft.geometry.type === 'MultiPolygon') {
                        // batas lahan pabrik: properti pabrik_id / id / nama berakhiran nomor MIF
                        const ring = ft.geometry.type === 'Polygon' ? c[0] : c[0][0], m = mifOf(p.pabrik_id || p.id, p.pabrik || p.nama);
                        if (m && ring && ring.length >= 4) { out.area = out.area || {}; out.area[m] = ring.slice(0, -1).map(x => [x[1], x[0]]); na++; }
                        return;
                    }
                    if (ft.geometry.type !== 'Point') return;
                    if (p.jenis === 'pabrik') { const m = mifOf(p.id, p.nama); if (m) { out.factory[m] = [c[1], c[0]]; nf++; } }
                    else { const m = mifOf(p.pabrik_id, p.pabrik), n = String(p.pintu || '').match(/(\d+)/);
                        if (m && n) { (out.door[m] = out.door[m] || {})[+n[1]] = [c[1], c[0]]; nd++; } }
                });
                if (!nf && !nd && !na) throw new Error('Tidak ada titik pabrik / pintu / batas di file.');
                const fd = new FormData();
                fd.append('type', 'import'); fd.append('points', JSON.stringify(out));
                const j = await postGeo(fd);
                Object.assign(geo, j.geo);
                redraw(); fitAll();
                toast('Diimpor: ' + nf + ' pabrik, ' + nd + ' pintu' + (na ? ', ' + na + ' batas' : '') + '.');
            } catch (x) { toast(x.message || 'File GeoJSON tidak terbaca.'); }
        };
        r.readAsText(file);
    });
    $('dkmEdit')?.addEventListener('click', e => {
        editing = !editing;
        e.currentTarget.setAttribute('aria-pressed', editing);
        e.currentTarget.classList.toggle('is-on', editing);
        $('dkmEditBar').hidden = !editing;
        root.classList.toggle('is-editing', editing);
        drawSite();
    });

    // ---------- event ----------
    root.addEventListener('click', e => {
        const f = e.target.closest('[data-f]');
        if (f) { filter = f.dataset.f; store(); renderAll(); return; }
        const b = e.target.closest('[data-base]');
        if (b) { setBase(b.dataset.base); return; }
        const r = e.target.closest('.dkm-row');
        if (r) select(+r.dataset.id === sel ? null : +r.dataset.id, true);
    });
    $('dkmQ').addEventListener('input', e => { q = e.target.value.trim().toLowerCase(); renderList(); drawTrucks(); });
    $('dkmFit').addEventListener('click', fitAll);
    // tab Peta live baru terlihat: ukuran peta dihitung ulang
    document.addEventListener('dk:tab', e => {
        if (e.detail !== 'map') return;
        setTimeout(() => { map.invalidateSize(); if (needView && $('dkmMap').offsetWidth) { needView = false; initView(); } }, 30);
    });

    setBase(base);
    renderAll();
    if (sel) select(sel, false);
    if (D.mifs.length > 1 && !(geo.road || []).length) autoRoad(true).catch(() => {});
})();
</script>
