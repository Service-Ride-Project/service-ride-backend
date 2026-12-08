@props(['question'])

<details data-reveal class="group rounded-2xl border border-line bg-white px-5 py-4 transition duration-300 open:border-brand-200 open:bg-brand-50/40">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-left text-sm font-semibold text-ink marker:content-none [&::-webkit-details-marker]:hidden">
        {{ $question }}

        <span class="grid size-8 shrink-0 place-items-center rounded-full border border-line bg-white text-ink-soft transition duration-300 group-open:rotate-180 group-open:border-brand-200 group-open:text-brand-600">
            <x-icon name="chevron-down" class="size-4" />
        </span>
    </summary>

    <div class="pt-3 text-sm leading-relaxed text-ink-soft">
        {{ $slot }}
    </div>
</details>
