<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', config('app.name', 'Service Ride'))</title>
        <meta name="description" content="@yield('description', 'Service Ride menghubungkan bengkel dan pelanggan lewat booking online, penjemputan kendaraan, manajemen gudang, dan marketplace suku cadang.')">

        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
        <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <meta name="theme-color" content="#F8262B">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Service Ride">
        <meta property="og:title" content="@yield('title', 'Service Ride')">
        <meta property="og:description" content="@yield('description', 'Booking servis, penjemputan kendaraan, manajemen gudang, dan marketplace suku cadang dalam satu aplikasi.')">
        <meta property="og:image" content="{{ asset('mascot-720.png') }}">
        <meta name="twitter:card" content="summary_large_image">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

        <script>
            document.documentElement.classList.add('js');
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface font-sans text-ink antialiased">
        <div
            data-scroll-progress
            class="fixed inset-x-0 top-0 z-[60] h-0.5 origin-left scale-x-0 bg-brand-500"
            aria-hidden="true"
        ></div>

        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-full focus:bg-ink focus:px-5 focus:py-3 focus:text-sm focus:font-semibold focus:text-white"
        >
            Lewati ke konten
        </a>

        <x-landing.navbar :variant="request()->routeIs('mitra') ? 'mitra' : 'user'" />

        <main id="konten">
            @yield('content')
        </main>

        <x-landing.footer />
    </body>
</html>
