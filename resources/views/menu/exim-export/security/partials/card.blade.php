@php
    $isSelected = $selected && $selected->contpk == $c->contpk;
    // truk LCL dipakai beberapa SP: satu kartu, info SP digabung (lihat GateController::groupTrips)
    $sps = $c->members->count() > 1 ? $c->members : collect([$c]);
    $join = fn($field) => $sps->pluck($field)->map(fn($v) => trim((string) $v))->filter()->unique()->implode(', ');
    $etaText = 'ECA belum diisi';
    $action = 'Gate in';
    // jam Gate in / Periksa / Keluar dalam satu blok (.sg-cardtimes). Gate in = jam Catat jam tiba (gate_arrive_at);
    // data lama tanpa jam tiba: jam Simpan pemeriksaan (actcontdate). Periksa = actcontdate. Keluar = gate out.
    $times = null;
    if (($c->arrived_at || !empty($c->arrive_at)) && $c->status !== 'cancelled') {
        $inAt = !empty($c->arrive_at) ? $c->arrive_at : $c->arrived_at;
        $outAt = $c->status === 'departed' && empty($c->assumed_out) ? $c->departed_at : null;
        $stay = null;
        if ($outAt) {
            $mins = (int) $inAt->diffInMinutes($outAt);
            // lama di area: hari + jam (>= 1 hari), jam + menit, atau menit
            $stay = $mins >= 1440 ? intdiv($mins, 1440) . ' hr ' . intdiv($mins % 1440, 60) . ' j'
                : ($mins >= 60 ? intdiv($mins, 60) . ' j ' . ($mins % 60) . ' mnt' : $mins . ' mnt');
        }
        $sameDay = fn($at) => $at && $at->isSameDay($inAt) ? null : ($at ? $at->isoFormat('D MMM') : null);
        $times = [
            ['Gate in', $inAt->format('H:i'), $inAt->isoFormat('D MMM'), 'done'],
            $c->arrived_at ? ['Periksa', $c->arrived_at->format('H:i'), $sameDay($c->arrived_at) ?: 'hari sama', 'done']
                : ['Periksa', '--:--', 'belum disimpan', 'wait'],
            $outAt ? ['Keluar', $outAt->format('H:i'), ($sameDay($outAt) ?: 'hari sama') . ' · ' . $stay . ' di area', 'done']
                : (!empty($c->assumed_out) ? ['Keluar', '—', 'dianggap keluar', 'assumed'] : ['Keluar', '--:--', 'belum keluar', 'wait']),
        ];
    }
    // truk / container terlanjur masuk tapi barang belum ready: tombol Batalkan di sebelah Edit (partials/cancel, cancelTruck)
    // "dianggap keluar" (markAssumedOut: tiba > ASSUMED_OUT_DAYS tanpa gate out) belum benar-benar keluar: tetap bisa dibatalkan
    // sudah gate out tapi keluar kosong (batal muat: tidak ada carton dimuat / dicentang, attachStuffProgress) juga bisa dibatalkan
    // "dianggap keluar" hanya kalau belum ada carton yang selesai dimuat; truk lama tanpa carton (total 0) tidak ditawari
    $noneLoaded = !empty($c->stuff) && (int) $c->stuff->total > 0 && (int) $c->stuff->done === 0;
    $emptyOut = !empty($c->gate_out_at) && $noneLoaded && (int) $c->stuff->scanned === 0;
    $canCancel = ($cancelReady ?? false) && $ready && ($c->arrived_at || !empty($c->gate_arrive_at ?? null))
        && (empty($c->gate_out_at) || $emptyOut)
        && (!in_array($c->status, ['departed', 'rejected', 'cancelled'], true)
            || ($c->status === 'departed' && ($emptyOut || (!empty($c->assumed_out) && $noneLoaded))));
    // truk / container dibatalkan (cancelTruck): kartu hanya dilihat, tidak bisa dibuka / diproses
    $isCancelled = $c->status === 'cancelled';
    if ($isCancelled) {
        $etaText = 'Dibatalkan ' . $c->cancelled_at->format('H:i') . ' · ' . $c->cancelled_at->isoFormat('D MMM');
        $action = '';
    } elseif ($c->status === 'departed' && !empty($c->assumed_out)) {
        // tiba sebelum assumedOutCutoff() (sebelum ASSUMED_OUT_BEFORE / > 7 hari lalu), tidak tercatat gate out (GateController::markAssumedOut)
        $etaText = null;   // tampil di blok jam (Keluar: dianggap keluar)
        $action = 'Lihat data';
    } elseif ($c->status === 'departed') {
        $etaText = null;   // jam keluar tampil di blok jam
        $action = 'Lihat data';
    } elseif ($c->arrived_at) {
        $etaText = null;
        $action = 'Catat keluar';
    } elseif (!empty($c->arrive_at)) {
        // jam tiba sudah dicatat (tombol Catat jam tiba), pemeriksaan belum disimpan
        $etaText = null;
        $action = 'Lengkapi data';
    } elseif ($c->eta) {
        if ($c->eta_days < 0) {
            $etaText = 'Lewat ' . abs($c->eta_days) . ' hari · ECA ' . $c->eta->isoFormat('D MMM');
        } elseif ($c->eta_days === 0) {
            $etaText = 'ECA hari ini';
        } elseif ($c->eta_days === 1) {
            $etaText = 'ECA besok · ' . $c->eta->isoFormat('D MMM');
        } else {
            $etaText = 'ECA ' . $c->eta->isoFormat('ddd, D MMM');
        }
    }
@endphp
{{-- Kartu daftar (Bootstrap 5.3 card + utilities, gaya tambahan di security-gate-bs.css).
     Seluruh card bisa diketuk: link utama melebar lewat ::after; tombol Batalkan / Edit di atasnya (z-index).
     Kelas sg-card / sg-card__link / sg-card__no / sg-card__actions / is-selected / is-opening dipakai skrip index. --}}
@php
    $doorText = !empty($c->door) ? 'MIF ' . $c->door->mif . ' · ' . \App\Http\Controllers\Security\GateController::doorLabel((int) $c->door->mif, (int) $c->door->pintu) : null;
    $mifReady = \App\Http\Controllers\Security\GateController::arriveMifReady();
    $mifRoute = $mifReady ? \App\Http\Controllers\Security\GateController::mifRoute($c) : null;
    $notThisPos = $mifRoute && ($posMif ?? null) !== null && (int) $posMif !== (int) $c->mif_tiba && !$c->arrived_at && empty($c->arrive_at);
    $info = array_filter([
        ['Shipment', $join('idship'), 'mono'],
        ['Buyer', $join('buyer'), ''],
        ['Forwarder', $join('fwdnm'), ''],
        ['Ekspedisi', $join('ekspedisinm'), ''],
        ['PIC EXIM', $join('pic'), ''],
        $c->is_lcl ? ($c->contno_fmt ? ['No. container', $c->contno_fmt, 'mono'] : null) : ($c->nopol ? ['Pelat truk', $c->nopol, 'mono'] : null),
    ]);
    $etaTone = $isCancelled ? 'danger' : ($c->status === 'late' ? 'warn' : ($c->status === 'departed' ? 'ok' : ''));
@endphp
<article class="card sg-card {{ $isSelected ? 'is-selected' : '' }} {{ $isCancelled ? 'is-cancelled' : '' }}">
    @if ($isCancelled)
        <span class="sg-card__mark" aria-hidden="true">DIBATALKAN</span>
    @endif
    <div class="card-body">
        {{-- judul: no. container (LCL: pelat truk) + status --}}
        <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="min-w-0">
                @if ($isCancelled)
                    <p class="sg-card__no">{{ $c->ident ?: '#' . $c->contpk }}</p>
                @else
                    <a class="sg-card__link" href="{{ route('security.gate.index', array_filter(['filter' => $filter, 'keluar' => $keluar ?? '', 'q' => $q, 'cont' => $c->contpk])) }}">
                        @if ($c->ident)
                            <p class="sg-card__no">{{ $c->ident }}</p>
                        @else
                            <p class="sg-card__no is-empty">{{ $c->is_lcl ? 'Pelat truk belum diisi EXIM' : 'No. container belum diisi' }}</p>
                        @endif
                    </a>
                @endif
                <div class="sg-card__type">
                    <span class="badge rounded-pill sg-kind {{ $c->is_lcl ? 'sg-kind--lcl' : '' }}">{{ $c->is_lcl ? 'LCL' : 'Container' }}</span>
                    <span>{{ $c->is_lcl ? 'Truk' : $c->type_label }} · Export{{ $sps->count() > 1 ? ' · ' . $sps->count() . ' SP' : '' }}</span>
                </div>
            </div>
            <div class="sg-card__badges">
                @include('menu.exim-export.security.partials.badge', ['status' => $c->status])
            </div>
        </div>

        {{-- posisi sekarang: pintu stuffing / rute MIF pilihan EXIM (cont.mif_tiba) --}}
        @if ($doorText || $mifReady)
            <div class="sg-card__where">
                @if ($doorText)
                    <span class="sg-where sg-where--door" title="Pintu stuffing sekarang">@include('menu.exim-export.security.partials.icon', ['name' => 'dock']){{ $doorText }}</span>
                @endif
                @if ($mifReady)
                    @if ($mifRoute)
                        <span class="sg-where" title="Lokasi tiba pilihan EXIM">@include('menu.exim-export.security.partials.icon', ['name' => 'pin']){{ $mifRoute }}</span>
                        @if ($notThisPos)
                            <span class="sg-where sg-where--warn" title="Dijadwalkan EXIM tiba di MIF {{ $c->mif_tiba }}, bukan pos MIF {{ $posMif }}">@include('menu.exim-export.security.partials.icon', ['name' => 'warn'])Bukan pos ini</span>
                        @endif
                    @else
                        <span class="sg-where sg-where--muted">@include('menu.exim-export.security.partials.icon', ['name' => 'pin'])Lokasi belum dipilih EXIM</span>
                    @endif
                @endif
            </div>
        @endif

        {{-- data shipment: label kecil di atas nilai, 2 kolom --}}
        <dl class="row row-cols-2 g-0 sg-info">
            @foreach ($info as [$label, $val, $cls])
                <div class="col">
                    <dt>{{ $label }}</dt>
                    <dd class="text-truncate {{ $cls === 'mono' ? 'sg-mono' : '' }} {{ filled($val) ? '' : 'is-empty' }}" title="{{ $val }}">{{ filled($val) ? $val : '-' }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($isCancelled)
            {{-- isian form Batalkan (partials/cancel): jam keluar, petugas security, alasan; + pencatat (GateController::attachCancelInfo) --}}
            @php $cx = $c->cancel ?? null; @endphp
            <dl class="sg-cancelinfo">
                <div><dt>Jam keluar</dt><dd>{{ $c->cancelled_at->isoFormat('HH:mm, D MMM YYYY') }}</dd></div>
                <div><dt>Alasan</dt><dd>{{ $c->gate_cancel_reason ?: '-' }}</dd></div>
                @if ($cx && $cx->guards)
                    <div><dt>Petugas</dt><dd>{{ collect($cx->guards)->map(fn($g) => $g['nama'] . (!empty($g['depnm']) ? ' (' . $g['depnm'] . ')' : ''))->implode(', ') }}</dd></div>
                @endif
                @if ($cx && ($cx->user || $cx->created))
                    <div><dt>Dicatat</dt><dd class="text-body-secondary">{{ $cx->user ?: '-' }}{{ $cx->created ? ' · ' . $cx->created->isoFormat('HH:mm, D MMM YYYY') : '' }}</dd></div>
                @endif
            </dl>
        @endif

        {{-- satu blok jam: Gate in -> Periksa -> Keluar (hijau = sudah, abu = belum) --}}
        @if ($times)
            <ol class="sg-cardtimes" aria-label="Jam proses">
                @foreach ($times as [$tLabel, $tTime, $tSub, $tState])
                    <li class="is-{{ $tState }}">
                        <span class="sg-cardtimes__label">@if ($tState === 'done')@include('menu.exim-export.security.partials.icon', ['name' => 'check'])@endif{{ $tLabel }}</span>
                        <b class="sg-cardtimes__time">{{ $tTime }}</b>
                        <span class="sg-cardtimes__sub">{{ $tSub }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        {{-- tahap proses (GateController::stages): selesai = hijau + jam, sedang berjalan = disorot --}}
        @unless ($isCancelled)
            <ol class="sg-stages" aria-label="Tahap proses">
                @foreach (\App\Http\Controllers\Security\GateController::stages($c) as [$stLabel, $stState, $stInfo, $stPct, $stMiss])
                    {{-- persentase isian tahap; daftar yang belum diisi di tooltip --}}
                    <li class="is-{{ $stState }}" @if ($stState === 'current') aria-current="step" @endif
                        title="{{ $stLabel }} · data {{ $stPct }}%{{ $stMiss ? "\nBelum: " . implode(', ', $stMiss) : '' }}">
                        <span class="sg-stages__dot">@if ($stState === 'done')@include('menu.exim-export.security.partials.icon', ['name' => 'check'])@elseif ($stState === 'fail')@include('menu.exim-export.security.partials.icon', ['name' => 'close'])@endif</span>
                        <span class="sg-stages__label">{{ $stLabel }}</span>
                        <span class="sg-stages__pct {{ $stPct >= 100 ? 'is-full' : ($stPct > 0 ? 'is-part' : '') }}">{{ $stPct }}%</span>
                        <span class="sg-stages__info">{{ $stInfo ?? '' }}</span>
                    </li>
                @endforeach
            </ol>
        @endunless

        {{-- progress stuffing: carton masuk container (dicentang security) / total carton, lihat GateController::attachStuffProgress --}}
        @if (!empty($c->stuff) && !$isCancelled)
            @php $stuffTotal = max(1, $c->stuff->total); @endphp
            <div class="sg-card__stuff {{ $c->stuff->total && $c->stuff->done === $c->stuff->total ? 'is-done' : '' }}">
                <div class="d-flex justify-content-between align-items-baseline gap-2 flex-wrap">
                    <span class="sg-card__stuff-title">Stuffing <b>{{ $c->stuff->pct }}%</b></span>
                    @if ($c->stuff->total)
                        <span class="sg-card__stuff-sub"><b>{{ number_format($c->stuff->done, 0, ',', '.') }}</b> / {{ number_format($c->stuff->total, 0, ',', '.') }} carton masuk{{ $c->stuff->scanned ? ' · ' . $c->stuff->scanned . ' siap dicentang' : '' }}</span>
                    @else
                        <span class="sg-card__stuff-sub">Belum ada carton dari EXIM</span>
                    @endif
                </div>
                <div class="progress-stacked sg-stuffbar" role="progressbar" aria-label="Progress stuffing" aria-valuemin="0" aria-valuemax="{{ $c->stuff->total }}" aria-valuenow="{{ $c->stuff->done }}">
                    <div class="progress" style="width: {{ $c->stuff->done / $stuffTotal * 100 }}%"><div class="progress-bar sg-stuffbar__ok"></div></div>
                    <div class="progress" style="width: {{ $c->stuff->scanned / $stuffTotal * 100 }}%"><div class="progress-bar sg-stuffbar__scan"></div></div>
                </div>
                {{-- carton per MIF (pos pembuat carton, cadangan po.mif) --}}
                @if ($c->stuff->total && !empty($c->stuff->mifs))
                    <div class="sg-card__stuff-mifs">
                        @foreach ($c->stuff->mifs as $mifNo => $m)
                            <span class="{{ $m->done === $m->total ? 'is-done' : '' }}">{{ $mifNo === '-' ? 'Tanpa MIF' : 'MIF ' . $mifNo }} <b>{{ number_format($m->done, 0, ',', '.') }}</b> / {{ number_format($m->total, 0, ',', '.') }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="card-footer sg-card__foot">
        @if ($etaText)
            <span class="sg-card__eta {{ $etaTone ? 'is-' . $etaTone : '' }}">
                @include('menu.exim-export.security.partials.icon', ['name' => $isCancelled ? 'close' : ($c->status === 'departed' ? 'check' : 'clock')]){{ $etaText }}
            </span>
        @else
            <span></span>
        @endif
        <span class="sg-card__actions">
            @if ($canCancel)
                <button type="button" class="btn btn-sm btn-outline-danger sg-card__cancel" data-cancel-open
                    data-url="{{ route('security.gate.cancel', $c->contpk) }}" data-kind="{{ $c->is_lcl ? 'truk' : 'container' }}"
                    data-ident="{{ $c->ident }}" data-sps="{{ $sps->pluck('idship')->implode(', ') }}" data-multi="{{ $sps->count() > 1 ? 1 : 0 }}"
                    data-inat="{{ (!empty($c->arrive_at) ? $c->arrive_at : $c->arrived_at)->isoFormat('D MMM YYYY, HH:mm') }}">
                    @include('menu.exim-export.security.partials.icon', ['name' => 'close'])Batalkan
                </button>
            @endif
            @if ($c->arrived_at && $ready && !$isCancelled)
                <a class="btn btn-sm btn-outline-secondary sg-card__edit" href="{{ route('security.gate.index', array_filter(['filter' => $filter, 'keluar' => $keluar ?? '', 'q' => $q, 'cont' => $c->contpk, 'edit' => 1])) }}" aria-label="Edit data {{ $c->ident ?: 'container' }}">
                    @include('menu.exim-export.security.partials.icon', ['name' => 'edit'])Edit
                </a>
            @endif
            @if ($action !== '')
                <span class="sg-card__go">{{ $action }}@include('menu.exim-export.security.partials.icon', ['name' => 'next'])</span>
            @endif
        </span>
    </div>
</article>
