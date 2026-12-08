@props(['align' => 'start'])

<div @class([
    'flex flex-wrap items-center gap-3',
    'justify-center' => $align === 'center',
])>
    <a
        href="#"
        data-cta="download-ios"
        class="group inline-flex items-center gap-3 rounded-2xl bg-ink px-5 py-3 text-white transition duration-300 hover:-translate-y-0.5 hover:bg-ink-soft"
    >
        <svg class="size-7 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M16.4 12.8c0-2 1.6-3 1.7-3.1-.9-1.4-2.4-1.6-2.9-1.6-1.3-.1-2.5.8-3.1.8-.6 0-1.6-.8-2.7-.7-1.4 0-2.6.8-3.3 2-1.4 2.4-.4 6 1 8 .7 1 1.5 2.1 2.5 2 1 0 1.4-.6 2.6-.6 1.2 0 1.6.6 2.6.6 1.1 0 1.8-1 2.5-2 .8-1.1 1.1-2.2 1.1-2.3 0 0-2.1-.8-2.1-3.1ZM14.3 6.7c.6-.7.9-1.6.8-2.6-.8 0-1.8.6-2.4 1.2-.5.6-1 1.6-.8 2.5.9.1 1.8-.5 2.4-1.1Z" />
        </svg>
        <span class="text-left leading-tight">
            <span class="block text-[10px] uppercase tracking-[0.16em] text-white/60">Unduh di</span>
            <span class="block text-sm font-semibold">App Store</span>
        </span>
    </a>

    <a
        href="#"
        data-cta="download-android"
        class="group inline-flex items-center gap-3 rounded-2xl bg-ink px-5 py-3 text-white transition duration-300 hover:-translate-y-0.5 hover:bg-ink-soft"
    >
        <svg class="size-7 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M3.6 2.4c-.3.3-.5.8-.5 1.4v16.4c0 .6.2 1.1.5 1.4l.1.1 9.2-9.2v-.2L3.7 2.3l-.1.1Z" />
            <path d="m16 12.5-3.1-3.1-9.2-9.1 12.9 7.3c1 .6 1 1.5 0 2.1L3.7 16.4l9.2-9.2 3.1-3.1Z" opacity=".75" />
            <path d="m12.9 12.5 3.1 3.1 3.6-2c1-.6 1-1.5 0-2.1l-3.6-2-3.1 3Z" opacity=".5" />
        </svg>
        <span class="text-left leading-tight">
            <span class="block text-[10px] uppercase tracking-[0.16em] text-white/60">Unduh di</span>
            <span class="block text-sm font-semibold">Play Store</span>
        </span>
    </a>
</div>
