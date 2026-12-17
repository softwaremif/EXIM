{{--
    Centang carton terkunci selama truk / container dalam perjalanan pindah MIF (GateController::ensureNotInTransit).
    Dipakai di kartu ringkasan & modal centang (partials/cartons). Tombol [data-ck-receive] memicu tombol
    Terima kedatangan di kartu Lokasi stuffing (partials/door), konfirmasi & prosesnya tetap di sana.
--}}
<div class="ck-transit" role="status">
    <div class="ck-transit__head">
        @include('menu.exim-export.security.partials.icon', ['name' => 'warn'])
        <div>
            <strong>{{ $ckNoun }} sedang dalam perjalanan pindah MIF</strong>
            <span>Centang carton dikunci sampai {{ strtolower($ckNoun) }} diterima di MIF tujuan.</span>
        </div>
    </div>
    <div class="ck-route" aria-label="Rute MIF {{ $ckFrom }} ke MIF {{ $ckTo }}">
        <div class="ck-route__pt">
            <small>Dari</small><b>MIF {{ $ckFrom }}</b><em>{{ $ckSince ? 'Berangkat ' . $ckSince : 'Sudah berangkat' }}</em>
        </div>
        <div class="ck-route__line" aria-hidden="true">@include('menu.exim-export.security.partials.icon', ['name' => 'truck'])</div>
        <div class="ck-route__pt is-to">
            <small>Tujuan</small><b>MIF {{ $ckTo }}</b><em>Belum diterima</em>
        </div>
    </div>
    @if ($ckCanReceive)
        <ol class="ck-transit__steps">
            <li>Pastikan {{ strtolower($ckNoun) }} sudah sampai di MIF {{ $ckTo }}.</li>
            <li>Klik <b>Terima kedatangan</b> di bawah ini.</li>
            <li>Setelah diterima, centang carton bisa dilanjutkan.</li>
        </ol>
        <button type="button" class="sg-btn sg-btn--primary sg-btn--block" data-ck-receive>
            @include('menu.exim-export.security.partials.icon', ['name' => 'check']) Terima kedatangan di MIF {{ $ckTo }}
        </button>
    @else
        <p class="ck-transit__wait">Tunggu security <b>MIF {{ $ckTo }}</b> menekan <b>Terima kedatangan</b> setelah {{ strtolower($ckNoun) }} sampai. Anda tidak perlu melakukan apa-apa di sini.</p>
    @endif
</div>
