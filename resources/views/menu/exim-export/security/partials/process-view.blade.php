{{-- Tab Muat / Seal / Gate out dalam bentuk tampilan (baca saja) dari data yang tersimpan.
     Dipakai halaman container yang sudah keluar (done.blade.php) dan mode edit (form.blade.php).
     $editMedia = true: foto & video muat / seal / keluar tetap bisa diganti (out-media, langsung tersimpan),
     data lain hanya tampil. --}}
@php
    $media = $media ?? fn($f) => $f ? asset('public/upload/gate/' . $s->contpk . '/' . $f) : null;
    $rejected = $rejected ?? ($s->gate_result !== null && (int) $s->gate_result === 0);
    $withStuffing = $withStuffing ?? ($stuffReady && !$rejected);
    $withOutMedia = $withOutMedia ?? ($outReady && !$rejected);
    $exitKinds = $exitKinds ?? array_intersect_key($outKinds, array_flip($outExitKinds));
    $loadKinds = $loadKinds ?? array_diff_key($outKinds, $exitKinds);
    $editMedia = $editMedia ?? false;
    if (!isset($stay) && $s->departed_at) {
        $mins = ($s->arrive_at ?: $s->arrived_at)->diffInMinutes($s->departed_at);
        $stay = ($mins >= 60 ? intdiv($mins, 60) . ' jam ' : '') . ($mins % 60) . ' menit di area';
    }
@endphp
    <div class="sg-panel" id="panel-load" data-panel="load" role="tabpanel">
    @if ($rejected)
        <p class="sg-hint" style="margin:0">Container tidak lulus pemeriksaan, {{ $s->departed_at ? 'truk keluar tanpa pemuatan' : 'tidak ada pemuatan' }}.</p>
    @endif

    @if ($withStuffing)
        @include('menu.exim-export.security.partials.stuffing-view')
    @endif
    @unless ($rejected)
    </div>

    {{-- tab 3: seal (selesai stuffing, dokumentasi, tanda tangan); container ditolak: tanda tangan di tab Ditolak --}}
    <div class="sg-panel" id="panel-seal" data-panel="seal" role="tabpanel">
    @endunless

    @if (array_filter($s->seal_people))
        <section class="sg-section">
            <h2 class="sg-section__title">Selesai stuffing</h2>
            <div class="sg-row">
                @foreach ($sealSteps as $step => [$label])
                    <span class="sg-badge {{ in_array($step, $s->seal_steps, true) ? 'sg-badge--arrived' : '' }}">
                        @include('menu.exim-export.security.partials.icon', ['name' => in_array($step, $s->seal_steps, true) ? 'check' : 'warn']){{ $label }}
                    </span>
                @endforeach
            </div>
            <dl class="sg-card__meta" style="margin:0">
                @foreach ($sealRoles as $col => $label)
                    @php $p = $s->seal_people[$col] ?? null; @endphp
                    <dt>{{ $label }}</dt>
                    <dd>
                        {{ $p->nama ?? '-' }}
                        @if ($p && $p->karid)
                            <span class="sg-person__sub">NRK <span class="sg-mono">{{ $p->karid }}</span>{{ $p->depnm ? ' · ' . $p->depnm : '' }}</span>
                        @endif
                    </dd>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($withOutMedia && $editMedia)
        @include('menu.exim-export.security.partials.out-media', ['kinds' => $loadKinds, 'video' => true, 'field' => 'out_media',
            'title' => 'Dokumentasi stuffing & seal', 'intro' => 'Foto & video bisa diganti, langsung tersimpan saat diambil.'])
    @elseif ($withOutMedia)
        @include('menu.exim-export.security.partials.out-media-view', ['kinds' => $loadKinds, 'video' => true, 'title' => 'Dokumentasi stuffing & seal'])
    @endif

    @if ($withStuffing && !$rejected)
        <section class="sg-section">
            <h2 class="sg-section__title">Jam tutup container</h2>
            <p class="sg-readonly {{ $s->gate_close_at ? '' : 'is-empty' }}" style="margin:0">{{ $s->gate_close_at ? \Carbon\Carbon::parse($s->gate_close_at)->isoFormat('HH:mm · D MMM YYYY') : '-' }}</p>
        </section>
    @endif

    @if ($s->signs)
        <section class="sg-section">
            <h2 class="sg-section__title">Tanda tangan</h2>
            <div class="sg-signs sg-signs--view">
                @foreach ($signers as $key => $label)
                    <figure>
                        @if (!empty($s->signs[$key]))
                            <img src="{{ $media($s->signs[$key]) }}" alt="Tanda tangan {{ $label }}" loading="lazy">
                        @else
                            <span class="sg-signs__empty">Tidak ada</span>
                        @endif
                        <figcaption>{{ $label }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif
    </div>

    {{-- tab 4: gate out --}}
    <div class="sg-panel" id="panel-out" data-panel="out" role="tabpanel">
    @if ($s->departed_at)
        <div class="sg-exit-at">
            @include('menu.exim-export.security.partials.icon', ['name' => 'clock'])
            <span>Keluar factory <strong>{{ $s->departed_at->isoFormat('HH:mm, D MMM YYYY') }}</strong>
                <small>{{ $stay }}</small></span>
        </div>
    @else
        <p class="sg-hint" style="margin:0">Truk belum keluar. Catat keluar di halaman container, tab Gate out.</p>
    @endif
    @if ($withOutMedia && $editMedia)
        @include('menu.exim-export.security.partials.out-media', ['kinds' => $exitKinds, 'video' => false, 'field' => 'out_exit_media',
            'title' => 'Foto container keluar', 'intro' => 'Foto bisa diganti, langsung tersimpan saat diambil.'])
    @elseif ($withOutMedia)
        @include('menu.exim-export.security.partials.out-media-view', ['kinds' => $exitKinds, 'video' => false, 'title' => 'Foto container keluar'])
    @endif
    @if (($outGuardsReady ?? false) && $s->out_guards)
        <section class="sg-section">
            <h2 class="sg-section__title">Petugas security gate out</h2>
            <ol class="sg-people__view">
                @foreach ($s->out_guards as $p)
                    <li>{{ $p['nama'] }} <span class="sg-person__sub">{{ \App\Http\Controllers\Security\GateController::personMeta($p) }}</span></li>
                @endforeach
            </ol>
        </section>
    @endif
    </div>
