@php
    $isSelected = $selected && $selected->contpk == $c->contpk;
    // truk LCL dipakai beberapa SP: satu kartu, info SP digabung (lihat GateController::groupTrips)
    $sps = $c->members->count() > 1 ? $c->members : collect([$c]);
    $join = fn($field) => $sps->pluck($field)->map(fn($v) => trim((string) $v))->filter()->unique()->implode(', ');
    $etaText = 'ECA belum diisi';
    $action = 'Ketuk untuk gate in ›';
    // jam gate in & periksa tampil di rincian (di bawah Lokasi), bukan di kaki kartu
    $gateText = null;
    if ($c->arrived_at) {
        // gate in = jam Catat jam tiba (gate_arrive_at); data lama tanpa jam tiba: jam Simpan pemeriksaan (actcontdate)
        $gateText = !empty($c->arrive_at)
            ? $c->arrive_at->format('H:i') . ' · periksa ' . $c->arrived_at->format('H:i') . ' · ' . $c->arrive_at->isoFormat('D MMM')
            : $c->arrived_at->format('H:i') . ' · ' . $c->arrived_at->isoFormat('D MMM');
    } elseif (!empty($c->arrive_at)) {
        $gateText = $c->arrive_at->format('H:i') . ' · pemeriksaan belum disimpan';
    }
    // truk / container terlanjur masuk tapi barang belum ready: tombol Batalkan di sebelah Edit (partials/cancel, cancelTruck)
    $canCancel = ($cancelReady ?? false) && $ready && $c->arrived_at && !in_array($c->status, ['departed', 'rejected', 'cancelled'], true);
    // truk / container dibatalkan (cancelTruck): kartu hanya dilihat, tidak bisa dibuka / diproses
    $isCancelled = $c->status === 'cancelled';
    if ($isCancelled) {
        $etaText = 'Dibatalkan ' . $c->cancelled_at->format('H:i') . ' · ' . $c->cancelled_at->isoFormat('D MMM');
        $action = '';
    } elseif ($c->status === 'departed' && !empty($c->assumed_out)) {
        // tiba sebelum ASSUMED_OUT_BEFORE, tidak tercatat gate out (GateController::markAssumedOut)
        $etaText = 'Dianggap keluar · tiba ' . $c->arrived_at->isoFormat('D MMM YYYY');
        $action = 'Lihat data ›';
    } elseif ($c->status === 'departed') {
        $etaText = 'Keluar ' . $c->departed_at->format('H:i') . ' · ' . $c->departed_at->isoFormat('D MMM');
        $action = 'Lihat data ›';
    } elseif ($c->arrived_at) {
        $etaText = null;
        $action = 'Catat keluar ›';
    } elseif (!empty($c->arrive_at)) {
        // jam tiba sudah dicatat (tombol Catat jam tiba), pemeriksaan belum disimpan
        $etaText = null;
        $action = 'Lengkapi data ›';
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
{{-- seluruh card bisa diketuk (link utama melebar lewat ::after); tombol Edit di atasnya --}}
<div class="sg-card {{ $isSelected ? 'is-selected' : '' }} {{ $isCancelled ? 'is-cancelled' : '' }}">
    @if ($isCancelled)
        <span class="sg-card__mark" aria-hidden="true">DIBATALKAN</span>
    @endif
    <div class="sg-card__top">
        <div>
            {{-- acuan: no. container; LCL (tanpa container) pakai pelat nomor truk --}}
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
            <span class="sg-card__type">
                <span class="sg-kind {{ $c->is_lcl ? 'sg-kind--lcl' : '' }}">{{ $c->is_lcl ? 'LCL' : 'Container' }}</span>
                {{ $c->is_lcl ? 'Pelat truk' : $c->type_label }} · Export{{ $sps->count() > 1 ? ' · ' . $sps->count() . ' SP' : '' }}
            </span>
        </div>
        <span class="sg-card__badges">
            @include('menu.exim-export.security.partials.badge', ['status' => $c->status])
            @if (!empty($c->door))
                <span class="sg-door-tag">MIF {{ $c->door->mif }} · {{ \App\Http\Controllers\Security\GateController::doorLabel((int) $c->door->mif, (int) $c->door->pintu) }}</span>
            @endif
        </span>
    </div>
    <dl class="sg-card__meta">
        <dt>Shipment</dt><dd class="sg-mono">{{ $join('idship') }}</dd>
        <dt>Buyer</dt><dd>{{ $join('buyer') ?: '-' }}</dd>
        <dt>Forwarder</dt><dd>{{ $join('fwdnm') ?: '-' }}</dd>
        <dt>Ekspedisi</dt><dd>{{ $join('ekspedisinm') ?: '-' }}</dd>
        <dt>PIC EXIM</dt><dd>{{ $join('pic') ?: '-' }}</dd>
        {{-- lokasi tiba pertama pilihan EXIM (cont.mif_tiba); pos MIF lain hanya diberi peringatan --}}
        @if (\App\Http\Controllers\Security\GateController::arriveMifReady())
            @php $mifRoute = \App\Http\Controllers\Security\GateController::mifRoute($c); @endphp
            <dt>Lokasi</dt>
            <dd>
                @if ($mifRoute)
                    <span class="sg-mif-route">{{ $mifRoute }}</span>
                    @if (($posMif ?? null) !== null && (int) $posMif !== (int) $c->mif_tiba && !$c->arrived_at && empty($c->arrive_at))
                        <span class="sg-mif-warn" title="Dijadwalkan EXIM tiba di MIF {{ $c->mif_tiba }}, bukan pos MIF {{ $posMif }}">Bukan pos ini</span>
                    @endif
                @else
                    <span class="sg-muted">Belum dipilih EXIM</span>
                @endif
            </dd>
        @endif
        @if ($isCancelled)
            {{-- isian form Batalkan (partials/cancel): jam keluar, petugas security, alasan; + pencatat (GateController::attachCancelInfo) --}}
            @php $cx = $c->cancel ?? null; @endphp
            <dt>Jam keluar</dt><dd class="sg-card__cancelled">{{ $c->cancelled_at->isoFormat('HH:mm, D MMM YYYY') }}</dd>
            <dt>Alasan</dt><dd class="sg-card__cancelled">{{ $c->gate_cancel_reason ?: '-' }}</dd>
            @if ($cx && $cx->guards)
                <dt>Petugas</dt>
                <dd>{{ collect($cx->guards)->map(fn($g) => $g['nama'] . (!empty($g['depnm']) ? ' (' . $g['depnm'] . ')' : ''))->implode(', ') }}</dd>
            @endif
            @if ($cx && ($cx->user || $cx->created))
                <dt>Dicatat</dt>
                <dd class="sg-muted">{{ $cx->user ?: '-' }}{{ $cx->created ? ' · ' . $cx->created->isoFormat('HH:mm, D MMM YYYY') : '' }}</dd>
            @endif
        @endif
        @if ($gateText)
            <dt>Gate in</dt><dd class="sg-card__gate">@include('menu.exim-export.security.partials.icon', ['name' => 'check']){{ $gateText }}</dd>
        @endif
        @if ($c->is_lcl)
            @if ($c->contno_fmt)
                <dt>No. container</dt><dd class="sg-mono">{{ $c->contno_fmt }}</dd>
            @endif
        @elseif ($c->nopol)
            <dt>Pelat</dt><dd class="sg-mono">{{ $c->nopol }}</dd>
        @endif
    </dl>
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
            <div class="sg-card__stuff-text">
                <span>Stuffing <b>{{ $c->stuff->pct }}%</b></span>
                @if ($c->stuff->total)
                    <span><b>{{ number_format($c->stuff->done, 0, ',', '.') }}</b> / {{ number_format($c->stuff->total, 0, ',', '.') }} carton{{ $c->stuff->scanned ? ' · ' . $c->stuff->scanned . ' siap dicentang' : '' }}</span>
                @else
                    <span>0 / 0 carton · belum ada carton dari EXIM</span>
                @endif
            </div>
            <div class="sg-card__stuff-bar" role="progressbar" aria-label="Progress stuffing" aria-valuemin="0" aria-valuemax="{{ $c->stuff->total }}" aria-valuenow="{{ $c->stuff->done }}">
                <i class="is-ok" style="width: {{ $c->stuff->done / $stuffTotal * 100 }}%"></i><i class="is-scan" style="width: {{ $c->stuff->scanned / $stuffTotal * 100 }}%"></i>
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
    <div class="sg-card__foot">
        @if ($etaText)
            <span class="sg-card__eta {{ $c->status === 'late' || $isCancelled ? 'is-late' : '' }}">
                @include('menu.exim-export.security.partials.icon', ['name' => $isCancelled ? 'close' : ($c->status === 'departed' ? 'check' : 'clock')]){{ $etaText }}
            </span>
        @else
            <span></span>
        @endif
        <span class="sg-card__actions">
            @if ($canCancel)
                <button type="button" class="sg-card__cancel" data-cancel-open
                    data-url="{{ route('security.gate.cancel', $c->contpk) }}" data-kind="{{ $c->is_lcl ? 'truk' : 'container' }}"
                    data-ident="{{ $c->ident }}" data-sps="{{ $sps->pluck('idship')->implode(', ') }}" data-multi="{{ $sps->count() > 1 ? 1 : 0 }}"
                    data-inat="{{ (!empty($c->arrive_at) ? $c->arrive_at : $c->arrived_at)->isoFormat('D MMM YYYY, HH:mm') }}">
                    @include('menu.exim-export.security.partials.icon', ['name' => 'close'])Batalkan Container
                </button>
            @endif
            @if ($c->arrived_at && $ready && !$isCancelled)
                <a class="sg-card__edit" href="{{ route('security.gate.index', array_filter(['filter' => $filter, 'keluar' => $keluar ?? '', 'q' => $q, 'cont' => $c->contpk, 'edit' => 1])) }}" aria-label="Edit data {{ $c->ident ?: 'container' }}">
                    @include('menu.exim-export.security.partials.icon', ['name' => 'edit'])Edit
                </a>
            @endif
            @if ($action !== '')
                <span>{{ $action }}</span>
            @endif
        </span>
    </div>
</div>
