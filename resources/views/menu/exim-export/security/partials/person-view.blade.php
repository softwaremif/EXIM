{{-- Satu petugas di tampilan baca (bukan mode edit): foto HRD + nama + NRK · department.
     $p: array / object {karid, nama, depnm, src}; $sub (opsional): baris keterangan tambahan. Foto dari $s->people_foto. --}}
@php
    $pp = (array) $p;
    $karid = $pp['karid'] ?? null;
    $foto = $karid && ($pp['src'] ?? 'hrd') !== 'hl' ? ($s->people_foto[$karid] ?? null) : null;
@endphp
<span class="sg-pview">
    @include('menu.exim-export.security.partials.person-avatar', ['nama' => $pp['nama'] ?? '', 'foto' => $foto])
    <span class="sg-pview__text">
        <span class="sg-pview__name">{{ ($pp['nama'] ?? null) ?: ($karid ? 'NRK ' . $karid : '-') }}</span>
        @if ($karid)
            <span class="sg-person__sub">NRK <span class="sg-mono">{{ $karid }}</span>{{ !empty($pp['depnm']) ? ' · ' . $pp['depnm'] : '' }}</span>
        @endif
        @if (!empty($sub))
            <span class="sg-person__sub">{{ $sub }}</span>
        @endif
    </span>
</span>
