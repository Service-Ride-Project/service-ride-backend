@extends('layouts.app')

@section('title', 'Untuk Mitra — Service Ride')
@section('description', 'Daftar gratis sebagai mitra bengkel Service Ride. Kelola booking, pickup, stok gudang, marketplace suku cadang, dan tim Anda dari satu dashboard.')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[32rem] bg-gradient-to-b from-brand-50 via-brand-50/40 to-surface"></div>

        <div class="container-page grid items-center gap-10 py-10 sm:py-14 lg:grid-cols-2 lg:gap-14 lg:py-20">
            <div class="relative z-10">
                <span class="eyebrow" data-reveal>Untuk mitra bengkel</span>

                <h1 class="heading-xl mt-5" data-reveal style="--reveal-delay: 80ms">
                    Bawa bengkel Anda ke satu aplikasi.
                </h1>

                <p class="lead mt-5 max-w-xl" data-reveal style="--reveal-delay: 140ms">
                    Dari booking dan pickup, manajemen gudang, sampai marketplace suku cadang — kelola seluruh
                    operasional bengkel dan tim Anda dari satu dashboard.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3" data-reveal style="--reveal-delay: 200ms">
                    <a href="#" data-cta="mitra-register" class="btn-primary">
                        Daftar Gratis
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                    <a href="#" data-cta="mitra-login" class="btn-outline">Masuk</a>
                </div>

                <p class="mt-4 inline-flex items-center gap-2 text-sm text-ink-soft" data-reveal style="--reveal-delay: 260ms">
                    <x-icon name="shield" class="size-4 text-brand-600" />
                    Pendaftaran gratis. Akun aktif setelah disetujui tim Service Ride.
                </p>
            </div>

            <div class="relative mx-auto w-full max-w-md lg:max-w-lg" data-reveal style="--reveal-delay: 180ms">
                <div class="absolute -inset-6 -z-10 rounded-[3rem] bg-gradient-to-br from-brand-100 via-white to-brand-50 blur-2xl"></div>

                <div class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 p-6 shadow-xl shadow-ink/15 sm:p-8">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_25%_15%,rgba(255,255,255,0.35),transparent_55%)]"></div>

                    <div class="relative flex items-center justify-between text-xs font-semibold text-white/90">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 backdrop-blur">
                            <span class="size-1.5 rounded-full bg-white"></span>
                            Dashboard mitra
                        </span>
                        <span class="uppercase tracking-[0.2em] text-white/60">Service Ride</span>
                    </div>

                    <div class="relative mt-4 flex flex-col items-center gap-4 sm:flex-row">
                        <picture class="shrink-0">
                            <source srcset="{{ asset('mascot-point-800.webp') }}" type="image/webp">
                            <img
                                src="{{ asset('mascot-point-800.png') }}"
                                alt="Maskot Service Ride mengarahkan ke dashboard mitra"
                                class="w-28 drop-shadow-md sm:w-40"
                                width="800"
                                height="800"
                                fetchpriority="high"
                            >
                        </picture>

                        <div class="w-full min-w-0 flex-1 rounded-2xl bg-white p-4 shadow-sm">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-soft">Ringkasan hari ini</p>

                            <div class="mt-3 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs text-ink">Booking masuk</span>
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700">Baru</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs text-ink">Menunggu approval</span>
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Pending</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs text-ink">Stok ditahan</span>
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700">Held</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative mt-5 flex flex-wrap gap-2 text-[11px] font-semibold text-white">
                        @foreach (['Owner', 'Operation', 'Mekanik', 'Gudang', 'Driver'] as $role)
                            <span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">{{ $role }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Keunggulan --}}
    <section id="keunggulan" class="section scroll-mt-24 bg-surface-alt">
        <div class="container-page">
            <x-landing.section-heading
                eyebrow="Keunggulan"
                title="Operasional bengkel yang lebih rapi dan terukur"
                description="Semua proses tercatat, semua tim punya akses sesuai perannya, dan pelanggan bisa memantau progres."
            />

            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-landing.feature-card
                    icon="calendar"
                    title="Booking & pickup"
                    description="Terima booking online, atur penjemputan kendaraan, dan tugaskan driver langsung dari dashboard."
                />
                <x-landing.feature-card
                    icon="warehouse"
                    title="Manajemen gudang"
                    description="Stok punya status jelas: tersedia, ditahan saat masuk estimasi, terpakai, atau terjual."
                    tone="ink"
                />
                <x-landing.feature-card
                    icon="store"
                    title="Marketplace online & offline"
                    description="Jual suku cadang lewat marketplace, atau catat penjualan offline lengkap dengan nota digital."
                    tone="amber"
                />
                <x-landing.feature-card
                    icon="users"
                    title="Multi-role dalam satu tim"
                    description="Owner, operation, mekanik, gudang, dan driver mendapat tampilan serta hak akses masing-masing."
                    tone="sky"
                />
                <x-landing.feature-card
                    icon="receipt"
                    title="Estimasi & kwitansi"
                    description="Mekanik mengirim estimasi harga dan waktu, pelanggan menyetujui, lalu kwitansi dibuat otomatis."
                />
                <x-landing.feature-card
                    icon="chart"
                    title="Rekap operasional"
                    description="Pantau aktivitas booking, transaksi, dan kondisi stok untuk mengambil keputusan lebih cepat."
                    tone="ink"
                />
            </div>
        </div>
    </section>

    {{-- Role --}}
    <section id="role" class="section scroll-mt-24">
        <div class="container-page">
            <x-landing.section-heading
                eyebrow="Role mitra"
                title="Satu bengkel, lima peran yang saling terhubung"
                description="Atur akses karyawan sesuai tanggung jawabnya. Owner tetap memegang kendali penuh."
                align="center"
            />

            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <x-landing.role-card
                    icon="shield"
                    title="Owner"
                    description="Memantau rekapan keuangan dan gudang, serta mendaftarkan akun karyawan."
                />
                <x-landing.role-card
                    icon="gear"
                    title="Operation"
                    description="Approval booking, chat pelanggan, promosi, dan pengaturan diskon."
                />
                <x-landing.role-card
                    icon="steering"
                    title="Mekanik"
                    description="Inspeksi kendaraan, memberi estimasi harga dan waktu, serta menahan suku cadang."
                />
                <x-landing.role-card
                    icon="warehouse"
                    title="Gudang"
                    description="Mengatur stok, memproses order marketplace, dan mencatat penjualan offline."
                />
                <x-landing.role-card
                    icon="map-pin"
                    title="Driver"
                    description="Menjemput dan mengantar kendaraan pelanggan sesuai jadwal booking."
                />
            </div>
        </div>
    </section>

    {{-- Cara daftar --}}
    <section id="cara-daftar" class="section scroll-mt-24 bg-surface-alt">
        <div class="container-page grid gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:items-center lg:gap-16">
            <div>
                <x-landing.section-heading
                    eyebrow="Cara daftar"
                    title="Mulai gratis dalam empat langkah"
                    description="Prosesnya singkat. Setelah disetujui, Anda bisa langsung mengatur bengkel dan mengundang tim."
                />

                <div class="mt-7 flex items-center gap-3 rounded-2xl border border-brand-100 bg-white p-4" data-reveal style="--reveal-delay: 160ms">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600">
                        <x-icon name="clock" class="size-5" />
                    </span>
                    <p class="text-sm leading-relaxed text-ink-soft">
                        Selama status masih <span class="font-semibold text-ink">Pending</span>, akun belum bisa login.
                        Anda akan dihubungi setelah proses verifikasi selesai.
                    </p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-landing.step-card
                    number="1"
                    title="Isi data bengkel"
                    description="Lengkapi data bengkel dan akun owner lewat formulir pendaftaran mitra."
                />
                <x-landing.step-card
                    number="2"
                    title="Verifikasi"
                    description="Tim Service Ride meninjau kelengkapan dan keabsahan data bengkel Anda."
                />
                <x-landing.step-card
                    number="3"
                    title="Akun disetujui"
                    description="Setelah disetujui, akun owner aktif dan bisa masuk ke dashboard."
                />
                <x-landing.step-card
                    number="4"
                    title="Atur tim & mulai"
                    description="Tambahkan akun karyawan sesuai role, lalu mulai terima booking."
                />
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="section scroll-mt-24">
        <div class="container-page grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
            <x-landing.section-heading
                eyebrow="FAQ mitra"
                title="Hal yang sering ditanyakan mitra"
                description="Masih ada pertanyaan lain? Tim kami siap membantu proses pendaftaran Anda."
            />

            <div class="space-y-3">
                <x-landing.faq-item question="Apakah benar daftar mitra gratis?">
                    Ya. Pendaftaran mitra bengkel tidak dikenakan biaya. Anda hanya perlu melengkapi data
                    bengkel dan menunggu proses verifikasi.
                </x-landing.faq-item>

                <x-landing.faq-item question="Berapa lama proses persetujuan?">
                    Tim Service Ride meninjau setiap pendaftaran. Anda akan mendapat kabar setelah data
                    bengkel selesai diverifikasi.
                </x-landing.faq-item>

                <x-landing.faq-item question="Apakah marketplace bisa dinonaktifkan?">
                    Bisa. Pemilik bengkel dapat menonaktifkan fitur marketplace jika tidak ingin menjual
                    suku cadang secara online.
                </x-landing.faq-item>

                <x-landing.faq-item question="Siapa saja yang bisa punya akun di bengkel saya?">
                    Owner dapat menambahkan akun operation, mekanik, gudang, dan driver. Setiap role punya
                    akses yang berbeda sesuai tugasnya.
                </x-landing.faq-item>

                <x-landing.faq-item question="Apakah stok gudang tersinkron dengan transaksi?">
                    Ya. Setiap perubahan stok tercatat, termasuk barang yang ditahan untuk estimasi servis
                    dan penjualan offline di toko.
                </x-landing.faq-item>

                <x-landing.faq-item question="Bagaimana jika pendaftaran saya ditolak?">
                    Anda akan menerima catatan peninjauan. Silakan perbaiki data yang diminta lalu ajukan
                    kembali pendaftaran mitra.
                </x-landing.faq-item>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="pb-16 sm:pb-20 lg:pb-28">
        <div class="container-page">
            <div data-reveal class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 px-6 py-12 text-white shadow-lg shadow-ink/10 sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-12 lg:py-14">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(255,255,255,0.32),transparent_55%)]"></div>

                <div class="relative max-w-xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-white/90 backdrop-blur">
                        <x-icon name="sparkles" class="size-4" />
                        Gratis untuk mitra
                    </span>

                    <h2 class="mt-4 text-3xl font-bold leading-tight tracking-[-0.02em] sm:text-4xl">
                        Siap bawa bengkel Anda ke Service Ride?
                    </h2>

                    <p class="mt-3 text-base leading-relaxed text-white/80">
                        Daftar sekarang, lengkapi data bengkel, dan mulai kelola operasional dengan lebih rapi.
                    </p>

                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="#" data-cta="mitra-register" class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-brand-700 transition duration-300 hover:-translate-y-0.5 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-600">
                            Daftar Gratis
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                        <a href="#" data-cta="mitra-login" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/40 px-6 py-3 text-sm font-semibold text-white transition duration-300 hover:-translate-y-0.5 hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-600">
                            Masuk
                        </a>
                    </div>
                </div>

                <img
                    src="{{ asset('mascot-720.png') }}"
                    alt="Maskot Service Ride"
                    class="relative mx-auto mt-10 w-44 drop-shadow-xl sm:w-56 lg:mt-0 lg:w-64"
                    width="720"
                    height="720"
                    loading="lazy"
                >
            </div>
        </div>
    </section>
@endsection
