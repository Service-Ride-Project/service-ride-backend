@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'align' => 'left',
])

<div @class([
    'max-w-2xl',
    'mx-auto text-center' => $align === 'center',
])>
    @if ($eyebrow)
        <span class="eyebrow" data-reveal>{{ $eyebrow }}</span>
    @endif

    <h2 data-reveal style="--reveal-delay: 80ms" @class(['heading-lg', 'mt-5' => (bool) $eyebrow])>
        {{ $title }}
    </h2>

    @if ($description)
        <p data-reveal style="--reveal-delay: 140ms" @class(['lead', 'mt-4' => true])>
            {{ $description }}
        </p>
    @endif
</div>
