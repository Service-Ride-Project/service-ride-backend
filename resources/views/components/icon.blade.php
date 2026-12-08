@props(['name' => 'check', 'class' => 'size-5'])

@php
    /**
     * Solar icon set (linear style) via @iconify-json/solar + @iconify/tailwind4.
     * Keep the class names literal so Tailwind can detect them at build time.
     */
    $icons = [
        'calendar' => 'icon-[solar--calendar-linear]',
        'truck' => 'icon-[solar--delivery-linear]',
        'box' => 'icon-[solar--box-linear]',
        'receipt' => 'icon-[solar--bill-list-linear]',
        'chart' => 'icon-[solar--chart-linear]',
        'store' => 'icon-[solar--shop-linear]',
        'users' => 'icon-[solar--users-group-two-rounded-linear]',
        'shield' => 'icon-[solar--shield-check-linear]',
        'gear' => 'icon-[solar--settings-linear]',
        'warehouse' => 'icon-[solar--garage-linear]',
        'steering' => 'icon-[solar--wheel-linear]',
        'download' => 'icon-[solar--download-linear]',
        'check' => 'icon-[solar--check-circle-linear]',
        'menu' => 'icon-[solar--hamburger-menu-linear]',
        'close' => 'icon-[solar--close-linear]',
        'chevron-down' => 'icon-[solar--alt-arrow-down-linear]',
        'sparkles' => 'icon-[solar--stars-linear]',
        'wallet' => 'icon-[solar--wallet-linear]',
        'map-pin' => 'icon-[solar--map-point-linear]',
        'arrow-right' => 'icon-[solar--arrow-right-linear]',
        'arrow-up-right' => 'icon-[solar--arrow-right-up-linear]',
        'phone' => 'icon-[solar--phone-calling-linear]',
        'clock' => 'icon-[solar--clock-circle-linear]',
    ];
@endphp

<span
    {{ $attributes->merge([
        'class' => $class.' '.($icons[$name] ?? $icons['check']).' inline-block shrink-0',
        'aria-hidden' => 'true',
    ]) }}
></span>
