@props(['variant' => 'user'])

@php
    $isMitra = $variant === 'mitra';

    $links = $isMitra
        ? [
            ['label' => 'Keunggulan', 'href' => '#keunggulan'],
            ['label' => 'Role', 'href' => '#role'],
            ['label' => 'Cara Daftar', 'href' => '#cara-daftar'],
            ['label' => 'FAQ', 'href' => '#faq'],
        ]
        : [
            ['label' => 'Layanan', 'href' => '#layanan'],
            ['label' => 'Cara Kerja', 'href' => '#cara-kerja'],
            ['label' => 'Marketplace', 'href' => '#marketplace'],
            ['label' => 'FAQ', 'href' => '#faq'],
        ];
@endphp

<header
    data-site-header
    class="sticky top-0 z-50 border-b border-transparent bg-white/90 backdrop-blur transition duration-300"
>
    <div class="container-page flex h-16 items-center justify-between gap-4 lg:h-20">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="Service Ride — Beranda">
            <picture>
                <source srcset="{{ asset('wordmark-800.webp') }}" type="image/webp">
                <img
                    src="{{ asset('wordmark-800.png') }}"
                    alt="Service Ride"
                    class="h-10 w-auto lg:h-11"
                    width="800"
                    height="428"
                >
            </picture>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            @foreach ($links as $link)
                <a
                    href="{{ $link['href'] }}"
                    class="rounded-full px-4 py-2 text-sm font-medium text-ink-soft transition duration-300 hover:bg-surface-alt hover:text-ink"
                >
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            @if ($isMitra)
                <a href="#" data-cta="mitra-login" class="btn-outline px-5 py-2.5">Masuk</a>
                <a href="#" data-cta="mitra-register" class="btn-primary px-5 py-2.5">Daftar Gratis</a>
            @else
                <a href="{{ route('mitra') }}" class="btn-ghost px-3 py-2">Untuk Mitra</a>
                <a href="#" data-cta="download-app" class="btn-primary px-5 py-2.5">
                    <x-icon name="download" class="size-4" />
                    Unduh Aplikasi
                </a>
            @endif
        </div>

        <button
            type="button"
            data-menu-toggle
            aria-expanded="false"
            aria-controls="menu-mobile"
            class="inline-flex size-11 items-center justify-center rounded-full border border-line text-ink transition duration-300 hover:bg-surface-alt lg:hidden"
        >
            <x-icon name="menu" class="size-5" data-menu-icon="open" />
            <x-icon name="close" class="hidden size-5" data-menu-icon="close" />
            <span class="sr-only">Buka menu</span>
        </button>
    </div>

    <div id="menu-mobile" data-menu-panel class="hidden border-t border-line bg-white lg:hidden">
        <div class="container-page space-y-1 py-4">
            @foreach ($links as $link)
                <a
                    href="{{ $link['href'] }}"
                    class="block rounded-2xl px-4 py-3 text-sm font-medium text-ink-soft transition duration-300 hover:bg-surface-alt hover:text-ink"
                >
                    {{ $link['label'] }}
                </a>
            @endforeach

            <div class="grid gap-2 pt-3">
                @if ($isMitra)
                    <a href="#" data-cta="mitra-login" class="btn-outline w-full">Masuk</a>
                    <a href="#" data-cta="mitra-register" class="btn-primary w-full">Daftar Gratis</a>
                @else
                    <a href="{{ route('mitra') }}" class="btn-outline w-full">Untuk Mitra</a>
                    <a href="#" data-cta="download-app" class="btn-primary w-full">
                        <x-icon name="download" class="size-4" />
                        Unduh Aplikasi
                    </a>
                @endif
            </div>
        </div>
    </div>
</header>
