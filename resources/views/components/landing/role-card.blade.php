@props([
    'icon' => 'users',
    'title',
    'description' => null,
])

<article data-reveal class="group rounded-3xl border border-line bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-brand-200 hover:shadow-[0_28px_60px_-36px_rgba(175,20,34,0.4)]">
    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 transition duration-300 group-hover:bg-brand-500 group-hover:text-white">
        <x-icon :name="$icon" class="size-5" />
    </span>

    <h3 class="mt-4 text-base font-semibold text-ink">{{ $title }}</h3>

    @if ($description)
        <p class="mt-2 text-sm leading-relaxed text-ink-soft">{{ $description }}</p>
    @endif
</article>
