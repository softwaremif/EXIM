@php
    $s = $selected;
    $media = fn($f) => $f ? asset('public/upload/gate/' . $s->contpk . '/' . $f) : null;
    $deltaClass = '';
    $deltaText = null;
    // gate in = jam Catat jam tiba (gate_arrive_at); data lama tanpa jam tiba: jam Simpan pemeriksaan (actcontdate).
    // Selisih ECA & lama di area dihitung dari jam gate in ini.
    $actualAt = $s->arrive_at ?: $s->arrived_at;
    if ($s->eta) {
        $days = $s->eta->diffInDays($actualAt->copy()->startOfDay(), false);
        if ($days > 0) {
            [$deltaClass, $deltaText] = ['is-late', $days . ' hari setelah ECA ' . $s->eta->isoFormat('D MMM')];
        } elseif ($days < 0) {
            [$deltaClass, $deltaText] = ['is-ontime', abs($days) . ' hari sebelum ECA ' . $s->eta->isoFormat('D MMM')];
        } else {
            [$deltaClass, $deltaText] = ['is-ontime', 'Sesuai ECA hari ini'];
        }
    }
    $rejected = $ready && $s->gate_result !== null && (int) $s->gate_result === 0;
    $canOut = $ready && !$s->departed_at;
    // data muat (berita acara stuffing & dokumen pengiriman) hanya untuk container lulus
    $withStuffing = $stuffReady && !$rejected;
    $withOutMedia = $outReady && !$rejected;
    $outLocked = !$signReady || (!$rejected && (!$stuffReady || !$outReady));
    $stay = null;
    if ($s->departed_at) {
        $mins = $actualAt->diffInMinutes($s->departed_at);
        // lama di area: hari + jam (>= 1 hari), jam + menit, atau menit
        $stay = ($mins >= 1440 ? intdiv($mins, 1440) . ' hari ' . intdiv($mins % 1440, 60) . ' jam'
            : ($mins >= 60 ? intdiv($mins, 60) . ' jam ' . ($mins % 60) . ' menit' : $mins . ' menit')) . ' di area';
    }
    // kode => [pertanyaan, jawaban aman, bagian, kelompok]
    $items = [];
    $checklist = $s->checklist ?? $checklist;
    foreach ($checklist as $key => $section) {
        foreach ($section['groups'] as $group) {
            foreach ($group['items'] as $code => [$question, $expect]) {
                $items[$code] = [$question, $expect, $key . '. ' . $section['title'], $group['title']];
            }
        }
    }
    $answerText = ['Y' => 'Ya', 'T' => 'Tidak'];
    // dokumentasi: foto container keluar di tab Gate out, sisanya (selesai stuffing s/d seal) di tab Muat & seal
    $exitKinds = array_intersect_key($outKinds, array_flip($outExitKinds));
    $loadKinds = array_diff_key($outKinds, $exitKinds);
@endphp
{{-- tahap container sebagai tab (sama seperti form gate in); satu tahap bisa terdiri dari beberapa elemen [data-panel] --}}
@php
    // container ditolak tidak dimuat & tidak di-seal: tanpa tab Seal
    $tabs = ['in' => ['Gate in', 'is-done'], 'load' => [$rejected ? 'Ditolak' : 'Muat', $s->departed_at ? 'is-done' : 'is-current']]
        + ($rejected ? [] : ['seal' => ['Seal', $s->departed_at ? 'is-done' : '']])
        + ['out' => ['Gate out', $s->departed_at ? 'is-done' : '']];
@endphp
<ol class="sg-stepper" id="doneStepper" role="tablist" aria-label="Tahap container">
    @foreach ($tabs as $tab => [$label, $state])
        <li class="sg-step {{ $state }}" data-tab="{{ $tab }}">
            <a class="sg-step__label" href="#panel-{{ $tab }}" role="tab" aria-controls="panel-{{ $tab }}"><span class="sg-step__no">{{ $loop->iteration }}<span class="visually-hidden">.</span></span> <span class="sg-step__text">{{ $label }}</span></a>
        </li>
    @endforeach
</ol>
{{-- ?sp= (pilih SP centang carton truk LCL) membuka tab Muat; ?tab= membuka tab tertentu (mis. out dari halaman Pintu) --}}
@php
    // pindah MIF belum diterima MIF tujuan / container di MIF lain: muat, seal & gate out terkunci untuk akun ini
    // (GateController::ensureProcessable)
    $inTransit = !$s->departed_at && !empty($s->stuffing) && $s->stuffing->transit;
    $otherMif = !$inTransit && !empty($s->process_locked);
    $atMif = $s->stuffing->mif ?? null;
@endphp
<div class="sg-main" id="doneMain" data-locked="{{ $inTransit || $otherMif ? 1 : 0 }}" data-start-tab="{{ !$s->departed_at && array_key_exists((string) request('tab'), $tabs) ? request('tab') : ($s->departed_at && !request()->filled('sp') ? 'in' : 'load') }}">
    @if ($inTransit)
        <div class="sg-alert sg-alert--warn" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'truck'])
            <div><strong>Dalam perjalanan ke MIF {{ $s->stuffing->last->tujuan_mif }}</strong>Security MIF {{ $s->stuffing->last->tujuan_mif }} harus menekan <b>Terima kedatangan</b> di tab Muat (Lokasi stuffing). Sampai diterima, data muat, seal, centang carton dan catat keluar terkunci.</div>
        </div>
    @elseif ($otherMif)
        <div class="sg-alert" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'info'])
            <div><strong>Container ada di MIF {{ $atMif }}</strong>Muat, centang carton, seal dan gate out dicatat oleh security MIF {{ $atMif }} (factory terakhir). Akun ini hanya bisa melihat.</div>
        </div>
    @endif
    @unless ($ready)
        <div class="sg-alert sg-alert--warn" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div><strong>Edit & catat keluar belum bisa dipakai</strong>Struktur database belum lengkap. Hubungi IT.</div>
        </div>
    @endunless
    @if (request('saved'))
        <div class="sg-alert sg-alert--ok" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'check'])
            <div><strong>Pemeriksaan tersimpan</strong>Jam gate in sudah tercatat di shipment plan {{ $s->idship }}.</div>
        </div>
    @endif
    @if (request('edited'))
        <div class="sg-alert sg-alert--ok" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'check'])
            <div><strong>Perubahan tersimpan</strong>Data container sudah diperbarui. Jam tiba dan jam keluar tidak berubah.</div>
        </div>
    @endif
    @if (request('out'))
        <div class="sg-alert sg-alert--ok" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'check'])
            <div><strong>Keluar tersimpan</strong>Jam keluar MIF sudah tercatat.</div>
        </div>
    @endif
    @if ($rejected)
        <div class="sg-alert sg-alert--danger" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div><strong>Tidak lulus pemeriksaan</strong>Container tidak boleh dimuat.{{ $s->gate_result_note ? ' Alasan: ' . $s->gate_result_note : '' }} Menunggu container pengganti dari EXIM.</div>
        </div>
    @endif
    @if ($canOut)
        {{-- di luar tab supaya error catat keluar selalu terlihat --}}
        <div class="sg-alert sg-alert--danger" id="outAlert" role="alert" hidden>
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div><strong>Data belum lengkap</strong><ul id="outAlertList"></ul></div>
        </div>
    @endif

    {{-- tab 1: gate in --}}
    <div class="sg-panel" id="panel-in" data-panel="in" role="tabpanel">
    {{-- Gate in = jam Catat jam tiba (cont.gate_arrive_at; data lama tanpa jam tiba: jam pemeriksaan);
         Jam pemeriksaan = jam Simpan pemeriksaan (cont.actcontdate) --}}
    {{-- tiga jam utama berdampingan + security tiap proses (security-gate-bs.css .sg-times):
         Gate in = pencatat jam tiba (gate_arrive_guard), Pemeriksaan = petugas security gate in, Keluar = petugas gate out --}}
    @php
        $guardsOf = fn($list) => collect($list ?: [])->map(fn($p) => (array) $p)->filter(fn($p) => !empty($p['nama']) || !empty($p['karid']))->values();
        $timeCells = [
            ['Gate in', 'truck', $actualAt, $s->arrive_guard ? $guardsOf([$s->arrive_guard]) : ($s->arrive_guard_nrk ? $guardsOf([['karid' => $s->arrive_guard_nrk]]) : collect()), 'Pencatat jam tiba', null,
                $s->arrive_at ? 'Belum diisi' : 'Tidak tercatat (data lama)'],
            ['Pemeriksaan', 'check', $s->arrived_at, $guardsOf($s->in_guards ?? []), 'Petugas pemeriksaan', null, 'Belum diisi'],
            ['Keluar MIF', 'logout', $s->departed_at, $guardsOf($s->out_guards ?? []), 'Petugas gate out', $stay, 'Belum diisi'],
        ];
    @endphp
    <div class="sg-times">
        @foreach ($timeCells as [$tLabel, $tIcon, $tAt, $tGuards, $tWho, $tExtra, $tNone])
            <div class="sg-time {{ $tAt ? '' : 'is-pending' }}">
                <span class="sg-time__label">@include('menu.exim-export.security.partials.icon', ['name' => $tIcon]){{ $tLabel }}</span>
                <span class="sg-time__value">{{ $tAt ? $tAt->format('H:i') : '--:--' }}</span>
                <span class="sg-time__sub">{{ $tAt ? $tAt->isoFormat('ddd, D MMM YYYY') : 'Belum keluar' }}{{ $tExtra ? ' · ' . $tExtra : '' }}</span>
                @if ($loop->first && $deltaText)
                    <span class="sg-time__delta {{ $deltaClass }}">@include('menu.exim-export.security.partials.icon', ['name' => 'clock']){{ $deltaText }}</span>
                @endif
                @if ($tAt)
                    <div class="sg-time__who">
                        <span class="sg-time__whotitle">{{ $tWho }}</span>
                        @forelse ($tGuards as $g)
                            <span class="sg-time__guard" title="{{ !empty($g['karid']) ? 'NRK ' . $g['karid'] : '' }}{{ !empty($g['depnm']) ? ' · ' . $g['depnm'] : '' }}">
                                @include('menu.exim-export.security.partials.person-avatar', ['nama' => $g['nama'] ?? '', 'foto' => !empty($g['karid']) && ($g['src'] ?? 'hrd') !== 'hl' ? ($s->people_foto[$g['karid']] ?? null) : null])
                                <span>{{ ($g['nama'] ?? null) ?: 'NRK ' . $g['karid'] }}</span>
                            </span>
                        @empty
                            <span class="sg-time__none">{{ $tNone }}</span>
                        @endforelse
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <section class="sg-section">
        <div class="sg-section__head">
            <h2 class="sg-section__title">Ringkasan</h2>
            @if ($ready)
                <span class="sg-section__actions">
                    <a class="sg-btn sg-btn--sm" href="{{ route('security.gate.index', array_filter(['filter' => $filter, 'q' => $q, 'cont' => $s->contpk, 'edit' => 1])) }}">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'edit']) Edit data
                    </a>
                </span>
            @endif
        </div>
        @if ($s->edited_at)
            <p class="sg-edited">Terakhir diubah {{ $s->edited_at->isoFormat('D MMM YYYY, HH:mm') }}{{ $s->editor ? ' oleh ' . $s->editor : '' }}</p>
        @endif
        <dl class="sg-info sg-info--grid">
            <div><dt>Jenis</dt><dd><span class="badge rounded-pill sg-kind {{ $s->is_lcl ? 'sg-kind--lcl' : '' }}">{{ $s->is_lcl ? 'LCL' : 'Container' }}</span> {{ $s->is_lcl ? '' : $s->type_label }}</dd></div>
            @if (!$s->is_lcl || $s->contno_fmt)
                <div><dt>No. container</dt><dd class="sg-mono">{{ $s->contno_fmt ?: '-' }}</dd></div>
            @endif
            <div><dt>No. seal</dt><dd class="sg-mono">{{ $s->noseal ?: '-' }}</dd></div>
            <div><dt>Shipment</dt><dd class="sg-mono">{{ $s->idship }}</dd></div>
            <div><dt>Buyer</dt><dd>{{ $s->buyer ?: '-' }}</dd></div>
            <div><dt>Pelat truk</dt><dd class="sg-mono">{{ $s->nopol ?: '-' }}</dd></div>
            @if ($ready)
                <div><dt>Angkutan</dt><dd>{{ ($s->gate_transporter ?: $s->fwdnm) ?: '-' }}</dd></div>
                <div><dt>Ekspedisi</dt><dd>{{ ($s->ekspedisinm ?? null) ?: '-' }}</dd></div>
                <div><dt>Unit pemuat</dt><dd>{{ $s->gate_unit ?: '-' }}</dd></div>
                @if ($truckTypeReady ?? false)
                    <div><dt>Jenis truk</dt><dd>{{ ($s->gate_truck_type ?? null) ?: '-' }}</dd></div>
                @endif
            @endif
            <div><dt>Driver</dt><dd>{{ ($s->gate_driver ?? null) ?: '-' }}{{ ($s->gate_driver_hp ?? null) ? ' · ' . $s->gate_driver_hp : '' }}</dd></div>
            @if ($ready)
                <div>
                    <dt>SIM</dt>
                    <dd>
                        <span class="sg-mono">{{ $s->gate_sim_no ?: '-' }}</span>
                        @if ($s->gate_sim_exp)
                            · s/d {{ \Carbon\Carbon::parse($s->gate_sim_exp)->isoFormat('D MMM YYYY') }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Bukti</dt>
                    @php $sides = count(array_filter(array_intersect_key($s->cont_photos, $contSlots))); @endphp
                    <dd>Container {{ $s->cont_photos['lama'] && !$sides ? count($s->cont_photos['lama']) . ' foto' : $sides . '/' . count($contSlots) . ' sisi' }} · Video {{ $s->gate_video ? '✓' : '–' }}</dd>
                </div>
                <div class="is-wide">
                    <dt>Identitas driver</dt>
                    <dd data-gallery>
                        @if ($s->gate_foto_id)
                            <a class="sg-thumb sg-thumb--id" href="{{ $media($s->gate_foto_id) }}" target="_blank" rel="noopener" data-lightbox><img src="{{ $media($s->gate_foto_id) }}" alt="Foto identitas driver" loading="lazy"></a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
            @endif
        </dl>
        @include('menu.exim-export.security.partials.op-po')
        <div class="sg-docs">
            <span class="sg-label">Dokumen</span>
            <div class="sg-row">
                <a class="sg-btn sg-btn--sm" href="{{ route('security.gate.doc', [$s->contpk, 'checklist']) }}">Checklist pemeriksaan</a>
                @unless ($rejected)
                    <a class="sg-btn sg-btn--sm" href="{{ route('security.gate.doc', [$s->contpk, 'stuffing']) }}">Berita acara stuffing</a>
                    <a class="sg-btn sg-btn--sm" href="{{ route('security.gate.doc', [$s->contpk, 'pengiriman']) }}">Dokumen pengiriman</a>
                @endunless
            </div>
        </div>
    </section>


    @if ($s->answers)
        <section class="sg-section">
            <h2 class="sg-section__title">Hasil pemeriksaan</h2>
            <div class="sg-result {{ $rejected ? 'sg-result--fail' : 'sg-result--ok' }}">
                @include('menu.exim-export.security.partials.icon', ['name' => $rejected ? 'warn' : 'check'])
                <span>{{ $rejected ? 'Tidak lulus' : 'Lulus untuk pemuatan barang' }}</span>
                <span class="sg-result__meta">{{ count($s->answers) }} item · {{ count($s->issues) ?: 'tanpa' }} temuan</span>
            </div>
            @if (!empty($s->gate_check_note))
                <div class="sg-check-note"><strong>Catatan pemeriksaan</strong><p>{{ $s->gate_check_note }}</p></div>
            @endif
            @if ($s->issues)
                <ul class="sg-findings">
                    @foreach ($s->issues as $code)
                        <li>
                            <span class="sg-findings__where">{{ $items[$code][2] }}{{ $items[$code][3] ? ' · ' . $items[$code][3] : '' }}</span>
                            <span>{{ $items[$code][0] }} <strong>{{ $answerText[$s->answers[$code]['v']] }}</strong></span>
                            @if (!empty($s->answers[$code]['n']))
                                <span class="sg-findings__note">“{{ $s->answers[$code]['n'] }}”</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <details class="sg-details">
                <summary>Lihat semua jawaban</summary>
                <ul class="sg-answers">
                    @foreach ($items as $code => [$question, $expect])
                        @php $v = $s->answers[$code]['v'] ?? null; @endphp
                        <li class="{{ $v && $v !== $expect ? 'is-issue' : '' }}">
                            <span>{{ $question }}</span>
                            <strong>{{ $v ? $answerText[$v] : '–' }}</strong>
                        </li>
                    @endforeach
                </ul>
            </details>
        </section>
    @endif

    @if ($ready && ($s->fotos || $s->gate_video))
        <section class="sg-section">
            <h2 class="sg-section__title">Foto &amp; video container</h2>
            <div class="sg-orow__pics sg-orow__pics--labeled" data-gallery>
                @foreach ($contSlots as $slot => [$label])
                    @if ($s->cont_photos[$slot])
                        <a class="sg-thumb" href="{{ $media($s->cont_photos[$slot]) }}" target="_blank" rel="noopener" data-lightbox>
                            <img src="{{ $media($s->cont_photos[$slot]) }}" alt="{{ $label }}" loading="lazy">
                            <span class="sg-thumb__label">{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
                @foreach ($s->cont_photos['lama'] as $f)
                    <a class="sg-thumb" href="{{ $media($f) }}" target="_blank" rel="noopener" data-lightbox><img src="{{ $media($f) }}" alt="Foto container {{ $loop->iteration }}" loading="lazy"></a>
                @endforeach
            </div>
            @if ($s->gate_video)
                <video class="sg-orow__player" src="{{ $media($s->gate_video) }}" controls preload="metadata"></video>
            @endif
        </section>
    @endif
    </div>

    {{-- tab 2: muat -- lokasi stuffing (factory & pintu), data muat, lalu centang carton (paling bawah, setelah blok tab di bawah) --}}
    @if (!$rejected && !empty($s->stuffing))
        @include('menu.exim-export.security.partials.door')
    @endif

    @if ($s->departed_at)
    {{-- tab Muat / Seal / Gate out (baca saja), juga dipakai mode edit (form.blade.php) --}}
    @include('menu.exim-export.security.partials.process-view', ['editMedia' => false])
    @elseif ($canOut)
        <form id="outForm" class="sg-out" novalidate data-url="{{ route('security.gate.out', $s->contpk) }}" data-stuffing-url="{{ route('security.gate.stuffing', $s->contpk) }}" data-seal-url="{{ route('security.gate.seal', $s->contpk) }}" data-rejected="{{ $rejected ? 1 : 0 }}">
            {{-- tab Muat / Seal / Gate out (isian), juga dipakai mode edit (form.blade.php) --}}
            @include('menu.exim-export.security.partials.process-input')
        </form>
    @else
        {{-- struktur database belum lengkap: catat keluar tidak tersedia --}}
        @if ($rejected)
            <div class="sg-panel" id="panel-load" data-panel="load" role="tabpanel">
                <p class="sg-hint" style="margin:0">Container tidak lulus pemeriksaan, tidak ada pemuatan.</p>
            </div>
        @else
            <div class="sg-panel" id="panel-seal" data-panel="seal" role="tabpanel">
                <p class="sg-hint" style="margin:0">Data seal belum bisa dipakai. Hubungi IT.</p>
            </div>
        @endif
        <div class="sg-panel" id="panel-out" data-panel="out" role="tabpanel">
            <p class="sg-hint" style="margin:0">Truk belum keluar. Catat keluar belum bisa dipakai.</p>
        </div>
    @endif

    {{-- tab Muat: centang carton masuk container (data di Packing List) paling bawah; di luar form catat keluar --}}
    @if (!$rejected)
        @include('menu.exim-export.security.partials.cartons', ['panel' => 'load'])
    @endif
</div>
@if ($canOut)
    {{-- tombol per tab, dipindah JS (index.blade.php, doneStepper) ke navigasi tab: Muat & Seal = Simpan draft di kiri
         tombol berikutnya, Gate out = Catat keluar --}}
    <div hidden>
        @if ($withStuffing)
            <button type="button" class="sg-btn" id="btnStuffSave" data-tab-action="load"><span>Simpan draft</span></button>
        @endif
        @if (!$rejected && $signReady)
            <button type="button" class="sg-btn" id="btnSealSave" data-tab-action="seal"><span>Simpan draft</span></button>
        @endif
        <button type="button" class="sg-btn sg-btn--primary" id="btnOut" data-tab-action="out" {{ $outLocked ? 'disabled' : '' }}>@include('menu.exim-export.security.partials.icon', ['name' => 'truck'])<span>Catat keluar</span></button>
    </div>
@else
    <div class="sg-bottombar">
        <a class="sg-btn sg-btn--primary sg-btn--lg sg-btn--block" href="{{ route('security.gate.index', array_filter(['filter' => request('saved') || request('out') ? 'today' : $filter, 'q' => $q])) }}">Kembali ke daftar</a>
    </div>
@endif
