{{-- Review sebelum catat keluar: kelengkapan data wajib tiap proses (GateController::stages, data yang sudah tersimpan),
     diperbarui otomatis setelah Simpan draft / upload (refreshReview di index.blade.php). Centang carton opsional. --}}
@php
    $review = \App\Http\Controllers\Security\GateController::stages($s);
    $stuff = $s->stuff ?? null;
@endphp
<section class="sg-section" id="outReview">
    <h2 class="sg-section__title">Review data</h2>
    <p class="sg-hint" style="margin:0">Kelengkapan data wajib setiap proses dari data yang sudah tersimpan. Isian yang belum disimpan belum terhitung.</p>
    <ol class="sg-review">
        @foreach ($review as [$label, $state, $info, $pct, $miss])
            @php
                // jam keluar baru terisi saat Catat keluar
                $miss = $s->departed_at ? $miss : array_values(array_diff($miss, ['Jam keluar']));
                $full = !$miss;
            @endphp
            <li class="{{ $full ? 'is-full' : ($state === 'fail' ? 'is-fail' : '') }}">
                <div class="sg-review__head">
                    <strong>{{ $label }}</strong>
                    <span>{{ $full ? 'Lengkap' : $pct . '%' }}</span>
                </div>
                <div class="sg-review__bar"><i style="width: {{ $full ? 100 : $pct }}%"></i></div>
                @if ($miss)
                    <p class="sg-review__miss">Belum: {{ implode(', ', $miss) }}</p>
                @endif
            </li>
        @endforeach
        @if ($stuff && $stuff->total)
            <li class="is-optional {{ $stuff->done === $stuff->total ? 'is-full' : '' }}">
                <div class="sg-review__head">
                    <strong>Centang carton <small>opsional</small></strong>
                    <span>{{ number_format($stuff->done, 0, ',', '.') }} / {{ number_format($stuff->total, 0, ',', '.') }}</span>
                </div>
                <div class="sg-review__bar"><i style="width: {{ $stuff->done / $stuff->total * 100 }}%"></i></div>
                @if ($stuff->done < $stuff->total)
                    <p class="sg-review__miss">Boleh dilewati kalau data output finishing bermasalah.</p>
                @endif
            </li>
        @endif
    </ol>
</section>
