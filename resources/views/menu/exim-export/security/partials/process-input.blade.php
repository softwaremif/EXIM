{{-- Tab Muat / Seal / Gate out sebagai isian (data muat, seal, dokumentasi, tanda tangan, petugas gate out).
     Dipakai di dalam form catat keluar (done.blade.php, #outForm) dan mode edit (form.blade.php, #gateForm).
     $editing: mode edit -- petugas gate out tidak tampil sebelum truk keluar (diisi saat Catat keluar). --}}
@php
    $rejected = $rejected ?? ($s->gate_result !== null && (int) $s->gate_result === 0);
    $withStuffing = $withStuffing ?? ($stuffReady && !$rejected);
    $withOutMedia = $withOutMedia ?? ($outReady && !$rejected);
    $exitKinds = $exitKinds ?? array_intersect_key($outKinds, array_flip($outExitKinds));
    $loadKinds = $loadKinds ?? array_diff_key($outKinds, $exitKinds);
    $editing = $editing ?? false;
@endphp
    {{-- tab 2: muat (berita acara stuffing & dokumen pengiriman) --}}
    <div class="sg-panel" id="panel-load" data-panel="load" role="tabpanel">
    @if ($withStuffing)
        @include('menu.exim-export.security.partials.stuffing')
    @elseif (!$rejected)
        <div class="sg-alert sg-alert--warn" role="status">
            @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
            <div><strong>Data muat & catat keluar belum bisa dipakai</strong>Kolom data muat (berita acara stuffing & dokumen pengiriman) belum ada di database. Hubungi IT.</div>
        </div>
    @endif

    @if ($rejected)
        <p class="sg-hint" style="margin:0">Container tidak lulus pemeriksaan, truk keluar tanpa pemuatan. Isi tanda tangan, lalu catat keluar di tab Gate out.</p>
    @else
    </div>

    {{-- tab 3: seal (selesai stuffing, dokumentasi, tanda tangan); container ditolak: tanda tangan di tab Ditolak --}}
    <div class="sg-panel" id="panel-seal" data-panel="seal" role="tabpanel">
        <section class="sg-section">
            <h2 class="sg-section__title">Selesai stuffing</h2>
            <p class="sg-hint" style="margin:0">Isi setelah pemuatan selesai dan seal terpasang. Bisa disimpan bertahap dengan tombol Simpan draft.</p>
            @include('menu.exim-export.security.partials.seal-no')
            @include('menu.exim-export.security.partials.seal-check')
            @include('menu.exim-export.security.partials.seal-people')
        </section>

        @if ($withOutMedia)
            @include('menu.exim-export.security.partials.out-media', ['kinds' => $loadKinds, 'video' => true, 'field' => 'out_media',
                'title' => 'Dokumentasi stuffing & seal', 'intro' => 'Ambil berurutan: selesai stuffing (pintu dibuka), pintu ditutup, lalu seal terpasang. Foto & video langsung tersimpan.'])
        @else
            <div class="sg-alert sg-alert--warn" role="status">
                @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
                <div><strong>Catat keluar belum bisa dipakai</strong>Kolom dokumentasi keluar (gate_out_media) belum ada di database. Hubungi IT.</div>
            </div>
        @endif

        @if ($withStuffing)
            {{-- jam tutup container tidak diinput: waktu foto seal terpasang terakhir (GateController::upload) --}}
            <section class="sg-section" id="sec-close">
                <h2 class="sg-section__title">Jam tutup container</h2>
                <div class="sg-field" data-field="gate_close_at">
                    <span class="sg-readonly {{ $s->gate_close_at ? '' : 'is-empty' }}" data-close-at>{{ $s->gate_close_at ? \Carbon\Carbon::parse($s->gate_close_at)->isoFormat('HH:mm, D MMM YYYY') : 'Belum ada foto seal terpasang' }}</span>
                    <span class="sg-hint">Otomatis dari waktu foto Seal terpasang diunggah.</span>
                </div>
            </section>
        @endif
    @endif

    <section class="sg-section">
        <h2 class="sg-section__title">Tanda tangan</h2>
        @if ($signReady)
            <p class="sg-hint" style="margin:0">Masing-masing tanda tangan langsung di layar dengan jari atau stylus.</p>
            @include('menu.exim-export.security.partials.signatures')
        @else
            <div class="sg-alert sg-alert--warn" role="status">
                @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
                <div><strong>Catat keluar belum bisa dipakai</strong>Kolom tanda tangan (gate_signs) belum ada di database. Hubungi IT.</div>
            </div>
        @endif
    </section>
    </div>

    {{-- tab 4: gate out (foto container keluar = jam keluar factory) --}}
    <div class="sg-panel" id="panel-out" data-panel="out" role="tabpanel">
    @include('menu.exim-export.security.partials.review')
    @if ($s->departed_at)
        <div class="sg-exit-at">
            @include('menu.exim-export.security.partials.icon', ['name' => 'clock'])
            <span>Keluar factory <strong>{{ $s->departed_at->isoFormat('HH:mm, D MMM YYYY') }}</strong></span>
        </div>
    @endif
    @if ($rejected)
        <section class="sg-section">
            <h2 class="sg-section__title">Keluar factory</h2>
            <p class="sg-hint" style="margin:0">Truk keluar tanpa pemuatan. Jam keluar diambil saat tombol Catat keluar ditekan.</p>
        </section>
    @elseif ($withOutMedia)
        @include('menu.exim-export.security.partials.out-media', ['kinds' => $exitKinds, 'video' => false, 'field' => 'out_exit_media',
            'title' => 'Container keluar', 'intro' => 'Foto truk & container di gerbang saat keluar. Jam keluar factory tersimpan otomatis dari foto ini.'])
    @endif
    {{-- petugas security yang mencatat keluar (scan ID card / cari nama), wajib saat Catat keluar; mode edit: setelah keluar saja --}}
    @if (($outGuardsReady ?? false) && (!$editing || $s->departed_at))
        <section class="sg-section">
            <h2 class="sg-section__title">Petugas security gate out</h2>
            @include('menu.exim-export.security.partials.people-list', ['name' => 'gate_out_guards', 'label' => 'Petugas security', 'max' => $maxGuards, 'people' => $s->out_guards ?? [], 'required' => true])
        </section>
    @endif
    </div>
