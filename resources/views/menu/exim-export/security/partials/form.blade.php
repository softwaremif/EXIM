@php
    $s = $selected;
    $media = fn($f) => $f ? asset('public/upload/gate/' . $s->contpk . '/' . $f) : null;
    $simExp = $s->gate_sim_exp ? substr($s->gate_sim_exp, 0, 10) : '';
    $result = $s->gate_result === null ? null : (string) (int) $s->gate_result;
    // truk LCL baru: checklist truk; container & LCL lama: checklist container
    $checklist = $s->checklist ?? $checklist;
    $totalItems = collect($checklist)->flatMap(fn($sec) => collect($sec['groups'])->reject(fn($g) => !empty($g['optional']))->flatMap(fn($g) => array_keys($g['items'])))->count();
    // mode edit: container sudah tiba / keluar; setelah keluar hasil dikunci & data seal ikut diperbaiki
    $editing = $editing ?? false;
    $departed = $editing && $s->departed_at;
    // edit: tab Muat / Seal / Gate out ikut tampil (process-view); setelah truk keluar hanya foto & video yang bisa diubah
    $mediaOnly = $departed;
    $editRejected = $editing && $result === '0';
    $backUrl = route('security.gate.index', array_filter(['filter' => $filter, 'q' => $q, 'cont' => $s->contpk]));
@endphp
{{-- tab per bagian form; status langkah (selesai / berikutnya) dihitung ulang oleh JS (syncStepper) --}}
@php
    $tabs = ['container' => 'Container / Truk', 'truck' => 'Truk & driver', 'media' => 'Foto & video', 'check' => 'Pemeriksaan']
        + ['result' => 'Hasil']
        + (!$editing ? [] : ($editRejected ? ['load' => 'Ditolak', 'out' => 'Gate out'] : ['load' => 'Muat', 'seal' => 'Seal', 'out' => 'Gate out']));
@endphp
@php
    // mode edit: warna tab Muat / Seal / Gate out dari kelengkapan data tersimpan (GateController::stages)
    $stageState = [];
    if ($editing) {
        foreach (\App\Http\Controllers\Security\GateController::stages($s) as [$stLabel, $stState, , $stPct, $stMiss]) {
            $key = ['Muat' => 'load', 'Ditolak' => 'load', 'Seal' => 'seal', 'Keluar' => 'out'][$stLabel] ?? null;
            if ($key) {
                $stageState[$key] = !$stMiss || $stState === 'fail' ? 'is-done' : ($stState === 'current' || $stPct > 0 ? 'is-current' : '');
            }
        }
    }
@endphp
<ol class="sg-stepper" id="gateStepper" role="tablist" aria-label="Bagian form">
    @foreach ($tabs as $tab => $label)
        <li class="sg-step {{ $tab === 'container' ? 'is-done' : ($stageState[$tab] ?? '') }}" data-tab="{{ $tab }}" @if (!in_array($tab, ['container', 'load'], true)) data-step="{{ $tab }}" @endif>
            <a class="sg-step__label" href="#panel-{{ $tab }}" role="tab" aria-controls="panel-{{ $tab }}"><span class="sg-step__no">{{ $loop->iteration }}<span class="visually-hidden">.</span></span> <span class="sg-step__text">{{ $label }}</span></a>
        </li>
    @endforeach
</ol>

<form id="gateForm" class="sg-main" novalidate
    data-mode="{{ $editing ? 'edit' : 'new' }}" data-orig-result="{{ $result }}" data-media-only="{{ $mediaOnly ? 1 : 0 }}" data-process-locked="{{ !empty($s->process_locked) ? 1 : 0 }}" data-load-locked="{{ !empty($s->load_locked) ? 1 : 0 }}"
    data-draft-url="{{ route('security.gate.draft', $s->contpk) }}"
    data-store-url="{{ route('security.gate.store', $s->contpk) }}"
    data-update-url="{{ route('security.gate.update', $s->contpk) }}"
    data-upload-url="{{ route('security.gate.upload', $s->contpk) }}"
    data-ocr-url="{{ route('security.gate.ocr-sim', $s->contpk) }}"
    data-delete-url="{{ route('security.gate.media-delete', $s->contpk) }}"
    data-chunk="{{ $chunkSize }}">

    <div class="sg-alert sg-alert--danger" id="formAlert" role="alert" hidden>
        @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
        <div><strong>Data belum lengkap</strong><ul id="formAlertList"></ul></div>
    </div>

    {{-- lokasi tiba pilihan EXIM (cont.mif_tiba) beda dengan pos security ini: cukup peringatan, tetap bisa dicatat --}}
    @if (!$editing && !empty($s->mif_tiba) && ($posMif ?? null) !== null && (int) $posMif !== (int) $s->mif_tiba)
        <div class="sg-alert sg-alert--warn" role="status" id="mifWarn">
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div>
                <strong>Dijadwalkan tiba di MIF {{ $s->mif_tiba }}</strong>
                EXIM menjadwalkan container / truk ini tiba di <b>{{ \App\Http\Controllers\Security\GateController::mifRoute($s) }}</b>,
                sedangkan akun ini pos MIF {{ $posMif }}. Pastikan container memang datang ke MIF {{ $posMif }};
                data tetap bisa dicatat. Kalau salah tujuan, arahkan ke MIF {{ $s->mif_tiba }} atau hubungi EXIM.
            </div>
        </div>
    @endif

    {{-- jam tiba aktual dicatat saat truk tiba di gerbang, data kedatangan dilengkapi setelahnya; wajib scan ID card /
         ketik NRK security yang menyatakan container datang (GateController::arrive). Jam gate in = jam Simpan pemeriksaan --}}
    @if (!$editing && ($arriveReady ?? false))
        <section class="sg-section sg-arrive" id="secArrive" data-url="{{ route('security.gate.arrive', $s->contpk) }}">
            <div class="sg-arrive__head">
                <span class="sg-arrive__icon">@include('menu.exim-export.security.partials.icon', ['name' => 'clock'])</span>
                <div class="sg-arrive__intro">
                    <h2 class="sg-section__title">Jam tiba aktual
                        {{-- pil status ikut blok [data-arrive-done] (dibuka skrip setelah tercatat), lewat CSS :has --}}
                        <span class="sg-arrive__state is-wait">Belum dicatat</span><span class="sg-arrive__state is-done">@include('menu.exim-export.security.partials.icon', ['name' => 'check'])Tercatat</span>
                    </h2>
                    <p class="sg-hint" data-arrive-hint>
                        {{ $s->arrive_at
                            ? 'Tercatat. Lengkapi data pemeriksaan lalu tekan Simpan pemeriksaan.'
                            : 'Tekan saat truk / container tiba di gerbang, lalu scan ID card / ketik NRK security yang mencatat. Data pemeriksaan bisa dilengkapi setelahnya.' }}
                    </p>
                </div>
            </div>
            <div data-arrive-done @unless ($s->arrive_at) hidden @endunless>
                <p class="sg-arrive__time">
                    <strong data-arrive-time>{{ $s->arrive_at ? $s->arrive_at->format('H:i') : '' }}</strong>
                    <span data-arrive-date>{{ $s->arrive_at ? $s->arrive_at->isoFormat('dddd, D MMM YYYY') : '' }}</span>
                </p>
                <p class="sg-arrive__by">Dicatat oleh <strong data-arrive-guard>{{ $s->arrive_guard ? $s->arrive_guard['nama'] . ' · ' . \App\Http\Controllers\Security\GateController::personMeta($s->arrive_guard) : ($s->arrive_guard_nrk ? 'NRK ' . $s->arrive_guard_nrk : '-') }}</strong></p>
            </div>
            @unless ($s->arrive_at)
                <button type="button" class="sg-btn sg-btn--primary sg-btn--lg sg-btn--block" id="btnArrive">
                    @include('menu.exim-export.security.partials.icon', ['name' => 'qr']) Catat jam tiba sekarang
                </button>
            @endunless
        </section>
        <script>
        (function () {
            const sec = document.getElementById('secArrive');
            const btn = document.getElementById('btnArrive');
            if (!sec || !btn) return;

            async function record(emp) {
                const ok = await window.sgConfirm(`Catat jam tiba container sekarang oleh ${emp.nama} (NRK ${emp.karid})? Jam tiba tidak bisa diubah.`,
                    { title: 'Catat jam tiba?', okText: 'Catat sekarang', type: 'question' });
                if (!ok) return;
                btn.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('nrk', emp.karid);
                    const res = await fetch(sec.dataset.url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        body: fd,
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || !json.success) {
                        throw new Error(json.message || (json.errors ? Object.values(json.errors).flat().join(' ') : 'Jam tiba gagal dicatat.'));
                    }
                    // tanpa muat ulang halaman: isian form yang belum disimpan tetap ada
                    sec.querySelector('[data-arrive-time]').textContent = json.time;
                    sec.querySelector('[data-arrive-date]').textContent = json.date;
                    sec.querySelector('[data-arrive-guard]').textContent = json.guard || `${emp.nama} · NRK ${emp.karid}`;
                    sec.querySelector('[data-arrive-done]').hidden = false;
                    sec.querySelector('[data-arrive-hint]').textContent = 'Tercatat. Lengkapi data pemeriksaan lalu tekan Simpan pemeriksaan.';
                    btn.remove();
                    // security pencatat otomatis jadi petugas gate in kalau daftarnya masih kosong (server juga mengisinya)
                    const guards = document.querySelector('[data-people][data-name="gate_in_guards"]');
                    if (guards && !guards.querySelector('input[type=hidden]') && window.sgAddPerson) window.sgAddPerson(guards, emp);
                } catch (err) {
                    btn.disabled = false;
                    window.sgAlert(err.message);
                }
            }

            btn.addEventListener('click', () => {
                if (!window.sgOpenScanner) return window.sgAlert('Scan ID card belum siap. Muat ulang halaman.');
                // pilih security dulu (scan ID card / ketik NRK), dialog scan tertutup lalu konfirmasi & simpan
                window.sgOpenScanner('Security yang mencatat kedatangan', emp => { setTimeout(() => record(emp), 0); return null; }, btn);
            });
        })();
        </script>
    @endif

    {{-- mode edit: bar ringkas menempel di bawah baris tab (Batal + status perubahan), keterangan lengkap di bawahnya --}}
    @if ($editing)
        <div class="sg-editbar" id="editBar" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'edit'])
            <span class="sg-editbar__title"><strong>Mode edit</strong> <span class="sg-mono">{{ $s->ident ?: $s->idship }}</span></span>
            <span class="sg-editbar__state" data-edit-state>Belum ada perubahan</span>
            <a class="sg-btn sg-btn--sm" href="{{ $backUrl }}" data-edit-cancel>Batal</a>
        </div>
        <p class="sg-hint sg-editnote">
            Jam gate in {{ $s->arrived_at->isoFormat('HH:mm, D MMM') }}{{ $s->departed_at ? ' dan jam keluar ' . $s->departed_at->isoFormat('HH:mm, D MMM') : '' }} tidak berubah.
            @if (!empty($s->process_locked) && !$mediaOnly)
                @if (empty($s->load_locked))
                    Container sekarang di MIF {{ $s->stuffing->mif ?? '' }}: data <b>Muat</b> tetap bisa dilengkapi, seal dan gate out hanya bisa diubah security MIF {{ $s->stuffing->mif ?? '' }} setelah container diterima.
                @else
                    Muat, seal dan gate out hanya bisa diubah security MIF {{ $s->stuffing->mif ?? '' }} (tempat container sekarang) setelah container diterima.
                @endif
            @endif
            @if ($mediaOnly)
                Truk sudah keluar: hanya <b>foto &amp; video</b> (langsung tersimpan saat diambil) dan <b>data tab Muat</b> termasuk jam tiba di pelabuhan (tersimpan dengan Simpan perubahan) yang bisa diubah.
            @else
                Foto &amp; video langsung tersimpan saat diunggah. Data lain tersimpan dengan tombol <b>Simpan perubahan</b> di bawah setiap tab.
            @endif
        </p>
    @endif

    @if ($s->replaced)
        <div class="sg-alert" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'info'])
            <div>
                <strong>Container pengganti</strong>
                Menggantikan {{ $s->replaced->contno ?: 'container' }} yang ditolak
                {{ $s->replaced->actcontdate ? \Carbon\Carbon::parse($s->replaced->actcontdate)->isoFormat('D MMM') : '' }}{{ $s->replaced->gate_result_note ? ' · ' . $s->replaced->gate_result_note : '' }}.
                Periksa ulang dari awal.
            </div>
        </div>
    @endif

    <div class="sg-panel" id="panel-container" data-panel="container" role="tabpanel">
        @php
            // truk LCL dipakai beberapa SP: info SP digabung (sama dengan card di daftar)
            $sps = ($s->members ?? collect())->count() > 1 ? $s->members : collect([$s]);
            $join = fn($field) => $sps->pluck($field)->map(fn($v) => trim((string) $v))->filter()->unique()->implode(', ');
        @endphp
        <section class="sg-section" id="sec-container">
            <h2 class="sg-section__title">Container / Truk</h2>
            <dl class="sg-card__meta" style="margin:0">
                @if ($s->contno)
                    <dt>No. container</dt><dd class="sg-mono">{{ $s->contno_fmt }}</dd>
                @endif
                <dt>Tipe</dt>
                <dd><span class="sg-kind {{ $s->is_lcl ? 'sg-kind--lcl' : '' }}">{{ $s->is_lcl ? 'LCL' : 'Container' }}</span> {{ $s->is_lcl ? 'tanpa container, acuan pelat truk' : $s->type_label }} · Export{{ $sps->count() > 1 ? ' · ' . $sps->count() . ' SP' : '' }}</dd>
                <dt>Pelat</dt><dd class="sg-mono">{{ $s->nopol ?: '-' }}</dd>
                <dt>Shipment</dt><dd class="sg-mono">{{ $join('idship') }}</dd>
                <dt title="Estimasi Container Arrival">ECA <span class="sg-hint">(Estimasi Container Arrival)</span></dt><dd>{{ $s->eta ? $s->eta->isoFormat('dddd, D MMM YYYY') : '-' }}</dd>
                <dt>Buyer</dt><dd>{{ $join('buyer') ?: '-' }}</dd>
                <dt>Forwarder</dt><dd>{{ $join('fwdnm') ?: '-' }}</dd>
                <dt>Ekspedisi</dt><dd>{{ $join('ekspedisinm') ?: '-' }}</dd>
                <dt>PIC EXIM</dt><dd>{{ $join('pic') ?: '-' }}</dd>
                <dt>No. seal</dt><dd class="sg-mono">{{ $s->noseal ?: '-' }}</dd>
            </dl>
            @include('menu.exim-export.security.partials.op-po')
            {{-- progress stuffing (sama dengan card), GateController::attachStuffProgress --}}
            @if (!empty($s->stuff))
                @php $stuffTotal = max(1, $s->stuff->total); @endphp
                <div class="sg-card__stuff {{ $s->stuff->total && $s->stuff->done === $s->stuff->total ? 'is-done' : '' }}">
                    <div class="d-flex justify-content-between align-items-baseline gap-2 flex-wrap">
                        <span class="sg-card__stuff-title">Stuffing <b>{{ $s->stuff->pct }}%</b></span>
                        @if ($s->stuff->total)
                            <span class="sg-card__stuff-sub"><b>{{ number_format($s->stuff->done, 0, ',', '.') }}</b> / {{ number_format($s->stuff->total, 0, ',', '.') }} carton masuk{{ $s->stuff->scanned ? ' · ' . $s->stuff->scanned . ' siap dicentang' : '' }}</span>
                        @else
                            <span class="sg-card__stuff-sub">Belum ada carton dari EXIM</span>
                        @endif
                    </div>
                    <div class="progress-stacked sg-stuffbar" role="progressbar" aria-label="Progress stuffing" aria-valuemin="0" aria-valuemax="{{ $s->stuff->total }}" aria-valuenow="{{ $s->stuff->done }}">
                        <div class="progress" style="width: {{ $s->stuff->done / $stuffTotal * 100 }}%"><div class="progress-bar sg-stuffbar__ok"></div></div>
                        <div class="progress" style="width: {{ $s->stuff->scanned / $stuffTotal * 100 }}%"><div class="progress-bar sg-stuffbar__scan"></div></div>
                    </div>
            {{-- carton per MIF (pos pembuat carton, cadangan po.mif) --}}
            @if ($s->stuff->total && !empty($s->stuff->mifs))
                <div class="sg-card__stuff-mifs">
                    @foreach ($s->stuff->mifs as $mifNo => $m)
                        <span class="{{ $m->done === $m->total ? 'is-done' : '' }}">{{ $mifNo === '-' ? 'Tanpa MIF' : 'MIF ' . $mifNo }} <b>{{ number_format($m->done, 0, ',', '.') }}</b> / {{ number_format($m->total, 0, ',', '.') }}</span>
                    @endforeach
                </div>
            @endif
                </div>
            @endif
            {{-- LCL tidak punya no. container: tidak perlu diisi --}}
            @unless ($s->contno || $s->is_lcl)
                <div class="sg-field" data-field="contno">
                    <label class="sg-label" for="contno">No. container <span class="sg-req">*</span></label>
                    <input class="sg-input sg-input--plate" id="contno" name="contno" autocapitalize="characters" autocomplete="off" placeholder="MSKU1234567">
                    <span class="sg-hint">Belum diisi EXIM. Salin dari pintu container.</span>
                </div>
            @endunless
        </section>
    </div>

    <div class="sg-panel" id="panel-truck" data-panel="truck" role="tabpanel">
        <section class="sg-section" id="sec-truck">
            <h2 class="sg-section__title">Truk</h2>
            {{-- pelat nomor truk diisi EXIM di shipment plan; security hanya mencocokkan dengan truk yang datang --}}
            <div class="sg-field" data-field="nopol">
                <span class="sg-label">Pelat nomor truk</span>
                @if ($s->nopol)
                    <span class="sg-seal-no sg-mono">{{ $s->nopol }}</span>
                    <span class="sg-hint">Dari shipment plan EXIM. Cocokkan dengan pelat truk yang datang.</span>
                @else
                    <div class="sg-alert sg-alert--warn" role="status">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
                        <div><strong>Pelat truk belum diisi EXIM</strong>Minta EXIM mengisi No. Truck di shipment plan.</div>
                    </div>
                    <span class="sg-hint" hidden></span>
                @endif
            </div>
            {{-- jenis truk (kolom gate_truck_type, tidak wajib; tampil kalau kolomnya sudah ada) --}}
            @if ($truckTypeReady ?? false)
                <div class="sg-field" data-field="gate_truck_type">
                    <label class="sg-label" for="gate_truck_type">Jenis truk</label>
                    @php
                        $truckType = $s->gate_truck_type ?? '';
                        $truckOther = $truckType !== '' && !in_array($truckType, $truckTypes ?? [], true);
                    @endphp
                    {{-- dropdown + isian "Lainnya"; nilai yang dikirim disusun JS (truckTypeValue) --}}
                    <select class="sg-input form-select" id="gate_truck_type" name="gate_truck_type_pick">
                        <option value="">Pilih jenis truk</option>
                        @foreach ($truckTypes ?? [] as $v)
                            <option value="{{ $v }}" {{ $truckType === $v ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                        <option value="{{ $truckTypeOther }}" {{ $truckOther ? 'selected' : '' }}>{{ $truckTypeOther }}</option>
                    </select>
                    <input class="sg-input" id="gate_truck_type_other" name="gate_truck_type_other" value="{{ $truckOther ? $truckType : '' }}"
                        maxlength="50" autocomplete="off" placeholder="Tulis jenis truk" aria-label="Jenis truk lainnya" style="margin-top:var(--space-2)" {{ $truckOther ? '' : 'hidden' }}>
                    <span class="sg-hint" hidden></span>
                </div>
            @endif
            {{-- perusahaan angkutan = forwarder (diisi otomatis saat simpan) --}}
            <div class="sg-field" data-field="gate_unit">
                <label class="sg-label" for="gate_unit">Unit pemuat</label>
                <input class="sg-input" id="gate_unit" name="gate_unit" value="{{ $s->gate_unit ?: 'Finishing' }}" list="dlUnit" autocomplete="off" placeholder="Finishing">
                <span class="sg-hint" hidden></span>
            </div>
        </section>

        <section class="sg-section">
            <h2 class="sg-section__title">Driver</h2>
            <div class="sg-field" data-field="gate_driver">
                <label class="sg-label" for="gate_driver">Nama driver <span class="sg-req">*</span></label>
                <input class="sg-input" id="gate_driver" name="gate_driver" value="{{ $s->gate_driver }}" autocomplete="off">
                <span class="sg-hint" hidden></span>
            </div>
            <div class="sg-field" data-field="gate_driver_hp">
                <label class="sg-label" for="gate_driver_hp">No. HP driver</label>
                <input class="sg-input" id="gate_driver_hp" name="gate_driver_hp" value="{{ $s->gate_driver_hp }}" inputmode="tel" autocomplete="off" placeholder="0812 3456 7890">
                <span class="sg-hint" hidden></span>
            </div>
            <div class="sg-grid2">
                <div class="sg-field" data-field="gate_sim_no">
                    <label class="sg-label" for="gate_sim_no">No. SIM <span class="sg-req">*</span></label>
                    <input class="sg-input sg-mono" id="gate_sim_no" name="gate_sim_no" value="{{ $s->gate_sim_no }}" inputmode="numeric" autocomplete="off" placeholder="1426-6103-000354">
                    <span class="sg-hint" hidden></span>
                </div>
                <div class="sg-field" data-field="gate_sim_exp">
                    <label class="sg-label" for="gate_sim_exp">Masa berlaku SIM <span class="sg-req">*</span></label>
                    <input class="sg-input" type="date" id="gate_sim_exp" name="gate_sim_exp" value="{{ $simExp }}">
                    <span class="sg-hint" hidden></span>
                </div>
            </div>
            <div class="sg-alert sg-alert--warn" id="simExpired" role="status" {{ $simExp && $simExp < now()->toDateString() ? '' : 'hidden' }}>
                @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
                <div><strong>SIM sudah habis masa berlakunya</strong>Pertimbangkan saat menentukan hasil pemeriksaan.</div>
            </div>
            <div class="sg-field">
                <span class="sg-label">Foto identitas driver <span class="sg-req">*</span></span>
                <div class="sg-uploads sg-uploads--pair">
                    {{-- identitas driver: 1 foto, ganti menimpa; diambil lewat dialog Foto SIM (#simDlg) --}}
                    <div class="sg-upload {{ $s->gate_foto_id ? 'is-done' : '' }}" data-upload="id" data-sim-open role="button" tabindex="0" aria-label="Foto SIM driver">
                        <img class="sg-upload__thumb" alt="" src="{{ $media($s->gate_foto_id) }}" {{ $s->gate_foto_id ? '' : 'hidden' }}>
                        @include('menu.exim-export.security.partials.icon', ['name' => 'id', 'class' => 'sg-icon--lg'])
                        <span class="sg-upload__title">Identitas driver</span>
                        <span class="sg-progress" hidden><span></span></span>
                        <span class="sg-upload__hint" data-hint="Foto SIM, data driver terbaca otomatis">Foto SIM, data driver terbaca otomatis</span>
                        <span class="sg-upload__bar">@include('menu.exim-export.security.partials.icon', ['name' => 'check']) Tersimpan<span>Ganti</span></span>
                    </div>
                </div>
                {{-- foto SIM yang sudah ada (galeri / file): dibuka di dialog Foto SIM untuk dibaca & diperiksa dulu --}}
                <label class="sg-btn sg-btn--sm sg-sim__upload">
                    @include('menu.exim-export.security.partials.icon', ['name' => 'upload']) Upload foto dari galeri / file
                    <input class="sg-scan__file" type="file" accept="image/*" data-sim-file>
                </label>
            </div>
        </section>
    </div>

    <div class="sg-panel" id="panel-media" data-panel="media" role="tabpanel">
        <section class="sg-section" id="sec-media">
            <h2 class="sg-section__title">Foto &amp; video container</h2>
            {{-- foto container kosong: 1 foto per sisi (CONT_PHOTO_SLOTS), ambil ulang menimpa --}}
            <div class="sg-field">
                <span class="sg-label">Foto container kosong <span class="sg-req">*</span></span>
                <div class="sg-uploads">
                    @foreach ($contSlots as $slot => [$label, $hint])
                        @php $file = $s->cont_photos[$slot]; @endphp
                        <label class="sg-upload sg-upload--slot {{ $file ? 'is-done' : '' }}" data-upload="cont" data-slot="{{ $slot }}">
                            <img class="sg-upload__thumb" alt="Foto {{ Str::lower($label) }}" src="{{ $media($file) }}" {{ $file ? '' : 'hidden' }}>
                            <span class="sg-upload__no">{{ $loop->iteration }}</span>
                            @include('menu.exim-export.security.partials.icon', ['name' => 'camera', 'class' => 'sg-icon--lg'])
                            <span class="sg-upload__title">{{ $label }}</span>
                            <span class="sg-progress" hidden><span></span></span>
                            <span class="sg-upload__hint" data-hint="{{ $hint }}">{{ $hint }}</span>
                            <span class="sg-upload__bar"><span>@include('menu.exim-export.security.partials.icon', ['name' => 'check']) {{ $label }}</span><span>Ganti</span></span>
                            <input type="file" accept="image/*" capture="environment">
                        </label>
                    @endforeach
                </div>
                {{-- foto container dari sebelum ada 5 sisi --}}
                <div class="sg-out-thumbs" id="contOld" {{ $s->cont_photos['lama'] ? '' : 'hidden' }}>
                    <span class="sg-hint">Foto lama (sebelum ada foto 5 sisi)</span>
                    <div class="sg-thumbs" id="contThumbs">
                        @foreach ($s->cont_photos['lama'] as $f)
                            <div class="sg-thumb" data-file="{{ $f }}">
                                <img src="{{ $media($f) }}" alt="Foto container lama {{ $loop->iteration }}" loading="lazy">
                                <button type="button" class="sg-thumb__del" aria-label="Hapus foto">@include('menu.exim-export.security.partials.icon', ['name' => 'trash'])</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="sg-field">
                <span class="sg-label">Video kondisi container <span class="sg-req">*</span></span>
                <div class="sg-uploads">
                    {{-- video kondisi: 1 video, maks 5 menit, dikompres di perangkat --}}
                    <label class="sg-upload sg-upload--wide {{ $s->gate_video ? 'is-done' : '' }}" data-upload="video" data-max-sec="{{ $maxVideoSec }}">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'video', 'class' => 'sg-icon--lg'])
                        <span class="sg-upload__title">Video kondisi container</span>
                        <span class="sg-progress" hidden><span></span></span>
                        @php $videoHint = 'Keliling 4 sisi + dalam, maks ' . intdiv($maxVideoSec, 60) . ' menit'; @endphp
                        <span class="sg-upload__hint" data-hint="{{ $videoHint }}">{{ $videoHint }}</span>
                        <span class="sg-upload__bar">@include('menu.exim-export.security.partials.icon', ['name' => 'check']) Video tersimpan<span>Ganti</span></span>
                        <input type="file" accept="video/*" capture="environment">
                    </label>
                </div>
                <a class="sg-hint" id="videoLink" data-video="Video kondisi container" href="{{ $media($s->gate_video) }}" target="_blank" rel="noopener" {{ $s->gate_video ? '' : 'hidden' }}>Putar video yang tersimpan ›</a>
            </div>
        </section>
    </div>

    <div class="sg-panel" id="panel-check" data-panel="check" role="tabpanel">
        @foreach ($checklist as $key => $section)
            @include('menu.exim-export.security.partials.checklist', ['key' => $key, 'section' => $section, 'answers' => $s->answers])
        @endforeach
        {{-- catatan umum pemeriksaan (kolom gate_check_note, tidak wajib; tampil kalau kolomnya sudah ada) --}}
        @if ($checkNoteReady ?? false)
            <section class="sg-section" id="sec-check-note">
                <h2 class="sg-section__title">Catatan</h2>
                <div class="sg-field" data-field="gate_check_note">
                    <label class="sg-label" for="gate_check_note">Catatan pemeriksaan <span class="sg-hint" style="display:inline">(tidak wajib)</span></label>
                    <textarea class="sg-input sg-textarea" id="gate_check_note" name="gate_check_note" rows="3"
                        maxlength="{{ \App\Http\Controllers\Security\GateController::CHECK_NOTE_MAX }}"
                        placeholder="Contoh: lantai container sedikit basah, sudah dikeringkan sebelum muat">{{ $s->gate_check_note ?? '' }}</textarea>
                    <span class="sg-hint" hidden></span>
                </div>
            </section>
        @endif
    </div>

    <div class="sg-panel" id="panel-result" data-panel="result" role="tabpanel">
        <section class="sg-section" id="sec-result">
            <h2 class="sg-section__title">Hasil pemeriksaan</h2>
            <p class="sg-hint" id="checkSummary" data-total="{{ $totalItems }}" style="margin:0"></p>
            <div class="sg-field" data-field="gate_result">
                <div class="sg-choices" role="radiogroup" aria-label="Hasil pemeriksaan">
                    <label class="sg-choice sg-choice--ok">
                        <input type="radio" name="gate_result" value="1" {{ $result === '1' ? 'checked' : '' }} {{ $departed && $result !== null ? 'disabled' : '' }}>
                        <span class="sg-choice__body">
                            <strong>@include('menu.exim-export.security.partials.icon', ['name' => 'check']) Lulus</strong>
                            <small>Boleh dilakukan pemuatan barang</small>
                        </span>
                    </label>
                    <label class="sg-choice sg-choice--danger">
                        <input type="radio" name="gate_result" value="0" {{ $result === '0' ? 'checked' : '' }} {{ $departed && $result !== null ? 'disabled' : '' }}>
                        <span class="sg-choice__body">
                            <strong>@include('menu.exim-export.security.partials.icon', ['name' => 'warn']) Tidak lulus</strong>
                            <small>Container tidak boleh dimuat</small>
                        </span>
                    </label>
                </div>
                @if ($departed && $result !== null)
                    <span class="sg-hint">Hasil tidak bisa diubah karena truk sudah keluar.</span>
                @else
                    <span class="sg-hint" hidden></span>
                @endif
            </div>
            <div class="sg-field" data-field="gate_result_note" {{ $result === '0' ? '' : 'hidden' }}>
                <label class="sg-label" for="gate_result_note">Alasan tidak lulus <span class="sg-req">*</span></label>
                <input class="sg-input" id="gate_result_note" name="gate_result_note" value="{{ $s->gate_result_note }}" maxlength="255" autocomplete="off">
                <span class="sg-hint" hidden></span>
            </div>
        </section>

        {{-- petugas security yang memeriksa saat gate in (kolom gatein_guard; tampil kalau kolomnya sudah ada) --}}
        @if ($inGuardsReady ?? false)
            <section class="sg-section" id="sec-in-guards">
                <h2 class="sg-section__title">Petugas security</h2>
                @include('menu.exim-export.security.partials.people-list', ['name' => 'gate_in_guards', 'label' => 'Petugas security', 'max' => $maxGuards, 'people' => $s->in_guards ?? [], 'required' => !$editing])
            </section>
        @endif
    </div>

    {{-- mode edit: proses Muat / Seal / Gate out sama dengan saat input (process-input); truk sudah keluar: hanya foto & video --}}
    @if ($editing)
        @if ($result !== '0' && !empty($s->stuffing))
            @include('menu.exim-export.security.partials.door')
        @endif
        @include('menu.exim-export.security.partials.process-input')
        @if ($result !== '0')
            {{-- mode edit: centang carton tetap bisa diubah walau truk sudah keluar --}}
            @include('menu.exim-export.security.partials.cartons', ['panel' => 'load', 'editMode' => true])
        @endif
    @endif
</form>

<datalist id="dlUnit">@foreach ($suggest['unit'] ?? [] as $v)<option value="{{ $v }}">@endforeach</datalist>

{{-- form baru: Simpan draft di samping tombol langkah berikutnya tiap tab, Simpan pemeriksaan di tab Hasil;
     mode edit: Simpan perubahan di navigasi setiap tab (dipasang JS, lihat index.blade.php) --}}
<div hidden>
    <button type="button" class="sg-btn sg-btn--primary" id="btnSubmit">{{ $editing ? 'Simpan perubahan' : 'Simpan pemeriksaan' }}</button>
</div>

{{-- Foto SIM driver: ambil foto -> data dibaca otomatis (OCR server) -> security periksa / koreksi -> Simpan.
     Foto & data baru masuk ke form setelah Simpan. Kamera live hanya di HTTPS; di HTTP pakai kamera bawaan. --}}
<div class="sg-scan sg-sim" id="simDlg" role="dialog" aria-modal="true" aria-labelledby="simTitle" hidden>
    <div class="sg-scan__panel">
        <div class="sg-scan__head">
            <h2 class="sg-scan__title" id="simTitle">Foto SIM driver<small>Arahkan kamera ke SIM, periksa datanya, lalu simpan</small></h2>
            <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-sim-close aria-label="Tutup">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
        </div>
        <div class="sg-sim__view" data-sim-live hidden>
            <video playsinline muted></video>
            <span class="sg-sim__frame"></span>
        </div>
        <figure class="sg-sim__shot" data-sim-shot hidden><img alt="Foto SIM driver"></figure>
        <div class="sg-sim__actions">
            <button type="button" class="sg-btn sg-btn--primary sg-btn--lg" data-sim-capture hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'camera']) Ambil foto</button>
            <label class="sg-btn sg-btn--primary sg-btn--lg" data-sim-camera hidden>
                @include('menu.exim-export.security.partials.icon', ['name' => 'camera']) Foto SIM
                <input class="sg-scan__file" type="file" accept="image/*" capture="environment" data-pick-pass="1">
            </label>
            <button type="button" class="sg-btn sg-btn--lg" data-sim-retake hidden>@include('menu.exim-export.security.partials.icon', ['name' => 'refresh']) Foto ulang</button>
            <label class="sg-btn sg-btn--lg" data-sim-gallery>
                @include('menu.exim-export.security.partials.icon', ['name' => 'upload']) Galeri
                <input class="sg-scan__file" type="file" accept="image/*">
            </label>
        </div>
        <p class="sg-scan__status" data-sim-status role="status"></p>
        <div class="sg-sim__fields">
            <div class="sg-field" data-sim-field="nama">
                <label class="sg-label" for="simNama">Nama driver <span class="sg-req">*</span></label>
                <input class="sg-input" id="simNama" autocomplete="off">
                <span class="sg-hint" hidden></span>
            </div>
            <div class="sg-grid2">
                <div class="sg-field" data-sim-field="sim_no">
                    <label class="sg-label" for="simNo">No. SIM <span class="sg-req">*</span></label>
                    <input class="sg-input sg-mono" id="simNo" inputmode="numeric" autocomplete="off">
                    <span class="sg-hint" hidden></span>
                </div>
                <div class="sg-field" data-sim-field="sim_exp">
                    <label class="sg-label" for="simExp">Masa berlaku SIM <span class="sg-req">*</span></label>
                    <input class="sg-input" type="date" id="simExp">
                    <span class="sg-hint" hidden></span>
                </div>
            </div>
            <p class="sg-sim__note" data-sim-note hidden>Kolom biru dibaca otomatis dari foto. Cocokkan dengan SIM, perbaiki bila salah.</p>
        </div>
        <div class="sg-sim__foot">
            <button type="button" class="sg-btn sg-btn--lg" data-sim-close>Batal</button>
            <button type="button" class="sg-btn sg-btn--primary sg-btn--lg" data-sim-save disabled>Simpan</button>
        </div>
    </div>
</div>
