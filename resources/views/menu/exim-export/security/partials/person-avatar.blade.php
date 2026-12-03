{{-- Foto karyawan dari HRD (GateController::hrdPhotoUrl) dengan inisial nama sebagai cadangan (tanpa foto / gagal dimuat).
     Markup yang sama dibuat JS personAvatar() di index untuk hasil scan.
     Pakai: @include('...person-avatar', ['nama' => 'SITI', 'foto' => $url]) --}}
@php
    $initials = collect(preg_split('/\s+/', trim((string) ($nama ?? ''))))->filter()->take(2)
        ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
@endphp
<span class="sg-avatar {{ empty($foto) ? 'is-broken' : '' }}" aria-hidden="true">
    @if (!empty($foto))
        <img src="{{ $foto }}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.parentNode.classList.add('is-broken')">
    @endif
    <span class="sg-avatar__initials">{{ $initials }}</span>
</span>
