{{--
    Cancel shipment plan yang truk / container-nya sudah datang & diperiksa Security (ShipplanController::removeList, 409 truck_arrived).
    EXIM memilih per truk: pindahkan data kedatangan & pemeriksaan ke truk / container SP lain (truk sama / ECA sama), atau tidak.
    Dibuka dari doRemoveList() di index (openTruckArrivedModal).
--}}
<style>
    #modalTruckArrived .ta-head { display: flex; gap: 12px; align-items: flex-start; }
    #modalTruckArrived .ta-head i { font-size: 26px; color: #DC6803; line-height: 1; }
    #modalTruckArrived .ta-head h5 { margin: 0 0 2px; font-size: 16px; font-weight: 600; color: #101828; }
    #modalTruckArrived .ta-head p { margin: 0; font-size: 13px; color: #475467; }
    #modalTruckArrived .ta-truck { border: 1px solid #EAECF0; border-radius: 10px; padding: 12px 14px; margin-top: 12px; }
    #modalTruckArrived .ta-truck__top { display: flex; flex-wrap: wrap; gap: 6px 10px; align-items: center; }
    #modalTruckArrived .ta-ident { font: 600 15px/20px ui-monospace, SFMono-Regular, Menlo, monospace; color: #101828; }
    #modalTruckArrived .ta-chip { display: inline-flex; align-items: center; gap: 4px; padding: 1px 8px; border-radius: 999px; font-size: 12px; background: #F2F4F7; color: #344054; }
    #modalTruckArrived .ta-chip--ok { background: #ECFDF3; color: #067647; }
    #modalTruckArrived .ta-chip--bad { background: #FEF3F2; color: #B42318; }
    #modalTruckArrived .ta-chip--door { background: #EFF8FF; color: #175CD3; }
    #modalTruckArrived .ta-facts { margin: 6px 0 10px; font-size: 13px; color: #475467; }
    #modalTruckArrived .ta-label { font-size: 12px; font-weight: 600; color: #344054; margin-bottom: 4px; }
    #modalTruckArrived .ta-hint { font-size: 12px; margin-top: 4px; }
    #modalTruckArrived .ta-hint.is-warn { color: #B54708; }
    #modalTruckArrived .ta-hint.is-info { color: #475467; }
    #modalTruckArrived .ta-empty { font-size: 13px; color: #B54708; background: #FFFAEB; border-radius: 8px; padding: 8px 10px; }
    #modalTruckArrived .ta-shared { font-size: 13px; color: #175CD3; background: #EFF8FF; border-radius: 8px; padding: 8px 10px; }
    #modalTruckArrived .ta-note { font-size: 12px; color: #667085; margin-top: 12px; }
</style>

<div class="modal fade" id="modalTruckArrived" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 640px;">
        <div class="modal-content">
            <div class="modal-header">
                <div class="ta-head">
                    <i class="bi bi-truck"></i>
                    <div>
                        <h5 id="taTitle">Truk sudah datang</h5>
                        <p id="taSub"></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-1">
                <div id="taTrucks"></div>
                <p class="ta-note">
                    Data yang dipindah: jam tiba, gate in, petugas, driver &amp; SIM, checklist, hasil pemeriksaan, foto &amp; video, dan posisi pintu.
                    Data kedatangan truk tujuan yang sudah ada diganti.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="taSubmit"><i class="bi bi-x-octagon-fill"></i> <span>Tetap cancel</span></button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const el = document.getElementById('modalTruckArrived');
        const box = document.getElementById('taTrucks');
        const btn = document.getElementById('taSubmit');
        let state = null;

        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function optionLabel(t) {
            let s = `${t.idship} · ${t.ident} · ${t.lcl ? 'LCL' : t.type} · ECA ${t.eca}` + (t.buyer ? ` · ${t.buyer}` : '');
            if (!t.can_edit) s += ' (bukan SP grup Anda)';
            else if (t.locked) s += ' (SP terkunci)';
            else if (t.has_data) s += ` (sudah ada data${t.gate_in ? ' gate in ' + t.gate_in : ''})`;
            return s;
        }

        function render() {
            const r = state.result;
            document.getElementById('taTitle').textContent = `Truk / container ${r.idship} sudah datang & diperiksa Security`;
            document.getElementById('taSub').textContent = `ECA ${r.eca}${r.buyer ? ' · ' + r.buyer : ''}. Pindahkan data kedatangannya ke truk / container baru supaya Security tidak memeriksa ulang.`;
            const targets = r.targets || [];
            box.innerHTML = (r.trucks || []).map(tr => {
                // pilihan: truk sejenis; truk sama dulu (sudah diurutkan server)
                const list = targets.filter(t => t.lcl === tr.lcl);
                // wajib pindah: SP pengganti langsung terpilih hanya kalau pilihannya satu; lebih dari satu -> EXIM memilih sendiri
                const usable = list.filter(t => t.can_edit && !t.locked);
                const pre = usable.length === 1 ? usable[0] : null;
                // truk tanpa SP pengganti yang bisa dipilih: cancel ditahan server (blocked)
                const blocked = (r.blocked || []).includes(tr.contpk);
                const chips = [
                    tr.shared ? `<span class="ta-chip ta-chip--door">Gabung ${esc(tr.shared)}</span>` : '',
                    tr.result ? `<span class="ta-chip ${tr.result === 'Lulus' ? 'ta-chip--ok' : 'ta-chip--bad'}">${esc(tr.result)}</span>` : '<span class="ta-chip">Pemeriksaan belum disimpan</span>',
                    tr.door ? `<span class="ta-chip ta-chip--door"><i class="bi bi-door-open"></i>${esc(tr.door)}</span>` : '',
                ].join('');
                const facts = [
                    tr.tiba ? 'Tiba ' + esc(tr.tiba) : null,
                    tr.gate_in ? 'Gate in ' + esc(tr.gate_in) : null,
                    tr.driver ? 'Driver ' + esc(tr.driver) : null,
                    tr.fotos ? esc(tr.fotos) + ' foto' + (tr.video ? ' + video' : '') : null,
                ].filter(Boolean).join(' · ');
                const opts = list.map(t => `<option value="${t.contpk}" ${(!t.can_edit || t.locked) ? 'disabled' : ''} ${pre && pre.contpk === t.contpk ? 'selected' : ''}>${esc(optionLabel(t))}</option>`).join('');
                return `<div class="ta-truck" data-from="${tr.contpk}">
                    <div class="ta-truck__top"><span class="ta-ident">${esc(tr.ident)}</span><span class="ta-chip">${tr.lcl ? 'LCL' : esc(tr.type)}</span>${chips}</div>
                    <div class="ta-facts">${facts || '-'}</div>
                    ${tr.shared ? `<div class="ta-shared"><i class="bi bi-link-45deg"></i> Truk gabungan, tetap dipakai <b>${esc(tr.shared)}</b>.
                        Data kedatangan, foto &amp; posisi pintu diserahkan ke ${esc(tr.shared)}, Security tetap melihat truknya.</div>`
                    : list.length ? `<div class="ta-label">Pindahkan data kedatangan ke</div>
                        <select class="form-select form-select-sm" data-target>
                            ${pre ? '' : `<option value="" selected disabled>Pilih SP pengganti (${usable.length} pilihan)</option>`}${opts}
                        </select>
                        <div class="ta-hint" data-hint></div>
                        ${blocked ? `<div class="ta-empty mt-2">Belum ada SP pengganti yang bisa Anda pilih (milik grup lain / sudah terkunci).
                            ${r.idship} belum bisa di-cancel sampai ada SP pengganti di grup Anda.</div>` : ''}`
                    : `<div class="ta-empty">Belum ada SP lain dengan ${tr.lcl ? 'pelat truk' : 'no. container'} <b>${esc(tr.ident)}</b> dan ECA ${esc(r.eca)}.
                        Buat dulu shipment plan penggantinya dengan ${tr.lcl ? 'pelat' : 'no. container'} &amp; ECA yang sama, lalu cancel lagi.
                        <b>${esc(r.idship)} belum bisa di-cancel</b> sebelum ada SP penggantinya.</div>`}
                </div>`;
            }).join('');
            box.querySelectorAll('[data-target]').forEach(s => s.addEventListener('change', sync));
            sync();
        }

        // keterangan pilihan & tombol: tujuan yang sama dipilih dua kali tidak boleh
        function sync() {
            const targets = state.result.targets || [];
            const picked = [];
            let dup = false;
            box.querySelectorAll('.ta-truck').forEach(card => {
                const sel = card.querySelector('[data-target]');
                const hint = card.querySelector('[data-hint]');
                if (!sel) return;
                const t = targets.find(x => String(x.contpk) === sel.value);
                if (t) {
                    if (picked.includes(t.contpk)) dup = true;
                    picked.push(t.contpk);
                }
                hint.className = 'ta-hint ' + (t && t.has_data ? 'is-warn' : 'is-info');
                hint.textContent = !t ? 'Pilih SP pengganti, data kedatangan wajib dipindah.'
                    : t.has_data ? `${t.idship} sudah punya data kedatangan${t.gate_in ? ' (gate in ' + t.gate_in + ')' : ''}: diganti data truk ini.`
                    : `Truk di ${t.idship} langsung tercatat sudah datang & diperiksa.`;
            });
            state.moves = {};
            box.querySelectorAll('.ta-truck').forEach(card => {
                const sel = card.querySelector('[data-target]');
                if (sel && sel.value) state.moves[card.dataset.from] = parseInt(sel.value, 10);
            });
            const blocked = (state.result.blocked || []).length > 0;
            // semua truk non-gabungan wajib punya tujuan
            const need = box.querySelectorAll('[data-target]').length;
            const missing = Object.keys(state.moves).length < need;
            btn.disabled = dup || blocked || missing;
            btn.querySelector('span').textContent = blocked ? 'Belum bisa cancel' : dup ? 'Tujuan tidak boleh sama'
                : missing ? 'Pilih SP pengganti' : Object.keys(state.moves).length ? 'Cancel & pindahkan data' : 'Cancel shipment';
        }

        btn.addEventListener('click', async function () {
            if (!state) return;
            const moving = Object.keys(state.moves).length > 0;
            const extra = moving ? { truck_action: 'move', moves: state.moves } : { truck_action: 'keep' };
            btn.disabled = true;
            const ok = await doRemoveList(state.exportpk, extra);
            sync();
            if (ok) bootstrap.Modal.getOrCreateInstance(el).hide();
        });

        window.openTruckArrivedModal = function (exportpk, result) {
            state = { exportpk, result, moves: {} };
            render();
            bootstrap.Modal.getOrCreateInstance(el).show();
        };
    })();
</script>
