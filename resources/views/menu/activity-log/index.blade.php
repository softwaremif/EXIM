{{-- Menu Activity Log (khusus IT, guserpk 34). Tampilan mengikuti Activity Log Packing List (komponen x-table-default):
     EasyUI datagrid, bar filter + chip "Selected filters", urutan, rentang tanggal, detail perubahan, hapus log.
     Data: ActivityLogController --}}
@extends('layout.main')

@section('css_custom')
    <style>
        .page-wrap { padding: 16px; }
        .al-tabs { display: inline-flex; gap: 2px; border-bottom: 1px solid #e4e4e7; margin-bottom: 12px; }
        .al-tabs a { padding: 6px 12px 8px; font-size: 13px; color: #71717a; text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -1px; }
        .al-tabs a:hover { color: #18181b; }
        .al-tabs a.active { color: #18181b; font-weight: 600; border-bottom-color: #18181b; }

        /* ===== kerangka tabel (sama dengan x-table-default Packing List) ===== */
        .easyui-dg-wrap .order-title { font-weight: 700; font-size: 18px; margin-bottom: 12px; }
        .easyui-dg-wrap .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; align-items: center; }
        .easyui-dg-wrap .active-filters-bar { display: none; align-items: center; gap: 10px; margin-bottom: 14px; padding: 10px 16px;
            border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; }
        .easyui-dg-wrap .active-filters-label { font-size: 13px; color: #374151; white-space: nowrap; flex-shrink: 0; }
        .easyui-dg-wrap .active-filters-chips { display: flex; flex-wrap: wrap; gap: 8px; flex: 1; }
        .easyui-dg-wrap .active-filter-chip { display: inline-flex; align-items: center; gap: 8px; padding: 6px 8px 6px 14px; border-radius: 20px;
            background: #f1f5f9; color: #0f172a; font-size: 13px; font-weight: 600; }
        .easyui-dg-wrap .active-filter-chip .chip-close { display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px;
            border: none; background: transparent; color: #64748b; font-size: 14px; line-height: 1; cursor: pointer; padding: 0; }
        .easyui-dg-wrap .active-filter-chip .chip-close:hover { color: #0f172a; }
        .easyui-dg-wrap .chip-clear-all { font-size: 13px; font-weight: 600; color: #2563eb; background: none; border: none; white-space: nowrap; flex-shrink: 0; cursor: pointer; }
        .easyui-dg-wrap .chip-clear-all:hover { color: #1d4ed8; text-decoration: underline; }
        .easyui-dg-wrap .easyui-dg-table { border-radius: 14px; overflow: hidden; border: 1px solid #e5e7eb; background: #fff; }
        .easyui-dg-wrap .datagrid-wrap, .easyui-dg-wrap .datagrid-view { background: #fff; }
        .easyui-dg-wrap .datagrid-header, .easyui-dg-wrap .datagrid-header-inner { background: #ffffff !important; }
        .easyui-dg-wrap .datagrid-header .datagrid-cell { font-weight: 600; font-size: 12px; text-align: center !important; color: #374151; }
        .easyui-dg-wrap .datagrid-header-row td { border-bottom: 1px solid #e5e7eb !important; }
        .easyui-dg-wrap .datagrid-row { border-bottom: 1px solid #f3f4f6; transition: background .2s ease; }
        .easyui-dg-wrap .datagrid-row:hover { background: #f9fafb !important; }
        .easyui-dg-wrap .datagrid-row-selected { background: #dbeafe !important; }
        .easyui-dg-wrap .datagrid-cell { font-size: 12px; padding-top: 6px; padding-bottom: 6px; }
        .easyui-dg-wrap .datagrid-body td { vertical-align: top; }
        .easyui-dg-wrap .action-btn { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 8px;
            background: #e0f2fe; color: #0369a1; font-size: 14px; transition: .2s; text-decoration: none; }
        .easyui-dg-wrap .action-btn:hover { background: #bae6fd; color: #0c4a6e; transform: scale(1.05); }
        .easyui-dg-wrap .sort-card-wrap { position: relative; margin-left: auto; }
        .easyui-dg-wrap .sort-btn, .dg-daterange-btn, .dg-tool-btn { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 8px;
            border: 1px solid #e5e7eb; background: #fff; color: #374151; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none;
            transition: .2s; user-select: none; white-space: nowrap; }
        .easyui-dg-wrap .sort-btn:hover, .dg-daterange-btn:hover, .dg-tool-btn:hover { background: #f9fafb; border-color: #cbd5e1; color: #0f172a; }
        .dg-tool-btn--danger { color: #b91c1c; border-color: #fecaca; }
        .dg-tool-btn--danger:hover { background: #fef2f2; border-color: #fca5a5; color: #991b1b; }
        .easyui-dg-wrap .sort-btn .bi-chevron-down { font-size: 9px; transition: transform .15s ease; }
        .easyui-dg-wrap .sort-card-wrap.open .sort-btn .bi-chevron-down { transform: rotate(180deg); }
        .easyui-dg-wrap .sort-card-panel { display: none; position: absolute; top: calc(100% + 8px); right: 0; min-width: 200px; background: #fff;
            border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 10px 28px rgba(15, 23, 42, .14); padding: 8px; z-index: 60; }
        .easyui-dg-wrap .sort-card-panel.show { display: block; }
        .easyui-dg-wrap .sort-card-option { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; cursor: pointer; font-size: 13px; color: #374151; }
        .easyui-dg-wrap .sort-card-option:hover { background: #f8fafc; }
        .easyui-dg-wrap .sort-card-option.active { background: #eff6ff; color: #1d4ed8; font-weight: 600; }
        .easyui-dg-wrap .sort-card-option .opt-check { margin-left: auto; color: #1d4ed8; font-size: 12px; opacity: 0; }
        .easyui-dg-wrap .sort-card-option.active .opt-check { opacity: 1; }
        .easyui-dg-wrap .easyui-empty-state { display: flex; align-items: center; justify-content: center; padding: 60px 0; }

        /* ===== isi sel ===== */
        .action-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px;
            background: #f1f5f9; color: #475569; white-space: nowrap; }
        .action-badge.act-green { background: #dcfce7; color: #166534; }
        .action-badge.act-blue { background: #dbeafe; color: #1e40af; }
        .action-badge.act-red { background: #fee2e2; color: #991b1b; }
        .action-badge.act-purple { background: #ede9fe; color: #6d28d9; }
        .action-badge.act-amber { background: #fef3c7; color: #b45309; }
        .module-badge { font-size: 10.5px; font-weight: 600; padding: 3px 8px; border-radius: 6px; background: #f1f5f9; color: #475569; white-space: nowrap; }
        .module-badge.mod-security-gate { background: #e0f2fe; color: #0369a1; }
        .module-badge.mod-shipplan { background: #dcfce7; color: #166534; }
        .module-badge.mod-container { background: #fef3c7; color: #b45309; }
        .module-badge.mod-po { background: #ede9fe; color: #6d28d9; }
        .module-badge.mod-import { background: #fce7f3; color: #9d174d; }
        .module-badge.mod-auth { background: #fee2e2; color: #991b1b; }
        .cell-stack { text-align: left; line-height: 1.35; white-space: normal; }
        .cell-stack .cs-kind { font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #94a3b8; }
        .cell-stack .cs-main { font-weight: 600; font-size: 13px; color: #0f172a; }
        .cell-stack .cs-sub { font-size: 11px; color: #64748b; }
        .cell-stack .cs-faint { font-size: 11px; color: #94a3b8; }
        .cell-desc { text-align: left; white-space: normal; line-height: 1.4; color: #0f172a; }

        /* ===== modal detail ===== */
        #activityDetailModal .modal-dialog.modal-xl { max-width: min(1200px, 90vw); }
        #activityDetailModal .modal-body { min-height: 160px; }
        .diff-meta-row { display: flex; flex-wrap: wrap; gap: 18px; font-size: 12.5px; color: #64748b; margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9; }
        .diff-meta-row strong { color: #0f172a; }
        .diff-section-title { font-size: 13px; font-weight: 700; color: #374151; margin: 18px 0 8px; display: flex; align-items: center; gap: 6px; }
        .diff-section-title .diff-tag { font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px; background: #f1f5f9; color: #475569; }
        .diff-section-title .diff-note { font-weight: 400; color: #94a3b8; }
        .diff-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .diff-table th, .diff-table td { border-bottom: 1px solid #f3f4f6; padding: 10px 12px; text-align: left; vertical-align: middle; word-break: break-word; }
        .diff-table th { background: #f9fafb; font-weight: 600; color: #374151; border-bottom: 1px solid #e5e7eb; position: sticky; top: 0; }
        .diff-table td.diff-old { color: #dc2626; text-decoration: line-through; }
        .diff-table td.diff-new { color: #16a34a; font-weight: 700; }
        .diff-table td.diff-nil { color: #94a3b8; font-style: italic; text-decoration: none; font-weight: 400; }
        .diff-pre { font-size: 11.5px; background: #f8fafc; padding: 10px; border-radius: 8px; margin: 0; overflow-x: auto; white-space: pre-wrap; word-break: break-word; max-height: 320px; }

        /* toast */
        .al-toast { position: fixed; right: 20px; bottom: 20px; z-index: 2000; min-width: 260px; }
    </style>
@endsection

@section('content')
    <div class="page-wrap">
        <nav class="al-tabs">
            <a href="{{ route('activity-log.dashboard') }}">Dashboard aktivitas</a>
            <a href="{{ route('activity-log.index') }}" class="active">Log lengkap</a>
        </nav>
        @unless ($ready)
            <div class="alert alert-warning">Tabel <code>activity_logs</code> belum ada di database ini, jadi belum ada log yang bisa ditampilkan.</div>
        @else
            <div class="easyui-dg-wrap">
                <div class="order-title">Activity Log</div>

                <div class="filter-bar" id="dgActivityLog_filterbar">
                    <div class="input-group" style="width:300px;">
                        <span class="input-group-text search"><img src="{{ asset('public/css/images/Shape.png') }}" width="18" height="18" alt=""></span>
                        <input type="text" class="form-control search" data-dg-filter="search" data-dg-filter-type="search" data-dg-chip-label="Pencarian"
                            placeholder="Cari deskripsi / SP / container / user...">
                    </div>

                    <div class="p-0">
                        <input data-dg-filter="year" data-dg-filter-type="select" data-dg-generator="years" data-dg-years-back="3"
                            data-dg-chip-label="Tahun" style="width:100px">
                    </div>

                    <input data-dg-filter="module" data-dg-filter-type="select" data-dg-chip-label="Modul"
                        data-dg-options='@json(array_merge([['value' => '', 'text' => 'Semua Modul']], $modules))' data-dg-default="" style="width:170px">

                    <input data-dg-filter="action" data-dg-filter-type="select" data-dg-chip-label="Aksi" data-dg-panel-height="300"
                        data-dg-options='@json(array_merge([['value' => '', 'text' => 'Semua Aksi']], $actions))' data-dg-default="" style="width:170px">

                    <div id="dgActivityLog_reportrange" class="dg-daterange-btn">
                        <i class="bi bi-calendar3"></i>
                        <span id="dgActivityLog_reportrange_label">Semua Tanggal</span>
                        <i class="bi bi-caret-down-fill ms-1" style="font-size:9px;"></i>
                    </div>
                    <input type="hidden" id="dgActivityLog_date_from" data-dg-filter="date_from" data-dg-chip-label="Dari Tanggal">
                    <input type="hidden" id="dgActivityLog_date_to" data-dg-filter="date_to" data-dg-chip-label="Sampai Tanggal">

                    <button type="button" class="dg-tool-btn dg-tool-btn--danger" onclick="openCleanupLogModal()"><i class="bi bi-trash3"></i> Hapus Log</button>

                    <div class="p-0 sort-card-wrap">
                        <button type="button" class="sort-btn" data-dg-filter="sort" data-dg-filter-type="sort-dropdown" data-value="desc">
                            <i class="bi bi-arrow-down"></i><span>Terbaru</span><i class="bi bi-chevron-down"></i>
                        </button>
                        <div class="sort-card-panel">
                            <div class="sort-card-option" data-sort-value="asc" data-sort-icon="bi-arrow-up"><span>Terlama</span><i class="bi bi-check-lg opt-check"></i></div>
                            <div class="sort-card-option active" data-sort-value="desc" data-sort-icon="bi-arrow-down"><span>Terbaru</span><i class="bi bi-check-lg opt-check"></i></div>
                        </div>
                    </div>
                </div>

                <div class="active-filters-bar" id="dgActivityLog_chips_wrap">
                    <span class="active-filters-label">Selected filters :</span>
                    <div class="active-filters-chips" id="dgActivityLog_chips"></div>
                    <button type="button" class="chip-clear-all">Clear All</button>
                </div>

                <div class="easyui-dg-table">
                    <table id="dgActivityLog" style="width:100%;height:600px"></table>
                </div>
            </div>
        @endunless
    </div>

    {{-- detail perubahan --}}
    <div class="modal fade" id="activityDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Perubahan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="diff-meta-row" id="activityDetailMeta"></div>
                    <div id="activityDetailDesc" class="mb-3" style="font-size:13px; color:#0f172a; font-weight:500;"></div>
                    <div id="activityDetailBody"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- hapus log: pilih batas tanggal --}}
    <div class="modal fade" id="cleanupLogModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" style="font-size:15px;"><i class="bi bi-trash3 text-danger me-1"></i> Hapus Log</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3" style="font-size:12.5px;">
                        Aksi ini menghapus log berdasarkan <strong>batas tanggal</strong> yang dipilih di bawah,
                        <strong>tidak terkait</strong> dengan filter yang sedang aktif di tabel.
                        Log yang sudah dihapus <strong>tidak bisa dikembalikan</strong>.
                    </p>
                    <label class="form-label fw-semibold" style="font-size:12px;">Hapus log yang lebih lama dari</label>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm cleanup-preset-btn" data-days="30">30 Hari</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cleanup-preset-btn" data-days="90">90 Hari</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cleanup-preset-btn" data-days="180">6 Bulan</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cleanup-preset-btn" data-days="365">1 Tahun</button>
                    </div>
                    <label class="form-label fw-semibold" for="cleanupCustomDate" style="font-size:12px;">Atau tentukan tanggal batas sendiri</label>
                    <input type="date" class="form-control form-control-sm" id="cleanupCustomDate" max="{{ now()->toDateString() }}">
                    <div class="alert alert-warning mt-3 mb-0 py-2 px-3" style="font-size:12px;" id="cleanupSummaryBox" hidden>
                        Akan menghapus SEMUA log sebelum <strong id="cleanupSummaryDate"></strong>.
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="btnConfirmCleanupLog" onclick="confirmCleanupLog()" disabled>
                        <i class="bi bi-trash3 me-1"></i> Hapus Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="cleanupConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" style="font-size:15px;"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Konfirmasi Hapus Log</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1 fw-semibold" style="font-size:13.5px;">Yakin hapus SEMUA log sebelum <strong id="cleanupConfirmDate" class="text-danger"></strong>?</p>
                    <small class="text-muted">Aksi ini tidak bisa dibatalkan.</small>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="btnFinalConfirmCleanup" onclick="executeCleanupLog()"><i class="bi bi-trash3 me-1"></i> Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <div class="toast align-items-center border-0 al-toast" id="alToast" role="status" aria-live="polite" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="alToastText"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
        </div>
    </div>
@endsection

@section('js_custom')
@if ($ready)
    <script>
        const AL_URL = { list: @json(route('activity-log.data')), cleanup: @json(route('activity-log.cleanup')) };
        const AL_EMPTY_IMG = @json(asset('public/css/images/no-data.png'));
        const AL_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        // warna badge aksi per kelompok
        const ACT_COLOR = {
            green: ['create', 'save', 'login', 'gate_in', 'add', 'load', 'receive', 'door_finish', 'complete', 'publish', 'arrive', 'stuffing_time', 'confirm', 'material_add'],
            blue: ['update', 'edit', 'draft', 'stuffing', 'seal', 'merge', 'trip_save', 'sync_buyer', 'carton_check', 'door_activate', 'door_rename', 'door_add',
                'set_invoice', 'set_peb', 'lock', 'status', 'material_qty', 'clear_notice', 'sync_status'],
            red: ['delete', 'cancel', 'cancel_truck', 'login_failed', 'media_delete', 'unload', 'unload_all', 'door_cancel', 'move_cancel',
                'trip_release', 'uncomplete', 'door_remove', 'delete_draft', 'material_delete'],
            purple: ['move', 'replace', 'gate_out', 'door_out', 'cancel_move'],
            amber: ['upload', 'upload_chunk', 'ocr_sim', 'net_test', 'net_test_result', 'download'],
        };
        const actColor = a => Object.keys(ACT_COLOR).find(k => ACT_COLOR[k].includes(a)) || '';

        function esc(v) {
            return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        // ---------- formatter kolom ----------
        function formatDetailAction(value, row, index) {
            if (!row.has_detail) return '<span class="text-muted">-</span>';
            return `<a href="javascript:void(0)" class="action-btn" title="Lihat detail perubahan" onclick="openActivityDetailModal(${index})"><i class="bi bi-list-check"></i></a>`;
        }
        function formatDateTime(value, row) {
            return `<div class="cell-stack"><div class="cs-main">${esc(row.date)}</div><div class="cs-sub">${esc(row.time)}</div></div>`;
        }
        function formatModule(value, row) {
            return `<span class="module-badge mod-${esc(value)}">${esc(row.module_label)}</span>`;
        }
        function formatActionBadge(value, row) {
            return `<span class="action-badge act-${actColor(value)}" title="${esc(value)}">${esc(row.action_label)}</span>`;
        }
        function formatDescription(value) {
            return `<div class="cell-desc">${esc(value || '-')}</div>`;
        }
        function formatSubject(value, row) {
            const s = row.subject;
            if (!s) return '<span class="text-muted">-</span>';
            return `<div class="cell-stack"><div class="cs-kind">${esc(s.kind)}</div><div class="cs-main">${esc(s.title)}</div>${s.sub ? `<div class="cs-sub">${esc(s.sub)}</div>` : ''}</div>`;
        }
        function formatUser(value, row) {
            if (!row.user_id && !value) return '<div class="cell-stack"><div class="cs-main">Sistem / API</div><div class="cs-faint">' + esc(row.ip || '-') + '</div></div>';
            return `<div class="cell-stack">
                <div class="cs-main">${esc(row.login || value || '-')}</div>
                <div class="cs-sub">${esc(row.gusernm || '-')} &middot; ID: ${esc(row.user_id ?? '-')}</div>
                <div class="cs-faint">${esc(row.ip || '-')}</div>
            </div>`;
        }

        // ---------- detail perubahan ----------
        function openActivityDetailModal(index) {
            const row = $('#dgActivityLog').datagrid('getRows')[index];
            if (!row) return;
            $('#activityDetailMeta').html(`
                <span>Modul: <strong>${esc(row.module_label)}</strong></span>
                <span>Aksi: <strong>${esc(row.action_label)}</strong></span>
                <span>User: <strong>${esc(row.login || row.user_name || '-')}</strong></span>
                <span>Waktu: <strong>${esc(row.date)} ${esc(row.time)}</strong></span>
                ${row.subject ? `<span>${esc(row.subject.kind)}: <strong>${esc(row.subject.title)}</strong>${row.subject.sub ? ' &middot; ' + esc(row.subject.sub) : ''}</span>` : ''}
                <span>IP: <strong>${esc(row.ip || '-')}</strong></span>
            `);
            $('#activityDetailDesc').text(row.description || '');
            $('#activityDetailBody').html(buildDiffHtml(row));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('activityDetailModal')).show();
        }

        function fieldValue(v) {
            if (v === null || v === undefined || v === '') return null;
            if (typeof v === 'object') return `<pre class="diff-pre">${esc(JSON.stringify(v, null, 2))}</pre>`;
            return esc(v);
        }

        function buildDiffHtml(row) {
            let html = '';
            const statusText = { baru: 'Baris baru', dihapus: 'Baris dihapus', ubah: 'Diubah' };
            (row.changes || []).forEach(function (c) {
                const name = { export: 'SP' + String(c.pk).padStart(4, '0'), cont: 'Container #' + c.pk, import: 'Shipment import #' + c.pk,
                    importdt: 'Material shipment #' + c.pk, po: 'PO #' + c.pk }[c.table] || (c.table + ' #' + c.pk);
                html += `<div class="diff-section-title"><i class="bi bi-pencil-square"></i>${esc(name)}<span class="diff-tag">${esc(c.table)}</span>
                    <span class="diff-note">${esc(statusText[c.status] || c.status)} &middot; ${c.cols.length} kolom</span></div>`;
                html += '<table class="diff-table"><thead><tr><th style="width:28%">Field</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>';
                c.cols.forEach(function (x) {
                    const o = fieldValue(x.old), n = fieldValue(x.new);
                    html += `<tr><td>${esc(x.col)}</td>
                        <td class="${o === null ? 'diff-nil' : 'diff-old'}">${o === null ? 'kosong' : o}</td>
                        <td class="${n === null ? 'diff-nil' : 'diff-new'}">${n === null ? 'kosong' : n}</td></tr>`;
                });
                html += '</tbody></table>';
            });
            if (row.message) {
                html += `<div class="diff-section-title"><i class="bi bi-chat-left-text"></i>Pesan sistem</div><div style="font-size:13px;">${esc(row.message)}</div>`;
            }
            if (row.input) {
                html += '<div class="diff-section-title"><i class="bi bi-box-arrow-in-right"></i>Input yang dikirim</div>'
                    + `<pre class="diff-pre">${esc(JSON.stringify(row.input, null, 2))}</pre>`;
            }
            if (row.other_old || row.other_new) {
                const o = row.other_old || {}, n = row.other_new || {};
                const keys = Array.from(new Set([...Object.keys(o), ...Object.keys(n)]));
                html += '<div class="diff-section-title"><i class="bi bi-list-ul"></i>Nilai</div>'
                    + '<table class="diff-table"><thead><tr><th style="width:28%">Field</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>';
                keys.forEach(function (k) {
                    const ov = fieldValue(o[k]), nv = fieldValue(n[k]);
                    html += `<tr><td>${esc(k)}</td><td class="${ov === null ? 'diff-nil' : 'diff-old'}">${ov ?? '-'}</td><td class="${nv === null ? 'diff-nil' : 'diff-new'}">${nv ?? '-'}</td></tr>`;
                });
                html += '</tbody></table>';
            }
            return html || '<div class="text-muted text-center py-4" style="font-size:12.5px;">Tidak ada detail perubahan yang tercatat.</div>';
        }

        // ---------- toast ----------
        function alToast(message, ok) {
            const el = document.getElementById('alToast');
            el.classList.toggle('text-bg-success', !!ok);
            el.classList.toggle('text-bg-danger', !ok);
            document.getElementById('alToastText').textContent = message;
            bootstrap.Toast.getOrCreateInstance(el, { delay: 3500 }).show();
        }

        // ---------- tabel + filter (pola x-table-default Packing List) ----------
        $(function () {
            const $grid = $('#dgActivityLog');
            const $bar = $('#dgActivityLog_filterbar');
            const $chipsWrap = $('#dgActivityLog_chips_wrap');
            const $chips = $('#dgActivityLog_chips');
            let timer = null, suppress = false, ready = false;

            $grid.datagrid({
                url: AL_URL.list, method: 'get', pagination: true, pageSize: 50, pageList: [25, 50, 100, 200],
                singleSelect: true, fitColumns: false, border: false, nowrap: false, rownumbers: false,
                columns: [[
                    { field: 'detail', title: 'Detail', width: 60, align: 'center', formatter: formatDetailAction },
                    { field: 'created_at', title: 'Waktu', width: 120, formatter: formatDateTime },
                    { field: 'module', title: 'Modul', width: 130, align: 'center', formatter: formatModule },
                    { field: 'action', title: 'Aksi', width: 140, align: 'center', formatter: formatActionBadge },
                    { field: 'description', title: 'Deskripsi', width: 430, formatter: formatDescription },
                    { field: 'subject', title: 'Subjek', width: 220, formatter: formatSubject },
                    { field: 'user_name', title: 'User', width: 190, formatter: formatUser },
                ]],
                onBeforeLoad: function () { if (!ready) return false; },
                onLoadSuccess: function (data) {
                    const panel = $grid.datagrid('getPanel');
                    panel.find('.easyui-empty-state').remove();
                    if (!(data && data.rows && data.rows.length)) {
                        panel.find('.datagrid-view2 .datagrid-body').append(
                            `<div class="easyui-empty-state"><div style="text-align:center"><img src="${AL_EMPTY_IMG}" width="160" alt="">
                             <div style="margin-top:8px;font-weight:600;">Tidak ada data</div><div style="font-size:12px;color:#9ca3af;">Coba ubah filter</div></div></div>`);
                    }
                },
                onLoadError: function () { alToast('Gagal memuat activity log.', false); },
                onDblClickRow: function (index, row) { if (row.has_detail) openActivityDetailModal(index); },
            });

            // tahun (default tahun ini) & select modul / aksi
            $bar.find('[data-dg-filter-type="select"]').each(function () {
                const $el = $(this);
                let data, def = '';
                if ($el.data('dg-generator') === 'years') {
                    const now = new Date().getFullYear();
                    data = [{ value: '', text: 'Semua Tahun' }];
                    for (let y = now; y >= now - Number($el.data('dg-years-back') || 3); y--) data.push({ value: String(y), text: String(y) });
                    def = String(now);
                } else {
                    data = JSON.parse($el.attr('data-dg-options') || '[]');
                    def = $el.attr('data-dg-default') || '';
                }
                $el.combobox({
                    data, valueField: 'value', textField: 'text', editable: false, value: def,
                    panelHeight: $el.data('dg-panel-height') || 'auto',
                    onChange: function () { if (!suppress) loadData(); },
                });
                $el.data('dg-initial-value', def);
            });

            $bar.find('[data-dg-filter-type="search"]').on('input', function () {
                clearTimeout(timer);
                timer = setTimeout(loadData, 400);
            }).on('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); loadData(); }
            });

            // urutan: panel kartu Terbaru / Terlama
            const $sortWrap = $bar.find('.sort-card-wrap'), $sortBtn = $sortWrap.find('.sort-btn'), $sortPanel = $sortWrap.find('.sort-card-panel');
            $sortBtn.on('click', function (e) { e.stopPropagation(); $sortWrap.toggleClass('open'); $sortPanel.toggleClass('show'); });
            $sortPanel.on('click', '.sort-card-option', function () {
                const $opt = $(this);
                $sortBtn.attr('data-value', $opt.data('sort-value'));
                $sortBtn.find('i').first().attr('class', 'bi ' + $opt.data('sort-icon'));
                $sortBtn.find('span').first().text($opt.find('span').text());
                $sortPanel.find('.sort-card-option').removeClass('active');
                $opt.addClass('active');
                $sortWrap.removeClass('open'); $sortPanel.removeClass('show');
                loadData();
            });
            $(document).on('click', function (e) {
                if (!$(e.target).closest('.sort-card-wrap').length) { $sortWrap.removeClass('open'); $sortPanel.removeClass('show'); }
            });

            // rentang tanggal (daterangepicker)
            $('#dgActivityLog_reportrange').daterangepicker({
                autoUpdateInput: false,
                locale: { format: 'YYYY-MM-DD', applyLabel: 'Terapkan', cancelLabel: 'Hapus', customRangeLabel: 'Custom',
                    daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                    monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] },
                ranges: {
                    'Hari Ini': [moment(), moment()],
                    'Kemarin': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    '7 Hari Terakhir': [moment().subtract(6, 'days'), moment()],
                    '30 Hari Terakhir': [moment().subtract(29, 'days'), moment()],
                    'Bulan Ini': [moment().startOf('month'), moment().endOf('month')],
                    'Bulan Lalu': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                },
            });
            const fmt = d => d.date() + ' ' + AL_BULAN[d.month()] + ' ' + d.year();
            $('#dgActivityLog_reportrange').on('apply.daterangepicker', function (ev, picker) {
                $('#dgActivityLog_reportrange_label').text(fmt(picker.startDate) + ' - ' + fmt(picker.endDate));
                $('#dgActivityLog_date_from').val(picker.startDate.format('YYYY-MM-DD'));
                $('#dgActivityLog_date_to').val(picker.endDate.format('YYYY-MM-DD'));
                loadData();
            }).on('cancel.daterangepicker', function () {
                resetDateRange();
                loadData();
            });
            function resetDateRange() {
                $('#dgActivityLog_reportrange_label').text('Semua Tanggal');
                $('#dgActivityLog_date_from, #dgActivityLog_date_to').val('');
            }

            // muat data + chip filter aktif
            function query() {
                const q = {}, chips = [];
                $bar.find('[data-dg-filter]').each(function () {
                    const $el = $(this), key = $el.data('dg-filter'), type = $el.data('dg-filter-type') || 'text';
                    let val, text;
                    if (type === 'select') { val = $el.combobox('getValue'); text = $el.combobox('getText'); }
                    else if (type === 'sort-dropdown') { val = $el.attr('data-value'); }
                    else { val = $el.val(); text = val; }
                    val = val == null ? '' : String(val);
                    q[key] = val;
                    const initial = $el.data('dg-initial-value');
                    if (type !== 'sort-dropdown' && val !== '' && !(initial !== undefined && val === String(initial))) {
                        chips.push({ key, label: $el.data('dg-chip-label') || key, text: key.startsWith('date_') ? fmt(moment(val)) : text });
                    }
                });
                return { q, chips };
            }
            function loadData() {
                const { q, chips } = query();
                renderChips(chips);
                $grid.datagrid('load', q);
            }
            function renderChips(items) {
                if (!items.length) { $chipsWrap.hide(); $chips.empty(); return; }
                $chips.html(items.map(i => `<span class="active-filter-chip" data-chip-key="${esc(i.key)}"><span>${esc(i.label)}: ${esc(i.text)}</span>
                    <button type="button" class="chip-close" aria-label="Hapus filter ${esc(i.label)}">&times;</button></span>`).join(''));
                $chipsWrap.css('display', 'flex');
            }
            function resetFilter(key) {
                const $el = $bar.find(`[data-dg-filter="${key}"]`);
                const type = $el.data('dg-filter-type');
                const to = $el.data('dg-initial-value') ?? '';
                if (type === 'select') $el.combobox('setValue', to);
                else if (key === 'date_from' || key === 'date_to') resetDateRange();
                else $el.val(to);
            }
            $chips.on('click', '.chip-close', function () {
                suppress = true;
                resetFilter($(this).closest('.active-filter-chip').data('chip-key'));
                suppress = false;
                loadData();
            });
            $chipsWrap.on('click', '.chip-clear-all', function () {
                suppress = true;
                $bar.find('[data-dg-filter]').each(function () {
                    if ($(this).data('dg-filter-type') !== 'sort-dropdown') resetFilter($(this).data('dg-filter'));
                });
                suppress = false;
                loadData();
            });
            window.alReload = () => $grid.datagrid('reload');

            ready = true;
            loadData();
        });

        // ---------- hapus log ----------
        let cleanupTargetDate = null;
        function openCleanupLogModal() {
            cleanupTargetDate = null;
            $('.cleanup-preset-btn').removeClass('btn-dark text-white').addClass('btn-outline-secondary');
            $('#cleanupCustomDate').val('');
            $('#cleanupSummaryBox').attr('hidden', true);
            $('#btnConfirmCleanupLog').prop('disabled', true);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('cleanupLogModal')).show();
        }
        $(document).on('click', '.cleanup-preset-btn', function () {
            $('.cleanup-preset-btn').removeClass('btn-dark text-white').addClass('btn-outline-secondary');
            $(this).removeClass('btn-outline-secondary').addClass('btn-dark text-white');
            $('#cleanupCustomDate').val('');
            setCleanupTargetDate(moment().subtract(parseInt($(this).data('days'), 10), 'days').format('YYYY-MM-DD'));
        });
        $(document).on('change', '#cleanupCustomDate', function () {
            $('.cleanup-preset-btn').removeClass('btn-dark text-white').addClass('btn-outline-secondary');
            setCleanupTargetDate($(this).val());
        });
        function setCleanupTargetDate(dateStr) {
            cleanupTargetDate = dateStr || null;
            const label = dateStr ? moment(dateStr).date() + ' ' + AL_BULAN[moment(dateStr).month()] + ' ' + moment(dateStr).year() : '';
            $('#cleanupSummaryDate').text(label);
            $('#cleanupSummaryBox').attr('hidden', !dateStr);
            $('#btnConfirmCleanupLog').prop('disabled', !dateStr);
        }
        function confirmCleanupLog() {
            if (!cleanupTargetDate) return;
            $('#cleanupConfirmDate').text($('#cleanupSummaryDate').text());
            bootstrap.Modal.getOrCreateInstance(document.getElementById('cleanupConfirmModal')).show();
        }
        function executeCleanupLog() {
            if (!cleanupTargetDate) return;
            $('#btnFinalConfirmCleanup').prop('disabled', true);
            $.ajax({
                url: AL_URL.cleanup, method: 'DELETE', data: { before_date: cleanupTargetDate },
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' },
                success: function (res) {
                    alToast(res.message || 'Log dihapus.', true);
                    bootstrap.Modal.getInstance(document.getElementById('cleanupConfirmModal')).hide();
                    bootstrap.Modal.getInstance(document.getElementById('cleanupLogModal')).hide();
                    window.alReload && window.alReload();
                },
                error: function (xhr) {
                    const r = xhr.responseJSON || {};
                    alToast(r.message || (r.errors && Object.values(r.errors)[0][0]) || 'Gagal menghapus log.', false);
                },
                complete: function () { $('#btnFinalConfirmCleanup').prop('disabled', false); },
            });
        }
    </script>
@endif
@endsection
