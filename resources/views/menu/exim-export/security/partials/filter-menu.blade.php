{{-- Tombol filter + menu pilihan (dipakai filter Waktu & Lokasi di daftar container). Pilihan berupa link biasa
     (tetap jalan tanpa JS); buka / tutup & navigasi keyboard diatur skrip "filter menu" di index.
     $name, $icon, $label (judul kecil), $items: [['href', 'label', 'count', 'active', 'icon'?]], $isSet (disorot kalau bukan default) --}}
@php
    $current = collect($items)->firstWhere('active', true) ?? $items[0];
@endphp
<div class="sg-fmenu {{ !empty($isSet) ? 'is-set' : '' }}" data-fmenu="{{ $name }}">
    <button type="button" class="sg-fmenu__btn" aria-haspopup="listbox" aria-expanded="false" aria-controls="fmenu-{{ $name }}">
        <span class="sg-fmenu__icon">@include('menu.exim-export.security.partials.icon', ['name' => $icon])</span>
        <span class="sg-fmenu__text">
            <small>{{ $label }}</small>
            <strong>{{ $current['label'] }}</strong>
        </span>
        <span class="sg-fmenu__count">{{ $current['count'] }}</span>
        <span class="sg-fmenu__chev" aria-hidden="true"></span>
    </button>
    <div class="sg-fmenu__panel" id="fmenu-{{ $name }}" role="listbox" aria-label="{{ $label }}" hidden>
        @foreach ($items as $it)
            <a class="sg-fmenu__item {{ $it['active'] ? 'is-active' : '' }}" role="option" aria-selected="{{ $it['active'] ? 'true' : 'false' }}"
                href="{{ $it['href'] }}">
                <span class="sg-fmenu__check" aria-hidden="true">@if ($it['active'])@include('menu.exim-export.security.partials.icon', ['name' => 'check'])@endif</span>
                <span class="sg-fmenu__label">{{ $it['label'] }}</span>
                <span class="sg-fmenu__num {{ $it['count'] ? '' : 'is-zero' }}">{{ $it['count'] }}</span>
            </a>
        @endforeach
    </div>
</div>
