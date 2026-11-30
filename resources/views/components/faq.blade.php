@props(['items' => [], 'title' => null])
{{-- $items: [[question, answer], ...] — visible FAQ; pair it with SeoContent::faqJsonLd() in the page head. --}}
@if ($items)
    <section {{ $attributes->merge(['class' => 'max-w-3xl']) }}>
        <h2 class="text-xl font-semibold text-ink-950">{{ $title ?? __('shop.faq') }}</h2>
        <div class="mt-4 divide-y divide-ink-100 rounded-2xl bg-white ring-1 ring-ink-200/70">
            @foreach ($items as [$q, $a])
                <details class="group px-4 py-1" @if ($loop->first) open @endif>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 py-2 font-medium text-ink-900 [&::-webkit-details-marker]:hidden">
                        <h3 class="text-[0.95rem] font-medium" style="font-family: var(--font-sans); letter-spacing: 0">{{ $q }}</h3>
                        <x-icon name="chevron-down" class="size-4 shrink-0 text-ink-400 transition group-open:rotate-180" />
                    </summary>
                    <p class="pb-3 text-sm leading-relaxed text-ink-700">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endif
