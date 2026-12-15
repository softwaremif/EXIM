{{-- Lokasi stuffing (factory & pintu) di tab Muat; data: $s->stuffing (GateController::stuffingState), $posMif.
     Aksi lewat GateDoorController: aktifkan pintu, pindah MIF (alasan + foto dokumentasi), kosongkan pintu yang salah pilih. --}}
@php
    $gate = \App\Http\Controllers\Security\GateController::class;
    $st = $s->stuffing;
    $open = !$s->departed_at;
    $since = function ($at) {
        $m = (int) $at->diffInMinutes(now());
        return $m < 60 ? $m . ' mnt' : intdiv($m, 60) . ' j ' . ($m % 60) . ' mnt';
    };
    // alur pindah MIF: di MIF asal -> dalam perjalanan (terkunci) -> diterima MIF tujuan / dikembalikan ke asal
    $transit = $open && $st->transit;
    $received = !empty($st->received);
    $from = $st->mif ?? $posMif;                                   // MIF tempat container sekarang (perjalanan: tujuan)
    $origin = $transit ? (int) $st->last->mif : null;              // MIF asal perpindahan
    // security hanya mengurus container di MIF pos-nya; akun lain (null) boleh semua
    $isMine = $posMif === null || $from === null || $posMif === $from;
    $canReceive = $transit && $isMine;
    // batalkan pindah (tidak jadi pindah): security MIF asal, selama belum diterima MIF tujuan
    $canCancelMove = $transit && ($posMif === null || $posMif === $origin);
    $canMove = $open && !$transit && $from !== null && $isMine;
    $canActivate = $open && !$st->active && !$transit && $isMine;
    $activateMifs = $canActivate ? ($from !== null ? [$from] : ($posMif !== null ? [$posMif] : array_keys($gate::DOORS))) : [];
    $statusText = ['aktif' => 'Di pintu', 'pindah' => 'Pindah', 'keluar' => 'Keluar pabrik', 'batal' => 'Dibatalkan', 'selesai' => 'Selesai muat', 'diterima' => 'Diterima (pindahan)'];
    $transitFotos = $transit ? ($st->last->fotos ?? []) : [];
@endphp
<section class="sg-section sg-door" id="sec-door" data-panel="load" data-door
    data-activate-url="{{ route('security.gate.door.activate', $s->contpk) }}"
    data-move-url="{{ route('security.gate.door.move', $s->contpk) }}"
    data-receive-url="{{ route('security.gate.door.receive', $s->contpk) }}"
    data-move-cancel-url="{{ route('security.gate.door.move.cancel', $s->contpk) }}"
    data-cancel-url="{{ route('security.gate.door.cancel', $s->contpk) }}"
    data-ident="{{ $s->ident ?: 'container ini' }}">
    <div class="sg-section__head">
        <h2 class="sg-section__title">Lokasi stuffing</h2>
        @if ($posMif)
            <span class="sg-door__pos">Pos MIF {{ $posMif }}</span>
        @endif
    </div>

    {{-- posisi sekarang --}}
    <div class="sg-door__now {{ $st->active ? 'is-active' : ($transit ? 'is-transit' : '') }}">
        @include('menu.exim-export.security.partials.icon', ['name' => $st->active ? 'check' : ($transit ? 'truck' : 'info')])
        <div>
            @if ($s->departed_at)
                <strong>Sudah keluar pabrik</strong>
                <span>{{ $s->departed_at->isoFormat('HH:mm, D MMM') }}{{ $st->last ? ' · terakhir di MIF ' . $st->last->mif . ($st->last->pintu ? ' ' . $gate::doorLabel((int) $st->last->mif, (int) $st->last->pintu) : '') : '' }}</span>
            @elseif ($st->active)
                <strong>MIF {{ $st->active->mif }} · {{ $gate::doorLabel((int) $st->active->mif, (int) $st->active->pintu) }}</strong>
                <span>Sejak {{ $st->active->masuk->format('H:i') }} ({{ $since($st->active->masuk) }})</span>
            @elseif (!empty($st->finished))
                <strong>Selesai muat · MIF {{ $st->last->mif }}</strong>
                <span>Keluar dari {{ $gate::doorLabel((int) $st->last->mif, (int) $st->last->pintu) }} jam {{ $st->last->keluar->format('H:i') }} · menunggu gate out</span>
            @elseif ($transit)
                <strong>Dalam perjalanan ke MIF {{ $from }}</strong>
                <span>Dari MIF {{ $origin }} jam {{ $st->last->keluar->format('H:i') }}{{ $st->last->catatan ? ' · ' . $st->last->catatan : '' }}</span>
                @if ($transitFotos)
                    <span class="sg-door__pics" data-gallery>
                        @foreach ($transitFotos as $i => $u)
                            <a href="{{ $u }}" data-lightbox><img src="{{ $u }}" alt="Dokumentasi pindah ({{ $i + 1 }})" loading="lazy"></a>
                        @endforeach
                    </span>
                @endif
            @elseif ($received)
                <strong>Diterima di MIF {{ $from }}</strong>
                <span>Pindahan, diterima jam {{ $st->last->masuk->format('H:i') }}{{ $st->last->masuk_by ? ' oleh ' . $st->last->masuk_by : '' }} · belum masuk pintu</span>
            @elseif ($from)
                <strong>Di area MIF {{ $from }}</strong>
                <span>Belum masuk pintu</span>
            @else
                <strong>Belum masuk pintu</strong>
                <span>Pilih pintu saat container mulai stuffing</span>
            @endif
        </div>
    </div>

    {{-- dalam perjalanan: MIF tujuan menerima atau mengembalikan; proses lain terkunci sampai diterima --}}
    @if ($transit)
        @if ($canReceive)
            <div class="sg-door__receive">
                <p><strong>Truk sudah sampai di MIF {{ $from }}?</strong> Terima kedatangannya dulu sebelum mengaktifkan pintu dan melanjutkan proses.</p>
                <div class="sg-row">
                    <button type="button" class="sg-btn sg-btn--primary sg-btn--lg" data-door-receive data-mif="{{ $from }}">@include('menu.exim-export.security.partials.icon', ['name' => 'check']) Terima kedatangan</button>
                    <button type="button" class="sg-btn sg-btn--lg" data-door-move-open data-tujuan="{{ $origin }}" data-return="1">@include('menu.exim-export.security.partials.icon', ['name' => 'back']) Kembalikan ke MIF {{ $origin }}</button>
                </div>
            </div>
        @else
            <p class="sg-hint" style="margin:0">Menunggu security MIF {{ $from }} menekan <b>Terima kedatangan</b>. Sampai diterima, pintu, data muat, seal, centang carton dan catat keluar terkunci.</p>
        @endif
        @if ($canCancelMove)
            <div class="sg-door__undo">
                <p><strong>Tidak jadi pindah?</strong> Batalkan selama MIF {{ $from }} belum menerima: {{ $s->is_lcl ? 'truk' : 'container' }} kembali tercatat di MIF {{ $origin }}{{ !empty($st->last->pintu) ? ' (' . $gate::doorLabel((int) $origin, (int) $st->last->pintu) . ' kalau masih kosong)' : '' }}, catatan & foto pindah dihapus.</p>
                <button type="button" class="sg-btn sg-btn--danger" data-door-move-cancel data-mif="{{ $from }}" data-origin="{{ $origin }}">@include('menu.exim-export.security.partials.icon', ['name' => 'close']) Batalkan pindah</button>
            </div>
        @endif
    @elseif ($open && !$isMine)
        <p class="sg-hint" style="margin:0">Container sedang di MIF {{ $from }}. Pintu, pindah, dan kosongkan pintu dicatat oleh security MIF {{ $from }}.</p>
    @endif

    {{-- aktifkan pintu (hanya di MIF tempat container berada) --}}
    @foreach ($activateMifs as $mif)
        <div class="sg-field">
            <span class="sg-label">Aktifkan di pintu · MIF {{ $mif }}</span>
            <div class="sg-door__grid">
                @foreach (range(1, $gate::doors()[$mif]) as $p)
                    @php $busy = $st->occupied[$mif][$p] ?? null; @endphp
                    <button type="button" class="sg-door__btn" data-door-activate data-mif="{{ $mif }}" data-pintu="{{ $p }}" {{ $busy ? 'disabled' : '' }}>
                        <strong>{{ $gate::doorLabel($mif, $p) }}</strong>
                        <small>{{ $busy ? 'Dipakai ' . $busy : 'Kosong' }}</small>
                    </button>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- pindah factory: tombol per tujuan membuka dialog (alasan + foto dokumentasi wajib); kosongkan pintu yang salah pilih --}}
    @if ($canMove)
        <div class="sg-door__move">
            <div class="sg-door__move-text">
                <strong>Pindah factory</strong>
                <span>Container dipindah ke MIF lain? Catat alasan dan foto dokumentasinya.</span>
            </div>
            <div class="sg-row">
                @foreach (array_keys($gate::DOORS) as $mif)
                    @continue($mif === $from)
                    <button type="button" class="sg-btn sg-btn--primary" data-door-move-open data-tujuan="{{ $mif }}">
                        @include('menu.exim-export.security.partials.icon', ['name' => 'truck']) Pindah ke MIF {{ $mif }}
                    </button>
                @endforeach
                @if ($st->active)
                    <button type="button" class="sg-btn sg-btn--ghost" data-door-cancel>Salah pintu? Kosongkan</button>
                @endif
            </div>
        </div>
    @endif

    {{-- dialog pindah MIF / kembalikan: tujuan -> alasan -> foto dokumentasi (1-3, wajib) -> simpan (GateDoorController::move) --}}
    @if ($canMove || $canReceive)
        @php
            $moveFrom = 'MIF ' . $from . ($st->active ? ' · ' . $gate::doorLabel((int) $st->active->mif, (int) $st->active->pintu) : ($transit ? ' · baru tiba' : ' · area'));
            // EXIM memilih Gabungan (cont.mif_tiba 12 / 21) & container di MIF tiba pertama: alasan "Lanjut muat (SP gabungan)" terpilih
            $movePreset = !empty($s->mif_next) && (int) $from === (int) $s->mif_tiba
                ? \App\Http\Controllers\Security\GateDoorController::MOVE_REASON_MIXED : '';
        @endphp
        <div class="sg-scan sg-move" data-move-dlg data-move-preset="{{ $movePreset }}" role="dialog" aria-modal="true" aria-labelledby="moveTitle" hidden>
            <div class="sg-scan__panel">
                <div class="sg-scan__head">
                    <h2 class="sg-scan__title" id="moveTitle"><span data-move-title>Pindah factory</span><small>{{ $s->ident ?: 'Container ini' }}</small></h2>
                    <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-move-close aria-label="Tutup">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
                </div>
                <div class="sg-move__route">
                    <span><small>Dari</small><strong>{{ $moveFrom }}</strong></span>
                    @include('menu.exim-export.security.partials.icon', ['name' => 'next'])
                    <span class="is-to"><small>Ke</small><strong data-move-to>MIF</strong></span>
                </div>
                <div class="sg-field" data-move-field="alasan">
                    <span class="sg-label">Alasan pindah <span class="sg-req">*</span></span>
                    <div class="sg-move__reasons" role="radiogroup">
                        @foreach (\App\Http\Controllers\Security\GateDoorController::MOVE_REASONS as $r)
                            <label class="sg-chip"><input type="radio" name="move_alasan" value="{{ $r }}"> {{ $r }}</label>
                        @endforeach
                    </div>
                    <span class="sg-hint" hidden></span>
                </div>
                <div class="sg-field" data-move-field="catatan">
                    <label class="sg-label" for="moveNote">Catatan <span class="sg-req" data-move-note-req hidden>*</span></label>
                    <textarea class="sg-input sg-textarea" id="moveNote" rows="2" maxlength="200" placeholder="Mis. barang MIF {{ $from }} belum siap, lanjut stuffing di MIF lain"></textarea>
                    <span class="sg-hint" hidden></span>
                </div>
                <div class="sg-field" data-move-field="foto">
                    <span class="sg-label">Foto dokumentasi <span class="sg-req">*</span></span>
                    <span class="sg-hint">1–{{ \App\Http\Controllers\Security\GateDoorController::MAX_MOVE_PHOTOS }} foto, mis. truk &amp; container saat berangkat pindah.</span>
                    <div class="sg-move__pics" data-move-pics></div>
                    <label class="sg-btn sg-move__add" data-move-add>
                        @include('menu.exim-export.security.partials.icon', ['name' => 'camera']) Ambil foto
                        <input class="sg-scan__file" type="file" accept="image/*" capture="environment" aria-label="Foto dokumentasi pindah">
                    </label>
                    <span class="sg-hint" hidden data-move-err></span>
                </div>
                <div class="sg-move__foot">
                    <button type="button" class="sg-btn sg-btn--lg" data-move-close>Batal</button>
                    <button type="button" class="sg-btn sg-btn--primary sg-btn--lg" data-move-save>@include('menu.exim-export.security.partials.icon', ['name' => 'truck']) Pindahkan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- riwayat kunjungan --}}
    @if ($st->history->isNotEmpty())
        <details class="sg-door__log" {{ $s->departed_at ? 'open' : '' }}>
            <summary>Riwayat lokasi ({{ $st->history->count() }})</summary>
            <ol>
                @foreach ($st->history as $v)
                    <li class="is-{{ $v->status }}">
                        <strong>MIF {{ $v->mif }} · {{ $v->pintu ? $gate::doorLabel((int) $v->mif, (int) $v->pintu) : 'tanpa pintu' }}</strong>
                        <span>
                            {{ $v->masuk->isoFormat('D MMM HH:mm') }} – {{ $v->keluar ? $v->keluar->isoFormat(($v->keluar->isSameDay($v->masuk) ? '' : 'D MMM ') . 'HH:mm') : 'sekarang' }}
                            · {{ $statusText[$v->status] ?? $v->status }}{{ $v->status === 'pindah' && $v->tujuan_mif ? ' ke MIF ' . $v->tujuan_mif : '' }}
                            {{ $v->masuk_by ? '· ' . $v->masuk_by : '' }}
                        </span>
                        @if ($v->catatan)
                            <em>{{ $v->catatan }}</em>
                        @endif
                        @if (!empty($v->fotos))
                            <span class="sg-door__pics" data-gallery>
                                @foreach ($v->fotos as $i => $u)
                                    <a href="{{ $u }}" data-lightbox><img src="{{ $u }}" alt="Dokumentasi pindah MIF {{ $v->mif }} ke MIF {{ $v->tujuan_mif }} ({{ $i + 1 }})" loading="lazy"></a>
                                @endforeach
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </details>
    @endif
</section>
