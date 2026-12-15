{{-- Menu Activity Log (khusus IT, guserpk 34): daftar, filter, detail perubahan, unduh CSV. Data: ActivityLogController --}}
@extends('layout.main')

@section('css_custom')
<style>
    .al-wrap { padding: 12px 20px 40px; }
    .al-head { display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
    .al-head h1 { font-size: 20px; font-weight: 700; margin: 0; }
    .al-head .al-sub { color: #6c757d; font-size: 13px; }
    .al-filter { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 8px 12px; align-items: end;
        background: #fff; border: 1px solid #e3e6ea; border-radius: 8px; padding: 12px; }
    .al-filter label { font-size: 12px; font-weight: 600; color: #495057; margin-bottom: 2px; }
    .al-filter .al-q { grid-column: span 2; }
    .al-filter .al-btns { display: flex; gap: 6px; grid-column: span 2; }
    .al-chips { display: flex; gap: 6px; flex-wrap: wrap; margin: 12px 0 8px; }
    .al-chip { border: 1px solid #ced4da; background: #fff; border-radius: 999px; padding: 2px 10px; font-size: 12px; cursor: pointer; }
    .al-chip.is-on { background: #212529; border-color: #212529; color: #fff; }
    .al-chip b { font-weight: 700; margin-left: 4px; }
    .al-table { background: #fff; font-size: 13px; }
    .al-table th { white-space: nowrap; background: #f1f3f5; position: sticky; top: 0; z-index: 1; }
    .al-table td { vertical-align: top; }
    .al-table tbody tr { cursor: pointer; }
    .al-table tbody tr:hover { background: #f8f9fa; }
    .al-time { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .al-badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; background: #e9ecef; color: #343a40; }
    .al-badge--security-gate { background: #e7f1ff; color: #0b5ed7; }
    .al-badge--shipplan { background: #e6f4ea; color: #146c43; }
    .al-badge--container { background: #fff3cd; color: #8a6100; }
    .al-badge--po { background: #f3e8ff; color: #6f42c1; }
    .al-badge--auth { background: #f8d7da; color: #b02a37; }
    .al-act-fail { color: #b02a37; font-weight: 600; }
    .al-muted { color: #6c757d; }
    .al-empty { text-align: center; color: #6c757d; padding: 32px 0 !important; cursor: default; }
    .al-pager { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-top: 8px; font-size: 13px; }
    .al-detail dl { display: grid; grid-template-columns: 120px 1fr; gap: 4px 12px; font-size: 13px; margin-bottom: 12px; }
    .al-detail dt { color: #6c757d; font-weight: 600; }
    .al-detail dd { margin: 0; word-break: break-word; }
    .al-detail h6 { font-weight: 700; margin: 16px 0 6px; }
    .al-diff { font-size: 12px; }
    .al-diff td { word-break: break-word; }
    .al-diff .al-old { background: #fff5f5; color: #842029; }
    .al-diff .al-new { background: #f0fff4; color: #0f5132; }
    .al-pre { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 8px; font-size: 12px; max-height: 280px; overflow: auto; white-space: pre-wrap; word-break: break-word; margin: 0; }
    @media (max-width: 767.98px) {
        .al-filter .al-q, .al-filter .al-btns { grid-column: 1 / -1; }
        .al-table .al-hide-sm { display: none; }
    }
</style>
@endsection

@section('content')
<div class="al-wrap">
    <div class="al-head">
        <h1>Activity Log</h1>
        <span class="al-sub">Riwayat proses Export (shipment plan, PO, container), Security Gate, serta login dan logout. Hanya bisa dibaca.</span>
    </div>

    @unless ($ready)
        <div class="alert alert-warning">Tabel <code>activity_logs</code> belum ada di database ini, jadi belum ada log yang bisa ditampilkan.</div>
    @else
        <form class="al-filter" id="alFilter" autocomplete="off">
            <div>
                <label for="alFrom">Dari</label>
                <input type="date" class="form-control form-control-sm" id="alFrom" name="from" value="{{ now()->subDays(6)->toDateString() }}">
            </div>
            <div>
                <label for="alTo">Sampai</label>
                <input type="date" class="form-control form-control-sm" id="alTo" name="to" value="{{ now()->toDateString() }}">
            </div>
            <div>
                <label for="alModule">Modul</label>
                <select class="form-select form-select-sm" id="alModule" name="module">
                    <option value="">Semua modul</option>
                    @foreach ($modules as $m)
                        <option value="{{ $m }}">{{ $labels['modules'][$m] ?? $m }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="alAction">Aksi</label>
                <select class="form-select form-select-sm" id="alAction" name="action">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $a)
                        <option value="{{ $a }}">{{ $labels['actions'][$a] ?? str_replace('_', ' ', $a) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="alUser">User</label>
                <select class="form-select form-select-sm" id="alUser" name="user">
                    <option value="">Semua user</option>
                    @foreach ($users as $u)
                        <option value="{{ $u }}">{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div class="al-q">
                <label for="alQ">Cari</label>
                <input type="search" class="form-control form-control-sm" id="alQ" name="q" placeholder="SP0123, no. container, pelat, ID, IP, kata di deskripsi">
            </div>
            <div class="al-btns">
                <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-search"></i> Tampilkan</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="alReset">Reset</button>
                <a class="btn btn-sm btn-outline-success ms-auto" id="alExport" href="{{ route('activity-log.export') }}"><i class="bi bi-download"></i> Unduh CSV</a>
            </div>
        </form>

        <div class="al-chips" id="alChips" aria-label="Jumlah log per modul"></div>

        <div class="table-responsive" style="max-height: calc(100vh - 330px); min-height: 240px;">
            <table class="table table-sm table-bordered al-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 150px">Waktu</th>
                        <th style="width: 120px">Modul</th>
                        <th style="width: 120px">Aksi</th>
                        <th>Deskripsi</th>
                        <th class="al-hide-sm" style="width: 110px">Subjek</th>
                        <th style="width: 130px">User</th>
                        <th class="al-hide-sm" style="width: 120px">IP</th>
                    </tr>
                </thead>
                <tbody id="alRows">
                    <tr><td colspan="7" class="al-empty">Memuat…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="al-pager">
            <span id="alInfo" class="al-muted"></span>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" id="alPrev">‹ Sebelumnya</button>
                <button type="button" class="btn btn-outline-secondary" id="alNext">Berikutnya ›</button>
            </div>
        </div>
    @endunless
</div>

{{-- detail satu log --}}
<div class="modal fade" id="alModal" tabindex="-1" aria-labelledby="alModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="alModalTitle">Detail log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body al-detail" id="alDetail"></div>
        </div>
    </div>
</div>
@endsection

@section('js_custom')
@if ($ready)
<script>
(function () {
    const urls = { data: @json(route('activity-log.data')), export: @json(route('activity-log.export')), show: @json(url('activity-log')) };
    const moduleLabels = @json($labels['modules']);
    const form = document.getElementById('alFilter');
    const rowsEl = document.getElementById('alRows');
    const chipsEl = document.getElementById('alChips');
    const info = document.getElementById('alInfo');
    const prev = document.getElementById('alPrev'), next = document.getElementById('alNext');
    const exportBtn = document.getElementById('alExport');
    const modal = new bootstrap.Modal(document.getElementById('alModal'));
    const detail = document.getElementById('alDetail');
    let page = 1, pages = 1, req = 0;

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const params = extra => {
        const p = new URLSearchParams();
        new FormData(form).forEach((v, k) => { if (String(v).trim() !== '') p.set(k, String(v).trim()); });
        Object.entries(extra || {}).forEach(([k, v]) => p.set(k, v));
        return p;
    };
    const badge = (mod, label) => `<span class="al-badge al-badge--${esc(mod)}">${esc(label)}</span>`;

    async function load(toPage) {
        page = toPage || 1;
        const my = ++req;
        rowsEl.innerHTML = '<tr><td colspan="7" class="al-empty">Memuat…</td></tr>';
        exportBtn.href = urls.export + '?' + params().toString();
        try {
            const res = await fetch(urls.data + '?' + params({ page }).toString(), { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(res.status === 403 ? 'Tidak punya akses.' : 'Gagal memuat (' + res.status + ').');
            const d = await res.json();
            if (my !== req) return;
            pages = d.pages;
            renderChips(d.summary);
            rowsEl.innerHTML = d.rows.length ? d.rows.map(r => `
                <tr data-id="${r.id}">
                    <td class="al-time">${esc(r.at)}</td>
                    <td>${badge(r.module, r.module_label)}</td>
                    <td class="${r.action === 'login_failed' ? 'al-act-fail' : ''}">${esc(r.action_label)}</td>
                    <td>${esc(r.description)}</td>
                    <td class="al-hide-sm">${r.subject ? esc(r.subject) : '<span class="al-muted">-</span>'}</td>
                    <td>${esc(r.user)}</td>
                    <td class="al-hide-sm al-muted">${esc(r.ip || '-')}</td>
                </tr>`).join('')
                : '<tr><td colspan="7" class="al-empty">Tidak ada log untuk filter ini.</td></tr>';
            const start = d.total ? (d.page - 1) * 50 + 1 : 0;
            info.textContent = d.total ? `${start}–${start + d.rows.length - 1} dari ${d.total.toLocaleString('id-ID')} log · halaman ${d.page}/${d.pages}` : '0 log';
            prev.disabled = page <= 1;
            next.disabled = page >= pages;
        } catch (e) {
            if (my !== req) return;
            rowsEl.innerHTML = `<tr><td colspan="7" class="al-empty">${esc(e.message)}</td></tr>`;
            info.textContent = '';
        }
    }

    // chip jumlah per modul (filter lain tetap berlaku); klik = pilih modul
    function renderChips(summary) {
        const current = form.elements.module.value;
        const entries = Object.entries(summary || {});
        const total = entries.reduce((s, [, n]) => s + Number(n), 0);
        chipsEl.innerHTML = [`<button type="button" class="al-chip ${current ? '' : 'is-on'}" data-module="">Semua<b>${total}</b></button>`]
            .concat(entries.map(([m, n]) => `<button type="button" class="al-chip ${current === m ? 'is-on' : ''}" data-module="${esc(m)}">${esc(moduleLabels[m] || m)}<b>${n}</b></button>`))
            .join('');
    }
    chipsEl.addEventListener('click', e => {
        const chip = e.target.closest('[data-module]');
        if (!chip) return;
        const sel = form.elements.module;
        if (chip.dataset.module && !Array.from(sel.options).some(o => o.value === chip.dataset.module)) {
            sel.add(new Option(moduleLabels[chip.dataset.module] || chip.dataset.module, chip.dataset.module));
        }
        sel.value = chip.dataset.module;
        load(1);
    });

    form.addEventListener('submit', e => { e.preventDefault(); load(1); });
    ['alModule', 'alAction', 'alUser', 'alFrom', 'alTo'].forEach(id => document.getElementById(id).addEventListener('change', () => load(1)));
    document.getElementById('alReset').addEventListener('click', () => {
        form.reset();
        load(1);
    });
    prev.addEventListener('click', () => page > 1 && load(page - 1));
    next.addEventListener('click', () => page < pages && load(page + 1));

    // ---------- detail ----------
    const val = v => v === null || v === undefined || v === '' ? '<span class="al-muted">(kosong)</span>'
        : esc(typeof v === 'object' ? JSON.stringify(v) : v);
    const pre = v => `<pre class="al-pre">${esc(JSON.stringify(v, null, 2))}</pre>`;
    rowsEl.addEventListener('click', async e => {
        const tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        detail.innerHTML = '<p class="al-muted">Memuat…</p>';
        modal.show();
        try {
            const res = await fetch(urls.show + '/' + tr.dataset.id, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('Gagal memuat detail (' + res.status + ').');
            const d = await res.json();
            const statusText = { baru: 'Baris baru', dihapus: 'Baris dihapus', ubah: 'Diubah' };
            let html = `<dl>
                <dt>Waktu</dt><dd>${esc(d.at)}</dd>
                <dt>Modul / aksi</dt><dd>${badge(d.module, d.module_label)} ${esc(d.action_label)} <span class="al-muted">(${esc(d.action)})</span></dd>
                <dt>Deskripsi</dt><dd>${esc(d.description)}</dd>
                <dt>Subjek</dt><dd>${d.subject ? esc(d.subject) : '-'}</dd>
                <dt>User</dt><dd>${esc(d.user)}${d.user_id ? ' <span class="al-muted">(userpk ' + esc(d.user_id) + ')</span>' : ''}</dd>
                <dt>IP</dt><dd>${esc(d.ip || '-')}</dd>
                ${d.message ? `<dt>Pesan sistem</dt><dd>${esc(d.message)}</dd>` : ''}
            </dl>`;
            if (d.changes.length) {
                html += '<h6>Perubahan data</h6>';
                d.changes.forEach(c => {
                    const name = c.table === 'export' ? 'SP' + String(c.pk).padStart(4, '0') + ' (export)' : 'Container #' + c.pk + ' (cont)';
                    html += `<p class="mb-1"><strong>${esc(name)}</strong> · <span class="al-muted">${esc(statusText[c.status] || c.status)} · ${c.cols.length} kolom</span></p>
                        <table class="table table-sm table-bordered al-diff"><thead><tr><th style="width:28%">Kolom</th><th>Lama</th><th>Baru</th></tr></thead><tbody>
                        ${c.cols.map(x => `<tr><td><code>${esc(x.col)}</code></td><td class="al-old">${val(x.old)}</td><td class="al-new">${val(x.new)}</td></tr>`).join('')}
                        </tbody></table>`;
                });
            } else {
                html += '<p class="al-muted">Tidak ada perubahan kolom di tabel export / cont yang tercatat.</p>';
            }
            if (d.input) html += '<h6>Input yang dikirim</h6>' + pre(d.input);
            if (d.other_old) html += '<h6>Nilai lama</h6>' + pre(d.other_old);
            if (d.other_new) html += '<h6>Nilai baru</h6>' + pre(d.other_new);
            detail.innerHTML = html;
        } catch (err) {
            detail.innerHTML = `<p class="text-danger">${esc(err.message)}</p>`;
        }
    });

    load(1);
})();
</script>
@endif
@endsection
