{{-- Daftar petugas dari scan ID card / cari nama, maks $max orang. Item baru dibuat JS (addPerson) dengan markup yang sama.
     Sumber per daftar (HRD, harian lepas): GateController::PEOPLE_SOURCES.
     Pakai: @include('...people-list', ['name' => 'gate_loaders', 'label' => 'Petugas muat', 'max' => 20, 'people' => [...], 'required' => true]) --}}
@php
    $gate = \App\Http\Controllers\Security\GateController::class;
    $sources = $gate::PEOPLE_SOURCES[$name] ?? ['hl' => false];
    // karyawan lokasi lain (dep.lokasi <> pos akun security, GateController::ownPeople) tidak bisa dihapus akun ini
    $lokasi = isset($s) ? ($s->people_lokasi ?? []) : [];
    $me = $secPos ?? null;
    $fotos = isset($s) ? ($s->people_foto ?? []) : [];   // foto HRD per NRK (GateController::selectedPeoplePhotos)
@endphp
<div class="sg-field" data-field="{{ $name }}">
    <div class="sg-sign__head">
        <span class="sg-label" id="lbl-{{ $name }}">{{ $label }} @if ($required ?? true)<span class="sg-req">*</span>@endif</span>
        <span class="sg-count {{ count($people) ? 'is-done' : '' }}" data-people-count>{{ count($people) }}/{{ $max }}</span>
    </div>
    <div class="sg-people" data-people data-name="{{ $name }}" data-max="{{ $max }}" data-label="{{ $label }}"
        data-hl="{{ $sources['hl'] ? 1 : 0 }}">
        <ol class="sg-people__list" data-people-list>
            @foreach ($people as $p)
                @php
                    $lok = $lokasi[$gate::personToken($p)] ?? null;
                    $locked = $lok !== null && $me !== null && $lok !== $me;
                @endphp
                <li class="sg-people__item {{ $locked ? 'is-locked' : '' }}">
                    <input type="hidden" name="{{ $name }}[]" value="{{ $gate::personToken($p) }}">
                    @include('menu.exim-export.security.partials.person-avatar', ['nama' => $p['nama'], 'foto' => ($p['src'] ?? 'hrd') === 'hl' ? null : ($fotos[$p['karid']] ?? null)])
                    <span class="sg-person__body">
                        <strong>{{ $p['nama'] }}</strong>
                        <small>{{ $gate::personMeta($p) }}</small>
                        @if ($locked)
                            <small class="sg-person__by">Karyawan MIF {{ $lok }} · hanya {{ $gate::posLabel($lok) }} yang bisa menghapus</small>
                        @endif
                    </span>
                    @unless ($locked)
                        <button type="button" class="sg-btn sg-btn--ghost sg-btn--icon" data-people-remove aria-label="Hapus {{ $p['nama'] }}">@include('menu.exim-export.security.partials.icon', ['name' => 'close'])</button>
                    @endunless
                </li>
            @endforeach
        </ol>
        {{-- dialog scan juga punya kolom cari nama / NRK untuk petugas tanpa ID card
             (petugas muat: HRD & harian lepas; security: HRD) --}}
        <button type="button" class="sg-btn sg-btn--block sg-people__add" data-people-add data-people-scan aria-describedby="lbl-{{ $name }}" {{ count($people) >= $max ? 'hidden' : '' }}>
            @include('menu.exim-export.security.partials.icon', ['name' => 'qr']) Scan ID card
        </button>
    </div>
    <span class="sg-hint" hidden></span>
</div>
