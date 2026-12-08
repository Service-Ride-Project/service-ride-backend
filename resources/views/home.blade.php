@extends('layouts.app')

@section('title', 'Service Ride — Servis kendaraan jadi semudah pesan antar')
@section('description', 'Booking servis online, kendaraan dijemput driver, estimasi harga transparan, dan marketplace suku cadang dalam satu aplikasi.')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[32rem] bg-gradient-to-b from-brand-50 via-brand-50/40 to-surface"></div>

        <div class="container-page grid items-center gap-10 py-10 sm:py-14 lg:grid-cols-[1.05fr_0.95fr] lg:gap-14 lg:py-20">
            <div>
                <span class="eyebrow" data-reveal>Super app bengkel &amp; suku cadang</span>

                <h1 class="heading-xl mt-5" data-reveal style="--reveal-delay: 80ms">
                    Servis kendaraan jadi semudah pesan antar.
                </h1>

                <p class="lead mt-5 max-w-xl" data-reveal style="--reveal-delay: 140ms">
                    Booking online, kendaraan dijemput driver, estimasi harga transparan, dan suku cadang lengkap.
                    Semua dalam satu aplikasi.
                </p>

                <div class="mt-8" data-reveal style="--reveal-delay: 200ms">
                    <x-landing.app-badges />
                </div>

                <ul class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink-soft" data-reveal style="--reveal-delay: 260ms">
                    <li class="inline-flex items-center gap-2">
                        <x-icon name="check" class="size-4 text-brand-600" />
                        Booking online
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <x-icon name="check" class="size-4 text-brand-600" />
                        Pickup &amp; return
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <x-icon name="check" class="size-4 text-brand-600" />
                        Marketplace suku cadang
                    </li>
                </ul>
            </div>

            <div class="mx-auto w-full max-w-[440px]" data-reveal style="--reveal-delay: 180ms">
                <div class="rounded-[2rem] border border-line bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center justify-between px-1 pb-3">
                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-ink">
                            <span class="size-2 rounded-full bg-emerald-500"></span>
                            Bengkel terdekat
                        </span>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-soft">
                            Service Ride
                        </span>
                    </div>

                    <div class="relative rounded-[1.5rem] bg-gradient-to-b from-brand-50 to-brand-100/70 px-6 pt-6 pb-20">
                        <picture>
                            <source srcset="{{ asset('mascot-720.webp') }}" type="image/webp">
                            <img
                                src="{{ asset('mascot-720.png') }}"
                                alt="Maskot Service Ride"
                                class="relative mx-auto w-full max-w-[280px]"
                                width="720"
                                height="720"
                                fetchpriority="high"
                            >
                        </picture>
                    </div>

                    <div class="relative z-10 -mt-14 rounded-2xl border border-line bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-ink">Status booking</p>
                            <span class="rounded-full bg-brand-50 px-2.5 py-1 text-[10px] font-semibold text-brand-700">
                                Dijemput
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-surface-alt p-2.5">
                                <x-icon name="calendar" class="mx-auto size-4 text-brand-600" />
                                <p class="mt-1.5 text-[10px] font-medium text-ink-soft">Booking</p>
                            </div>
                            <div class="rounded-xl bg-brand-50 p-2.5">
                                <x-icon name="truck" class="mx-auto size-4 text-brand-600" />
                                <p class="mt-1.5 text-[10px] font-semibold text-brand-700">Dijemput</p>
                            </div>
                            <div class="rounded-xl bg-surface-alt p-2.5">
                                <x-icon name="gear" class="mx-auto size-4 text-ink-soft" />
                                <p class="mt-1.5 text-[10px] font-medium text-ink-soft">Servis</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Layanan --}}
    <section id="layanan" class="section scroll-mt-24 bg-surface-alt">
        <div class="container-page">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <x-landing.section-heading
                    eyebrow="Layanan"
                    title="Semua kebutuhan servis, dalam satu aplikasi"
                    description="Mulai dari booking sampai suku cadang, semuanya terhubung tanpa perlu pindah aplikasi."
                />

                <a href="#cara-kerja" class="btn-ghost shrink-0" data-reveal style="--reveal-delay: 160ms">
                    Lihat cara kerja
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-landing.feature-card
                    icon="calendar"
                    title="Booking online"
                    description="Pilih bengkel, isi data kendaraan, dan tentukan jadwal servis langsung dari aplikasi."
                />
                <x-landing.feature-card
                    icon="truck"
                    title="Pickup & return"
                    description="Kendaraan dijemput driver lalu diantar kembali setelah servis selesai. Datang sendiri juga bisa."
                    tone="ink"
                />
                <x-landing.feature-card
                    icon="box"
                    title="Suku cadang lengkap"
                    description="Cari dan beli suku cadang dari partshop resmi maupun bengkel mitra."
                    tone="amber"
                />
                <x-landing.feature-card
                    icon="receipt"
                    title="Estimasi transparan"
                    description="Harga dan waktu pengerjaan diberikan setelah inspeksi, lengkap dengan kwitansi digital."
                    tone="sky"
                />
            </div>
        </div>
    </section>

    {{-- Skala --}}
    <section class="section border-b border-line">
        <div class="container-page">
            <x-landing.section-heading
                eyebrow="Skala kami"
                title="Dibangun untuk pengguna dan mitra bengkel"
                description="Satu ekosistem yang menghubungkan pelanggan, bengkel, mekanik, gudang, dan driver."
            />

            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['1', 'Aplikasi', 'Untuk booking, gudang, dan marketplace sekaligus.'],
                    ['2', 'Opsi servis', 'Kendaraan dijemput atau datang langsung ke bengkel.'],
                    ['5', 'Role mitra', 'Owner, operation, mekanik, gudang, dan driver.'],
                    ['4', 'Status stok', 'Tersedia, ditahan, terpakai, dan terjual — terlacak.'],
                ] as [$value, $label, $description])
                    <div data-reveal class="rounded-3xl bg-surface-alt p-6 transition duration-300 hover:bg-white hover:shadow-[0_24px_50px_-36px_rgba(16,17,20,0.4)]">
                        <p class="text-4xl font-extrabold tracking-tight text-brand-600 sm:text-5xl">{{ $value }}</p>
                        <p class="mt-2 text-sm font-semibold text-ink">{{ $label }}</p>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-soft">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Cara kerja --}}
    <section id="cara-kerja" class="section scroll-mt-24">
        <div class="container-page">
            <x-landing.section-heading
                eyebrow="Cara kerja"
                title="Servis tanpa ribet, cukup empat langkah"
                description="Dari booking sampai kendaraan kembali ke tangan Anda, semua progresnya bisa dipantau."
                align="center"
            />

            <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <x-landing.step-card
                    number="1"
                    title="Booking servis"
                    description="Pilih bengkel terdekat, isi data kendaraan, lalu tentukan jadwal servis."
                />
                <x-landing.step-card
                    number="2"
                    title="Kendaraan dijemput"
                    description="Driver menjemput kendaraan Anda. Atau datang langsung ke bengkel tanpa biaya awal."
                />
                <x-landing.step-card
                    number="3"
                    title="Inspeksi & persetujuan"
                    description="Mekanik memeriksa kendaraan dan mengirim estimasi harga serta waktu pengerjaan."
                />
                <x-landing.step-card
                    number="4"
                    title="Servis selesai"
                    description="Pantau progres, lalu terima kendaraan beserta kwitansi digitalnya."
                />
            </div>
        </div>
    </section>

    {{-- Marketplace --}}
    <section id="marketplace" class="section scroll-mt-24 bg-ink text-white">
        <div class="container-page grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div>
                <span class="eyebrow border-white/15 bg-white/10 text-white/90" data-reveal>Marketplace</span>

                <h2 class="mt-5 text-3xl font-bold leading-[1.12] tracking-[-0.025em] text-white sm:text-4xl lg:text-[2.75rem]" data-reveal style="--reveal-delay: 80ms">
                    Suku cadang lengkap, stoknya selalu jelas.
                </h2>

                <p class="mt-5 max-w-xl text-base leading-relaxed text-white/70 sm:text-lg" data-reveal style="--reveal-delay: 140ms">
                    Belanja dari partshop resmi atau bengkel mitra. Transaksi offline pun tetap tercatat,
                    jadi stok gudang selalu sinkron dengan yang benar-benar terjadi.
                </p>

                <ul class="mt-7 space-y-3" data-reveal style="--reveal-delay: 200ms">
                    @foreach ([
                        'Beli suku cadang dari partshop resmi dan bengkel mitra.',
                        'Pembelian offline di toko tetap tercatat lengkap dengan nota.',
                        'Stok punya status jelas: tersedia, ditahan, terpakai, atau terjual.',
                        'Bengkel bisa menonaktifkan marketplace kapan saja.',
                    ] as $item)
                        <li class="flex items-start gap-3 text-sm text-white/80">
                            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-brand-500/20 text-brand-300">
                                <x-icon name="check" class="size-3" />
                            </span>
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative" data-reveal style="--reveal-delay: 160ms">
                <div class="absolute -inset-4 -z-10 rounded-[2.5rem] bg-brand-500/20 blur-3xl"></div>

                <div class="rounded-[2rem] border border-white/10 bg-white/[0.04] p-5 shadow-2xl">
                    <div class="relative flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-white">Katalog suku cadang</p>
                            <p class="mt-1 text-[11px] text-white/50">Cari, cek stok, lalu pesan.</p>
                            <span class="mt-3 inline-flex rounded-full bg-white/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-white/60">
                                Tersinkron
                            </span>
                        </div>

                        <picture>
                            <source srcset="{{ asset('mascot-search-800.webp') }}" type="image/webp">
                            <img
                                src="{{ asset('mascot-search-800.png') }}"
                                alt="Maskot Service Ride sedang memeriksa katalog suku cadang"
                                class="-my-8 -mr-3 w-24 shrink-0 drop-shadow-lg sm:w-28"
                                width="800"
                                height="800"
                                loading="lazy"
                            >
                        </picture>
                    </div>

                    <div class="mt-4 space-y-3">
                        @foreach ([
                            ['Oli mesin', 'Stok gudang', 'Tersedia', 'bg-emerald-500/15 text-emerald-300'],
                            ['Kampas rem', 'Stok gudang', 'Ditahan', 'bg-amber-500/15 text-amber-300'],
                            ['Filter udara', 'Stok gudang', 'Terjual', 'bg-white/10 text-white/60'],
                        ] as [$name, $meta, $status, $statusClass])
                            <div class="flex items-center gap-3 rounded-2xl bg-white/[0.06] p-3">
                                <span class="grid size-10 place-items-center rounded-xl bg-white/10 text-white/70">
                                    <x-icon name="box" class="size-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-white">{{ $name }}</p>
                                    <p class="text-[11px] text-white/50">{{ $meta }}</p>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex items-center gap-2 rounded-2xl border border-white/10 bg-white/[0.03] p-3 text-[11px] leading-relaxed text-white/60">
                        <x-icon name="store" class="size-4 shrink-0 text-brand-400" />
                        Pembelian offline tetap tercatat dengan nota digital.
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Mitra banner --}}
    <section class="section">
        <div class="container-page">
            <div data-reveal class="relative overflow-hidden rounded-[2.5rem] border border-brand-100 bg-brand-50 p-8 sm:p-10 lg:p-12">
                <div class="pointer-events-none absolute -right-16 -top-16 size-64 rounded-full bg-brand-100/80 blur-2xl"></div>

                <div class="relative grid items-center gap-8 lg:grid-cols-[1.5fr_0.5fr]">
                    <div>
                        <span class="eyebrow">Untuk mitra bengkel</span>

                        <h2 class="heading-lg mt-4">Punya bengkel? Kelola semuanya dari satu dashboard.</h2>

                        <p class="lead mt-3 max-w-xl">
                            Booking, pickup, stok gudang, sampai marketplace suku cadang. Semua tim Anda
                            punya akses sesuai perannya masing-masing.
                        </p>

                        <ul class="mt-5 grid gap-2 text-sm text-ink-soft sm:grid-cols-2">
                            @foreach ([
                                'Approval booking & promosi',
                                'Manajemen stok multi-status',
                                'Marketplace online & offline',
                                'Rekap operasional bengkel',
                            ] as $item)
                                <li class="flex items-center gap-2">
                                    <x-icon name="check" class="size-4 shrink-0 text-brand-600" />
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="{{ route('mitra') }}" class="btn-dark">
                                Selengkapnya
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                            <a href="#" data-cta="mitra-register" class="btn-outline">Daftar Gratis</a>
                        </div>
                    </div>

                    <picture>
                        <source srcset="{{ asset('mascot-point-800.webp') }}" type="image/webp">
                        <img
                            src="{{ asset('mascot-point-800.png') }}"
                            alt="Maskot Service Ride mengajak bergabung sebagai mitra"
                            class="mx-auto w-40 drop-shadow-xl sm:w-52 lg:w-full lg:max-w-[240px]"
                            width="800"
                            height="800"
                            loading="lazy"
                        >
                    </picture>
                </div>
            </div>
        </div>
    </section>

    {{-- Download CTA --}}
    <section class="pb-16 sm:pb-20 lg:pb-28">
        <div class="container-page">
            <div data-reveal class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 px-6 py-12 text-white shadow-lg shadow-ink/10 sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-12 lg:py-14">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(255,255,255,0.32),transparent_55%)]"></div>

                <div class="relative max-w-xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-white/90 backdrop-blur">
                        <x-icon name="sparkles" class="size-4" />
                        Aplikasi Service Ride
                    </span>

                    <h2 class="mt-4 text-3xl font-bold leading-tight tracking-[-0.02em] sm:text-4xl">
                        Belum punya aplikasi Service Ride?
                    </h2>

                    <p class="mt-3 text-base leading-relaxed text-white/80">
                        Unduh sekarang dan mulai booking servis pertamamu. Kendaraan dijemput, harga transparan,
                        suku cadang lengkap.
                    </p>

                    <div class="mt-7">
                        <x-landing.app-badges />
                    </div>
                </div>

                <div class="relative mx-auto mt-10 hidden w-56 shrink-0 sm:block lg:mt-0">
                    <div class="absolute -inset-6 -z-10 rounded-full bg-white/20 blur-2xl"></div>

                    <div class="rounded-[2.6rem] border-[6px] border-white/25 bg-white/10 p-3 shadow-xl backdrop-blur">
                        <div class="rounded-[2rem] bg-white p-4 text-ink">
                            <div class="mx-auto h-1.5 w-10 rounded-full bg-line"></div>

                            <div class="mt-4 flex items-center gap-2">
                                <span class="grid size-8 place-items-center rounded-xl bg-brand-500 text-white">
                                    <x-icon name="gear" class="size-4" />
                                </span>
                                <div>
                                    <p class="text-[10px] text-ink-soft">Service Ride</p>
                                    <p class="text-xs font-semibold">Booking servis</p>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2">
                                <div class="flex items-center gap-2 rounded-xl bg-brand-50 p-2">
                                    <x-icon name="calendar" class="size-4 shrink-0 text-brand-600" />
                                    <span class="text-[11px] font-semibold text-ink">Booking servis</span>
                                </div>
                                <div class="flex items-center gap-2 rounded-xl bg-surface-alt p-2">
                                    <x-icon name="truck" class="size-4 shrink-0 text-ink-soft" />
                                    <span class="text-[11px] font-semibold text-ink">Driver menjemput</span>
                                </div>
                                <div class="flex items-center gap-2 rounded-xl bg-surface-alt p-2">
                                    <x-icon name="box" class="size-4 shrink-0 text-ink-soft" />
                                    <span class="text-[11px] font-semibold text-ink">Suku cadang</span>
                                </div>
                            </div>

                            <div class="mt-4 rounded-xl bg-brand-500 py-2 text-center text-[11px] font-semibold text-white">
                                Unduh aplikasi
                            </div>

                            <p class="mt-2 text-center text-[10px] text-ink-soft">Gratis di App Store &amp; Play Store</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="section scroll-mt-24 bg-surface-alt">
        <div class="container-page grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
            <x-landing.section-heading
                eyebrow="FAQ"
                title="Pertanyaan yang sering ditanyakan"
                description="Belum menemukan jawabannya? Hubungi tim kami lewat menu bantuan di aplikasi."
            />

            <div class="space-y-3">
                <x-landing.faq-item question="Bagaimana cara booking servis?">
                    Buka aplikasi Service Ride, pilih bengkel, isi data kendaraan dan keluhan, lalu tentukan jadwal.
                    Setelah itu Anda akan mendapat pembaruan status booking.
                </x-landing.faq-item>

                <x-landing.faq-item question="Apa bedanya pickup dan datang ke bengkel?">
                    Pickup berarti kendaraan dijemput driver dan dikenakan biaya jasa jemput di awal.
                    Datang langsung ke bengkel tidak ada biaya di awal, cukup bawa kendaraan Anda.
                </x-landing.faq-item>

                <x-landing.faq-item question="Kapan saya tahu harga servisnya?">
                    Harga dan estimasi waktu diberikan setelah mekanik melakukan inspeksi. Anda bisa meninjau
                    rincian estimasi lalu menyetujuinya sebelum pengerjaan dimulai.
                </x-landing.faq-item>

                <x-landing.faq-item question="Apakah bisa beli suku cadang saja?">
                    Bisa. Marketplace Service Ride menjual suku cadang dari partshop resmi dan bengkel mitra,
                    termasuk oli dan perlengkapan perawatan lainnya.
                </x-landing.faq-item>

                <x-landing.faq-item question="Metode pembayaran apa yang didukung?">
                    Pembayaran dapat dilakukan tunai, transfer bank, e-wallet, maupun kartu.
                </x-landing.faq-item>

                <x-landing.faq-item question="Bagaimana cara jadi mitra bengkel?">
                    Daftar melalui halaman <a href="{{ route('mitra') }}" class="font-semibold text-brand-700 underline underline-offset-4">Mitra</a>.
                    Setelah data bengkel diverifikasi dan disetujui, akun owner bisa langsung login.
                </x-landing.faq-item>
            </div>
        </div>
    </section>
@endsection
