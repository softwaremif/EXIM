{{-- Header: truk / container yang sedang pindah MIF (GateController::transitList) -- muncul setelah tombol Pindah MIF,
     hilang setelah security MIF tujuan menekan Terima kedatangan. Satu badge ringkas (truk bergerak): 1 truk = nomornya,
     2+ = jumlahnya; ketuk = daftar semua (link ke container). Wadah #sgTransit selalu ada supaya bisa diperbarui realtime
     (refreshList di index); buka / tutup daftar diatur skrip "badge pindah MIF" di index & dock. --}}
@php
    $transits = $transits ?? [];
    $tCount = count($transits);
    $tFirst = $transits[0] ?? null;
    $tDest = collect($transits)->pluck('to')->unique()->sort()->map(fn($m) => 'MIF ' . $m)->implode(' & ');
@endphp
<div class="sg-transit" id="sgTransit" aria-live="polite">
    @if ($tCount)
        <button type="button" class="sg-transit__btn" aria-expanded="false" aria-controls="sgTransitPanel"
            aria-label="{{ $tCount }} truk / container dalam perjalanan pindah MIF, lihat daftar">
            <span class="sg-transit__lane" aria-hidden="true">
                <svg class="sg-transit__truck" viewBox="0 0 40 22">
                    <rect x="1" y="3" width="23" height="13" rx="2" class="t-box"/>
                    <path d="M24 7h7.5l5 5v4H24z" class="t-cab"/>
                    <path d="M27 8.5h4l3 3h-7z" class="t-win"/>
                    <circle cx="8" cy="17.5" r="3" class="t-wheel"/><circle cx="31" cy="17.5" r="3" class="t-wheel"/>
                    <circle cx="8" cy="17.5" r="1.1" class="t-hub"/><circle cx="31" cy="17.5" r="1.1" class="t-hub"/>
                </svg>
            </span>
            <span class="sg-transit__text">
                @if ($tCount === 1)
                    <strong class="sg-mono">{{ $tFirst->ident }}</strong>
                    <small>MIF {{ $tFirst->from }} → MIF {{ $tFirst->to }}</small>
                @else
                    <strong>{{ $tCount }} dalam perjalanan</strong>
                    <small>menuju {{ $tDest }}</small>
                @endif
            </span>
            @if ($tCount > 1)
                <span class="sg-transit__count">{{ $tCount }}</span>
            @endif
        </button>
        <div class="sg-transit__panel" id="sgTransitPanel" role="menu" hidden>
            <p class="sg-transit__head">Dalam perjalanan pindah MIF · hilang setelah Terima kedatangan</p>
            @foreach ($transits as $t)
                <a class="sg-transit__row" role="menuitem" href="{{ route('security.gate.index', ['cont' => $t->contpk, 'tab' => 'load']) }}">
                    <span class="sg-transit__kind {{ $t->lcl ? 'is-lcl' : '' }}">{{ $t->lcl ? 'LCL' : 'CONT' }}</span>
                    <span class="sg-transit__info">
                        <strong class="sg-mono">{{ $t->ident }}</strong>
                        <small>{{ $t->sps > 1 ? $t->sps . ' SP · ' : '' }}{{ $t->at ? 'berangkat ' . $t->at->format('H:i') : '' }}</small>
                    </span>
                    <span class="sg-transit__route">MIF {{ $t->from }} <b>→</b> MIF {{ $t->to }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>

<script>
// badge pindah MIF: ketuk = buka / tutup daftar; klik di luar / Esc menutup. Isi #sgTransit bisa diganti realtime
// (refreshList): delegasi di document, daftar yang sedang terbuka dibuka lagi setelah isinya diganti.
(function () {
    const box = document.getElementById('sgTransit');
    if (!box) return;
    let open = false;
    const set = on => {
        open = on;
        const btn = box.querySelector('.sg-transit__btn'), panel = box.querySelector('.sg-transit__panel');
        if (!btn || !panel) { open = false; return; }
        btn.setAttribute('aria-expanded', on ? 'true' : 'false');
        panel.hidden = !on;
    };
    document.addEventListener('click', e => {
        if (e.target.closest('#sgTransit .sg-transit__btn')) { set(!open); return; }
        if (open && !e.target.closest('#sgTransit .sg-transit__panel')) set(false);
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && open) { set(false); box.querySelector('.sg-transit__btn')?.focus(); } });
    new MutationObserver(() => { if (open) set(true); }).observe(box, { childList: true });
})();
</script>
