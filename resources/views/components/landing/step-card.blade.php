@props([
    'number',
    'title',
    'description' => null,
])

<div data-reveal class="relative rounded-3xl border border-line bg-white p-6 transition duration-300 hover:border-brand-200">
    <div class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-500 text-sm font-bold text-white shadow-lg shadow-brand-500/30">
            {{ $number }}
        </span>
        <h3 class="font-semibold text-ink">{{ $title }}</h3>
    </div>

    @if ($description)
        <p class="mt-3 text-sm leading-relaxed text-ink-soft">{{ $description }}</p>
    @endif
</div>
