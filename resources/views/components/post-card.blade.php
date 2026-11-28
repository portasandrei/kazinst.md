@props(['post', 'featured' => false])
{{-- Blog article teaser: cover image (or brand placeholder), date, title, summary. --}}
<article @class(['group relative flex flex-col overflow-hidden rounded-[var(--radius-card)] bg-white ring-1 ring-ink-200/70 transition hover:ring-ember-400',
    'sm:col-span-2 lg:grid lg:grid-cols-2' => $featured])>
    <div @class(['relative overflow-hidden bg-ink-950', 'aspect-[16/9]' => ! $featured, 'aspect-[16/9] lg:aspect-auto lg:min-h-72' => $featured])>
        @if ($cover = $post->coverUrl($featured ? 960 : 640))
            <img src="{{ $cover }}" alt="" width="640" height="360" loading="{{ $featured ? 'eager' : 'lazy' }}"
                 class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="absolute inset-0 grid place-items-center bg-[radial-gradient(circle_at_30%_20%,var(--color-ember-500),var(--color-ink-950)_70%)]">
                <x-icon name="flame" class="size-12 text-white/80" />
            </div>
        @endif
    </div>
    <div @class(['flex flex-1 flex-col p-5', 'lg:justify-center lg:p-8' => $featured])>
        @if ($date = $post->date())
            <time datetime="{{ $date->toDateString() }}" class="text-xs font-medium uppercase tracking-wide text-ink-500">{{ $date->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</time>
        @endif
        <h2 @class(['mt-2 font-semibold text-ink-950 group-hover:text-ember-700', 'text-lg' => ! $featured, 'text-xl sm:text-2xl' => $featured])>
            <a href="{{ $post->url() }}" class="after:absolute after:inset-0">{{ $post->title }}</a>
        </h2>
        @if ($summary = $post->summary($featured ? 260 : 150))
            <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $summary }}</p>
        @endif
        <span class="mt-auto inline-flex items-center gap-1.5 pt-4 text-sm font-semibold text-ember-700">{{ __('shop.read_more') }} <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" /></span>
    </div>
</article>
