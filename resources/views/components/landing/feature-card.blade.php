@props([
    'icon' => 'check',
    'title',
    'description' => null,
    'tone' => 'brand',
])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600',
        'ink' => 'bg-ink text-white',
        'amber' => 'bg-amber-50 text-amber-600',
        'sky' => 'bg-sky-50 text-sky-600',
    ];
@endphp

<article data-reveal class="card card-hover">
    <span @class(['inline-flex size-12 items-center justify-center rounded-2xl', $tones[$tone] ?? $tones['brand']])>
        <x-icon :name="$icon" class="size-6" />
    </span>

    <h3 class="heading-md mt-5">{{ $title }}</h3>

    @if ($description)
        <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $description }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</article>
