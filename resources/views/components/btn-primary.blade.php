@props(['type' => 'submit', 'loadingText' => 'Memproses...'])

<button
    type="{{ $type }}"
    data-loading-btn
    data-loading-text="{{ $loadingText }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-[#10233F] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1B3558] focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60']) }}
>
    {{ $slot }}
</button>
