@props(['size' => 'md'])

@php
    $isLarge = $size === 'lg';
    $inputClass = $isLarge
        ? 'w-full rounded-lg border border-border bg-field pl-4 pr-11 py-2.5 text-text placeholder-muted text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-shadow'
        : 'w-full rounded-lg border border-border bg-field pl-3 pr-10 py-2 text-text placeholder-muted text-sm focus:ring-2 focus:ring-accent focus:outline-none';
    $iconClass = $isLarge ? 'w-5 h-5' : 'w-4 h-4';
@endphp

<div x-data="{ show: false }" class="relative">
    <input
        type="password"
        x-bind:type="show ? 'text' : 'password'"
        {{ $attributes->except('type')->merge(['class' => $inputClass, 'placeholder' => '••••••••']) }}
    >

    <button
        type="button"
        @click="show = !show"
        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
        :title="show ? 'Sembunyikan password' : 'Tampilkan password'"
        :aria-pressed="show.toString()"
        class="absolute inset-y-0 right-0 flex items-center px-3 text-muted hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-accent rounded-r-lg transition-colors cursor-pointer"
    >
        {{-- Mata terbuka: password tersembunyi (klik untuk melihat) --}}
        <svg x-show="!show" class="{{ $iconClass }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        </svg>

        {{-- Mata dicoret: password terlihat (klik untuk menyembunyikan) --}}
        <svg x-show="show" x-cloak class="{{ $iconClass }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
        </svg>
    </button>
</div>
