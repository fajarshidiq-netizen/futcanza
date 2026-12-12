@props(['type' => 'submit', 'loadingText' => 'Memproses...'])

<button
    type="{{ $type }}"
    data-loading-btn
    data-loading-text="{{ $loadingText }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60']) }}
>
    {{ $slot }}
</button>
