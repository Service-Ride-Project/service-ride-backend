@php
    $columns = [
        [
            'title' => 'Layanan',
            'links' => [
                ['label' => 'Booking servis', 'href' => '#layanan'],
                ['label' => 'Pickup & return', 'href' => '#layanan'],
                ['label' => 'Marketplace suku cadang', 'href' => '#marketplace'],
                ['label' => 'Estimasi & kwitansi', 'href' => '#layanan'],
            ],
        ],
        [
            'title' => 'Mitra',
            'links' => [
                ['label' => 'Keunggulan mitra', 'href' => route('mitra').'#keunggulan'],
                ['label' => 'Role mitra', 'href' => route('mitra').'#role'],
                ['label' => 'Cara daftar', 'href' => route('mitra').'#cara-daftar'],
                ['label' => 'FAQ mitra', 'href' => route('mitra').'#faq'],
            ],
        ],
        [
            'title' => 'Bantuan',
            'links' => [
                ['label' => 'Pusat bantuan', 'href' => '#'],
                ['label' => 'Hubungi kami', 'href' => '#'],
                ['label' => 'Kebijakan privasi', 'href' => '#'],
                ['label' => 'Syarat & ketentuan', 'href' => '#'],
            ],
        ],
    ];
@endphp

<footer class="border-t border-line bg-surface-alt">
    <div class="container-page py-14 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-[1.4fr_2fr]">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center" aria-label="Service Ride — Beranda">
                    <picture>
                        <source srcset="{{ asset('wordmark-800.webp') }}" type="image/webp">
                        <img
                            src="{{ asset('wordmark-800.png') }}"
                            alt="Service Ride"
                            class="h-12 w-auto"
                            width="800"
                            height="428"
                            loading="lazy"
                        >
                    </picture>
                </a>

                <p class="mt-5 max-w-sm text-sm leading-relaxed text-ink-soft">
                    Super app bengkel dan suku cadang. Booking online, kendaraan dijemput, stok gudang rapi,
                    dan marketplace yang terhubung dalam satu ekosistem.
                </p>

                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="#" data-cta="download-ios" class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-xs font-semibold text-ink transition duration-300 hover:border-brand-200 hover:text-brand-600">
                        <x-icon name="download" class="size-4" />
                        App Store
                    </a>
                    <a href="#" data-cta="download-android" class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-xs font-semibold text-ink transition duration-300 hover:border-brand-200 hover:text-brand-600">
                        <x-icon name="download" class="size-4" />
                        Play Store
                    </a>
                </div>
            </div>

            <div class="grid gap-8 sm:grid-cols-3">
                @foreach ($columns as $column)
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $column['title'] }}</h2>
                        <ul class="mt-4 space-y-2.5">
                            @foreach ($column['links'] as $link)
                                <li>
                                    <a href="{{ $link['href'] }}" class="text-sm text-ink-soft transition duration-300 hover:text-brand-600">
                                        {{ $link['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-12 flex flex-col gap-5 border-t border-line pt-7 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3 text-xs text-ink-soft">
                <img
                    src="{{ asset('rvintech-900.png') }}"
                    alt="Rvintech"
                    class="h-6 w-auto"
                    width="900"
                    height="137"
                    loading="lazy"
                >
                <span class="hidden h-4 w-px bg-line sm:block"></span>
                <span>&copy; {{ date('Y') }} Service Ride. Dikembangkan oleh Rvintech.</span>
            </div>

            <p class="text-xs text-ink-soft">Dibuat dengan Laravel &amp; Tailwind CSS.</p>
        </div>
    </div>
</footer>
