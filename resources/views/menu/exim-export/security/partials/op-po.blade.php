{{-- Rincian OP / PO ($s->op_po dari GateController::opPoList = ShipplanController::poDetailForExports), kolom sama dengan
     expand list Shipment Plan tanpa INV No & PEB No: OP / Style (foto, buyer, PO/Style, POref), Qty Order, Qty Load,
     Buyer Ex-Factory, Factory, carton Plan / Di-load / Stuffing / Belum di-load. Dikelompokkan per SP dalam accordion (<details>, tanpa JS), semua tertutup.
     Dipakai form (tab Container / Truk) dan detail (Ringkasan). Juga menggantikan daftar "Shipment di truk ini"
     (truk LCL gabungan): satu baris per SP berisi buyer, PIC, tanda Induk, dan ringkasan carton. --}}
@php
    $opPo = collect($s->op_po ?? []);
    $tripSps = ($s->members ?? collect())->count() > 1 ? $s->members : collect([$s]);
    $byShip = $opPo->groupBy('idship');
    $groups = $tripSps->map(fn($m) => (object) ['sp' => $m, 'rows' => $byShip->get($m->idship, collect())]);
    $multi = $groups->count() > 1;
    $noImg = asset('public/css/images/no-img.png');
    $n = fn($v) => number_format((float) $v, 0, ',', '.');
    $qty = fn($v) => collect(explode(',', (string) $v))->map(fn($x) => trim($x))->filter(fn($x) => $x !== '')
        ->map(fn($x) => is_numeric($x) ? number_format((float) $x, 0, ',', '.') : $x)->implode(', ');
    $left = fn($p) => max(0, (int) ($p->ctn_plan ?? 0) - (int) ($p->ctn_load ?? 0));
@endphp
@if ($opPo->isNotEmpty() || $multi)
    <div class="sg-oppo">
        <div class="sg-oppo__head">
            <span class="sg-oppo__title">Shipment di truk ini</span>
            <span class="sg-oppo__count">{{ $groups->count() }} SP · {{ $opPo->count() }} PO</span>
        </div>
        <p class="sg-hint m-0">Data truk cukup diisi sekali, otomatis tersimpan di semua SP. Centang carton tetap per SP.
            SP di truk ini diatur EXIM; kalau truk yang datang tidak sesuai, hubungi EXIM.</p>
        @foreach ($groups as $g)
            @php
                $m = $g->sp;
                $rows = $g->rows;
                $plan = $rows->sum(fn($p) => (int) ($p->ctn_plan ?? 0));
                $load = $rows->sum(fn($p) => (int) ($p->ctn_load ?? 0));
                $stuf = $rows->sum(fn($p) => (int) ($p->ctn_stuffed ?? 0));
                $rest = $rows->sum($left);
            @endphp
            <details class="sg-oppo__sp">
                <summary>
                    <span class="sg-oppo__chev" aria-hidden="true"></span>
                    <span class="sg-oppo__spno sg-mono">{{ $m->idship }}</span>
                    @if ($multi && $m->contpk == $s->contpk)<span class="sg-trip__tag">Induk</span>@endif
                    <span class="sg-oppo__spsub">{{ $m->buyer ?: '-' }} · PIC {{ $m->pic ?: '-' }}{{ $rows->count() > 1 ? ' · ' . $rows->count() . ' PO' : '' }}</span>
                    <span class="sg-oppo__chips">
                        <span title="Qty load (pcs)"><b>{{ $n($rows->sum('pcs_load')) }}</b> pcs</span>
                        <span title="Carton di-load / plan">Load <b>{{ $n($load) }}</b>/{{ $n($plan) }}</span>
                        <span class="{{ $load && $stuf >= $load ? 'is-ok' : '' }}" title="Carton sudah di-scan masuk container">Stuffing <b>{{ $n($stuf) }}</b></span>
                        @if ($rest > 0)<span class="is-warn" title="Carton belum di-load">Belum <b>{{ $n($rest) }}</b></span>@endif
                    </span>
                </summary>
                @if ($rows->isEmpty())
                    <p class="sg-hint m-0 px-3 py-2">PO {{ $m->POno ?: '-' }} · rincian belum tersedia.</p>
                @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 sg-oppo__table">
                        <thead>
                            <tr>
                                <th>OP / Style</th>
                                <th class="text-center">Qty Order<br>(PCS)</th>
                                <th class="text-center" title="Total qty pcs PO ini yang di-load ke truk / container">Qty Load<br>(PCS)</th>
                                <th class="text-center">Buyer<br>Ex-Factory</th>
                                <th class="text-center">Factory</th>
                                <th class="text-center" title="Carton packing list finishing">Plan</th>
                                <th class="text-center" title="Sudah dimasukkan EXIM ke truk / container">Di-load</th>
                                <th class="text-center" title="Sudah di-scan masuk container">Stuffing</th>
                                <th class="text-center">Belum<br>di-load</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $p)
                                <tr>
                                    <td>
                                        <div class="sg-oppo__order">
                                            <img src="{{ $p->order_image ?? $noImg }}" alt="" width="48" height="48" loading="lazy" onerror="this.onerror=null;this.src='{{ $noImg }}'">
                                            <div>
                                                <b class="sg-mono">{{ $p->OP ?: '-' }}</b>
                                                <span>{{ ($p->po_buyer ?? null) ?: ($p->buyer ?: '-') }}</span>
                                                <span>PO/Style : <span class="sg-mono">{{ $p->POno ?: ($p->style ?? '-') }}</span></span>
                                                <span>POref : {{ $p->poref ?: '-' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center sg-mono">{{ $qty($p->qty) ?: '-' }}</td>
                                    <td class="text-center sg-mono">{!! (float) ($p->pcs_load ?? 0) ? '<b>' . e($n($p->pcs_load)) . '</b>' : '<span class="sg-oppo__nil">0</span>' !!}</td>
                                    <td class="text-center text-nowrap">{{ !empty($p->po_gac) ? \Carbon\Carbon::parse($p->po_gac)->format('d/m/Y') : '-' }}</td>
                                    <td class="text-center text-nowrap">{{ $p->mif ?: '-' }}</td>
                                    <td class="text-center sg-mono">{{ $n($p->ctn_plan ?? 0) }}</td>
                                    <td class="text-center sg-mono">{{ $n($p->ctn_load ?? 0) }}</td>
                                    <td class="text-center sg-mono {{ ($p->ctn_load ?? 0) && ($p->ctn_stuffed ?? 0) >= ($p->ctn_load ?? 0) ? 'is-full' : '' }}">{{ $n($p->ctn_stuffed ?? 0) }}</td>
                                    <td class="text-center sg-mono">{!! $left($p) > 0 ? '<span class="sg-oppo__left">' . e($n($left($p))) . '</span>' : '<span class="sg-oppo__nil">–</span>' !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </details>
        @endforeach
    </div>
@endif
