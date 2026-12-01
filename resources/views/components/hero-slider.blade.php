@props(['slides'])
{{--
    Header slider: autoplay (paused on hover/focus and for reduced motion), arrows, dots, keyboard and swipe.
    Slides are managed in Admin → Slider. Only the first image loads eagerly.
--}}
<section x-data="heroSlider({{ $slides->count() }})" x-init="start()"
         @mouseenter="pause()" @mouseleave="start()" @focusin="pause()" @focusout="start()"
         @keydown.arrow-left.prevent="prev()" @keydown.arrow-right.prevent="next()"
         @touchstart.passive="touch($event.touches[0].clientX)" @touchend.passive="swipe($event.changedTouches[0].clientX)"
         class="relative overflow-hidden rounded-[var(--radius-card)] bg-ink-100" aria-roledescription="carousel" aria-label="Kazinst">
    <div class="flex transition-transform duration-700 ease-[var(--ease-out-quart)]" :style="`transform: translateX(-${index * 100}%)`">
        @foreach ($slides as $i => $slide)
            @php($href = $slide->href())
            <div class="relative flex w-full shrink-0 flex-col" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $slides->count() }}" :aria-hidden="index !== {{ $i }}">
                <img src="{{ media_url($slide->image, 1200) }}"
                     srcset="{{ media_url($slide->image, 480) }} 480w, {{ media_url($slide->image, 800) }} 800w, {{ media_url($slide->image, 1200) }} 1200w"
                     sizes="(min-width: 1280px) 800px, (min-width: 1024px) 62vw, 100vw"
                     alt="{{ $slide->image_alt ?: $slide->title }}" width="1200" height="696"
                     @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"
                     class="aspect-[1200/696] w-full object-cover">
                @if ($slide->title)
                    {{-- Phones: text in a panel under the whole image; larger screens: over the image. --}}
                    <div class="flex-1 bg-ink-950 sm:absolute sm:inset-0 sm:flex sm:items-center sm:bg-transparent sm:bg-gradient-to-r sm:from-black/65 sm:via-black/25 sm:to-transparent">
                        <div class="max-w-xl px-5 pb-12 pt-4 text-white sm:px-16 sm:py-10 lg:px-20">
                            <p class="font-display text-lg font-bold leading-tight text-white sm:text-2xl xl:text-3xl">{{ $slide->title }}</p>
                            @if ($slide->subtitle)
                                <p class="mt-2 hidden text-sm text-white/85 sm:block sm:text-base">{{ $slide->subtitle }}</p>
                            @endif
                            @if ($href && $slide->button_label)
                                <a href="{{ $href }}" class="btn-primary mt-3 uppercase sm:mt-6" tabindex="{{ $i === 0 ? '0' : '-1' }}" :tabindex="index === {{ $i }} ? 0 : -1">{{ $slide->button_label }} <x-icon name="arrow-right" class="size-4" /></a>
                            @endif
                        </div>
                    </div>
                @elseif ($href)
                    <a href="{{ $href }}" class="absolute inset-0" aria-label="{{ $slide->image_alt ?: 'Kazinst' }}"></a>
                @endif
            </div>
        @endforeach
    </div>

    @if ($slides->count() > 1)
        <button type="button" @click="prev()" class="absolute left-2 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white/85 sm:grid text-ink-900 shadow-sm transition hover:bg-white sm:left-4" aria-label="{{ __('shop.slider_prev') }}">
            <x-icon name="chevron-right" class="size-5 rotate-180" />
        </button>
        <button type="button" @click="next()" class="absolute right-2 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white/85 sm:grid text-ink-900 shadow-sm transition hover:bg-white sm:right-4" aria-label="{{ __('shop.slider_next') }}">
            <x-icon name="chevron-right" class="size-5" />
        </button>
        <div class="absolute inset-x-0 bottom-3 flex justify-center gap-2">
            @foreach ($slides as $i => $slide)
                <button type="button" @click="go({{ $i }})" class="group grid h-8 place-items-center px-1" aria-label="{{ __('shop.slider_go', ['n' => $i + 1]) }}" :aria-current="index === {{ $i }}"><span class="block h-1.5 rounded-full transition-all" :class="index === {{ $i }} ? 'w-7 bg-ember-500' : 'w-3 bg-white/70 group-hover:bg-white'"></span></button>
            @endforeach
        </div>
    @endif
</section>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('heroSlider', (count, delay = 5500) => ({
                index: 0,
                timer: null,
                x: null,
                start() {
                    this.pause();
                    if (count > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.timer = setInterval(() => this.next(), delay);
                    }
                },
                pause() { clearInterval(this.timer); this.timer = null; },
                go(i) { this.index = (i + count) % count; },
                next() { this.go(this.index + 1); },
                prev() { this.go(this.index - 1); },
                touch(x) { this.x = x; this.pause(); },
                swipe(x) {
                    if (this.x !== null && Math.abs(x - this.x) > 40) { x < this.x ? this.next() : this.prev(); }
                    this.x = null;
                    this.start();
                },
            }));
        });
    </script>
@endonce
