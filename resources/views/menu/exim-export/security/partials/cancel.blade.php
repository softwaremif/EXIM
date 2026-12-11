{{-- Batalkan truk / container yang terlanjur masuk area MIF (barang belum ready), GateController::cancelTruck.
     Satu dialog untuk halaman ini (index); dibuka dari tombol [data-cancel-open] di kartu container daftar kiri (partials/card),
     data container dari atribut tombol: url, kind (truk / container), ident, sps, multi, inat.
     Dialog: jam keluar, scan ID card security, alasan. Truk LCL / container gabungan: seluruh truk & semua SP-nya. --}}
<div class="sg-scan sg-cancel" id="cancelDlg" role="dialog" aria-modal="true" aria-labelledby="cancelTitle" hidden>
    <form class="sg-scan__panel" id="cancelForm" novalidate>
        <div class="sg-scan__head">
            <h2 class="sg-scan__title" id="cancelTitle"><span data-cancel-title>Batalkan container</span><small data-cancel-sub></small></h2>
            <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-cancel-close aria-label="Tutup">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
        </div>
        <div class="sg-alert sg-alert--warn" role="note">
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div>
                <strong>Yang terjadi setelah dibatalkan</strong>
                <ul class="sg-cancel__list" data-cancel-list></ul>
            </div>
        </div>
        <div class="sg-alert sg-alert--danger" data-cancel-error role="alert" hidden>
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div data-cancel-error-text></div>
        </div>
        @include('menu.exim-export.security.partials.time-field', ['name' => 'gate_cancel_at', 'label' => 'Tanggal & jam keluar', 'value' => now(),
            'required' => true, 'hint' => ' '])
        @include('menu.exim-export.security.partials.people-list', ['name' => 'gate_cancel_guards', 'label' => 'Petugas security', 'max' => $maxGuards, 'people' => [], 'required' => true])
        <div class="sg-field" data-field="gate_cancel_reason">
            <label class="sg-label" for="gate_cancel_reason">Alasan keluar <span class="sg-req">*</span></label>
            <textarea class="sg-input sg-textarea" id="gate_cancel_reason" name="gate_cancel_reason" rows="3" maxlength="255"
                placeholder="Contoh: barang belum selesai packing, truk diminta kembali besok"></textarea>
            <span class="sg-hint" hidden></span>
        </div>
        <div class="sg-cancel__actions">
            <button type="button" class="sg-btn sg-btn--lg" data-cancel-close>Batal</button>
            <button type="submit" class="sg-btn sg-btn--lg sg-btn--danger" data-cancel-submit>
                @include('menu.exim-export.security.partials.icon', ['name' => 'close']) <span data-cancel-ok>Batalkan container</span>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    const dlg = document.getElementById('cancelDlg');
    if (!dlg) return;
    const form = document.getElementById('cancelForm');
    const errBox = dlg.querySelector('[data-cancel-error]');
    const submit = dlg.querySelector('[data-cancel-submit]');
    const people = form.querySelector('[data-people][data-name="gate_cancel_guards"]');
    const timeHint = form.querySelector('[data-field="gate_cancel_at"] .sg-hint');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    let cur = null, opener = null;

    function reset() {
        form.elements.gate_cancel_reason.value = '';
        const d = new Date(Date.now() - new Date().getTimezoneOffset() * 60000);
        form.elements.gate_cancel_at.value = d.toISOString().slice(0, 16);
        people.querySelectorAll('[data-people-list] li').forEach(li => li.remove());
        const count = people.closest('.sg-field').querySelector('[data-people-count]');
        count.textContent = `0/${people.dataset.max}`;
        count.classList.remove('is-done');
        people.querySelector('[data-people-add]').hidden = false;
        clearErrors();
    }
    function open(btn) {
        const d = btn.dataset;
        const kind = d.kind === 'truk' ? 'truk' : 'container';
        const Kind = kind === 'truk' ? 'Truk' : 'Container';
        if (!cur || cur.url !== d.url) reset();   // container lain: isian dikosongkan
        cur = { url: d.url, kind, ident: d.ident || '', sps: d.sps || '', multi: d.multi === '1' };
        opener = btn;
        dlg.querySelector('[data-cancel-title]').textContent = `Batalkan ${kind} ${cur.ident}`.trim();
        dlg.querySelector('[data-cancel-sub]').textContent = `${cur.sps} · barang belum ready`;
        dlg.querySelector('[data-cancel-ok]').textContent = `Batalkan ${kind}`;
        timeHint.textContent = d.inat ? `Tidak boleh sebelum gate in ${d.inat}.` : '';
        timeHint.hidden = !d.inat;
        dlg.querySelector('[data-cancel-list]').innerHTML = (cur.multi ? `<li>Seluruh truk dibatalkan, termasuk semua SP: ${esc(cur.sps)}.</li>` : '')
            + `<li>Semua carton yang sudah di-load dikeluarkan dari ${kind} ini.</li>`
            + '<li>Carton yang sudah stuffing / dicentang kembali seperti semula (menunggu stuffing).</li>'
            + `<li>${Kind} tidak tampil lagi di Security. Di EXIM tetap tersimpan sebagai riwayat (batal), EXIM menambah container baru.</li>`;
        dlg.hidden = false;
        document.body.classList.add('sg-noscroll');
        form.elements.gate_cancel_reason.focus();
    }
    const close = () => {
        if (submit.disabled) return;
        dlg.hidden = true;
        document.body.classList.remove('sg-noscroll');
        if (opener && document.contains(opener)) opener.focus();
    };
    // tombol di kartu daftar (kartu bisa diganti pencarian langsung / realtime): delegasi
    document.addEventListener('click', e => {
        const btn = e.target.closest('[data-cancel-open]');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        open(btn);
    });
    dlg.querySelectorAll('[data-cancel-close]').forEach(b => b.addEventListener('click', close));
    dlg.addEventListener('click', e => { if (e.target === dlg) close(); });
    // Esc menutup dialog ini, kecuali dialog scan ID card sedang terbuka di atasnya
    document.addEventListener('keydown', e => {
        const scan = document.getElementById('scanner');
        if (e.key === 'Escape' && !dlg.hidden && (!scan || scan.hidden)) close();
    });

    function clearErrors() {
        errBox.hidden = true;
        form.querySelectorAll('.sg-field.is-error').forEach(f => {
            f.classList.remove('is-error');
            const h = f.querySelector('.sg-hint[data-err]');
            if (h) { h.hidden = true; h.removeAttribute('data-err'); }
        });
    }
    function showErrors(errors, message) {
        const loose = [];
        Object.entries(errors || {}).forEach(([key, msgs]) => {
            const field = form.querySelector(`[data-field="${key.split('.')[0]}"]`);
            const hint = field && (field.querySelector('.sg-hint[hidden]') || field.querySelector('.sg-hint'));
            if (field && hint) {
                field.classList.add('is-error');
                hint.textContent = [].concat(msgs).join(' ');
                hint.hidden = false;
                hint.setAttribute('data-err', '1');
            } else {
                loose.push([].concat(msgs).join(' '));
            }
        });
        if (!errors || loose.length) {
            errBox.querySelector('[data-cancel-error-text]').textContent = loose.length ? loose.join(' ') : (message || 'Gagal membatalkan. Coba lagi.');
            errBox.hidden = false;
        }
        (form.querySelector('.sg-field.is-error') || errBox).scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (!cur) return;
        clearErrors();
        const fd = new FormData();
        fd.append('gate_cancel_at', form.elements.gate_cancel_at.value);
        fd.append('gate_cancel_reason', form.elements.gate_cancel_reason.value.trim());
        form.querySelectorAll('input[name="gate_cancel_guards[]"]').forEach(i => fd.append(i.name, i.value));
        const local = {};
        if (!form.elements.gate_cancel_at.value) local.gate_cancel_at = ['Isi tanggal & jam keluar.'];
        if (!form.querySelector('input[name="gate_cancel_guards[]"]')) local.gate_cancel_guards = ['Scan ID card minimal 1 petugas security.'];
        if (!form.elements.gate_cancel_reason.value.trim()) local.gate_cancel_reason = ['Tulis alasan truk / container keluar.'];
        if (Object.keys(local).length) return showErrors(local);

        const ok = await window.sgConfirm('Semua carton dikeluarkan dan stuffing dikembalikan seperti semula. '
            + (cur.multi ? `Seluruh truk (${cur.sps}) ikut dibatalkan. ` : '') + 'Tindakan ini tidak bisa dibatalkan.',
            { title: `Batalkan ${cur.kind} ${cur.ident || cur.sps}?`, type: 'danger', okText: 'Ya, batalkan' });
        if (!ok) return;
        submit.disabled = true;
        submit.classList.add('is-loading');
        try {
            const res = await fetch(cur.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || json.success === false) {
                submit.disabled = false;
                submit.classList.remove('is-loading');
                return showErrors(json.errors, json.message);
            }
            try { sessionStorage.setItem('sg-cancel-msg', json.message || ''); } catch (err) {}
            location.href = json.redirect;
        } catch (err) {
            submit.disabled = false;
            submit.classList.remove('is-loading');
            showErrors(null, 'Gagal terhubung ke server. Coba lagi.');
        }
    });
})();
</script>
