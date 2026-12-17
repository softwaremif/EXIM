{{--
    Centang carton terkunci selama truk / container dalam perjalanan pindah MIF (GateController::ensureNotInTransit).
    Dipakai di kartu ringkasan & modal centang (partials/cartons). Tombol [data-ck-receive] memicu tombol
    Terima kedatangan di kartu Lokasi stuffing (partials/door), konfirmasi & prosesnya tetap di sana.
--}}
<div class="sg-alert sg-alert--warn ck-transit" role="status">
    @include('menu.exim-export.security.partials.icon', ['name' => 'truck'])
    <div>
        <strong>{{ $ckNoun }} sedang dalam perjalanan pindah MIF {{ $ckFrom }} → MIF {{ $ckTo }}</strong>
        {{ $ckSince ? 'Berangkat jam ' . $ckSince . '. ' : '' }}Centang carton dikunci selama perjalanan.
        @if ($ckCanReceive)
            Kalau {{ strtolower($ckNoun) }} sudah sampai di MIF {{ $ckTo }}, klik <b>Terima kedatangan</b> dulu, lalu lanjutkan centang carton.
            <div class="ck-transit__act">
                <button type="button" class="sg-btn sg-btn--primary" data-ck-receive>
                    @include('menu.exim-export.security.partials.icon', ['name' => 'check']) Terima kedatangan
                </button>
            </div>
        @else
            Tunggu security MIF {{ $ckTo }} menekan <b>Terima kedatangan</b> setelah {{ strtolower($ckNoun) }} sampai.
        @endif
    </div>
</div>
