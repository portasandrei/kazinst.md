<div x-data="{ open: @entangle('open'), pending: '', typing: false, confirmRestart: false }" @open-chat.window="open = true"
     x-init="setInterval(() => { if (open && !pending && $wire.sessionId && !document.hidden) $wire.refreshMessages() }, 5000)"
     {{-- On phones the launcher hides while the visitor types in a page form, so it never covers a field. --}}
     @focusin.window="typing = window.innerWidth < 640 && ! $el.contains($event.target) && $event.target.matches('input:not([type=checkbox]):not([type=radio]), textarea, select')" @focusout.window="typing = false" class="fixed bottom-4 right-4 z-[45] sm:bottom-6 sm:right-6">
    @if ($enabled)
        {{-- Launcher --}}
        <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="kz-chat" aria-label="{{ __('shop.chat_title') }}"
                class="group flex h-14 items-center gap-2 rounded-full bg-ink-950 px-3.5 text-white sm:pl-4 sm:pr-5 shadow-[var(--shadow-pop)] transition hover:bg-ink-900 active:scale-95"
                x-show="!open && !typing" x-transition.opacity>
            <span class="relative grid size-7 place-items-center rounded-full bg-ember-500"><x-icon name="chat" class="size-4" />
                <span class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-moss-600 ring-2 ring-ink-950"></span></span>
            <span class="hidden text-sm font-semibold sm:inline">{{ __('shop.chat_title') }}</span>
        </button>

        {{-- Panel --}}
        <section id="kz-chat" x-show="open" x-cloak x-transition:enter="transition duration-300 ease-[var(--ease-out-quart)]" x-transition:enter-start="translate-y-4 opacity-0"
                 class="fixed inset-0 flex flex-col overflow-hidden bg-white sm:relative sm:inset-auto sm:h-[36rem] sm:max-h-[calc(100vh-3rem)] sm:w-[24rem] sm:rounded-3xl sm:shadow-[var(--shadow-pop)] sm:ring-1 sm:ring-ink-200"
                 aria-label="{{ __('shop.chat_title') }}">
            <header class="flex items-center gap-3 bg-ink-950 px-4 py-3.5 text-white">
                <span class="grid size-9 place-items-center rounded-full bg-ember-500"><x-icon name="flame" class="size-5" /></span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold">{{ __('shop.chat_title') }}</p>
                    <p class="flex items-center gap-1.5 truncate text-xs text-ink-300"><span class="size-1.5 shrink-0 rounded-full bg-moss-600"></span>{{ __('shop.chat_subtitle') }}</p>
                </div>
                @if ($messages->isNotEmpty() || $form)
                    <button type="button" @click="confirmRestart = true" aria-haspopup="dialog" class="grid size-9 place-items-center rounded-full hover:bg-white/10" title="{{ __('shop.chat_restart') }}" aria-label="{{ __('shop.chat_restart') }}"><x-icon name="refresh" class="size-[1.1rem]" /></button>
                @endif
                <button type="button" wire:click="askContact" class="chip bg-white/10 px-2.5 py-1.5 text-white hover:bg-white/20 sm:px-3" aria-label="{{ __('shop.chat_call_me') }}"><x-icon name="phone" class="size-3.5" /> <span class="hidden sm:inline">{{ __('shop.chat_call_me') }}</span></button>
                <button type="button" @click="open = false" class="grid size-9 place-items-center rounded-full hover:bg-white/10" aria-label="Close"><x-icon name="x" /></button>
            </header>

            <div class="flex-1 space-y-3 overflow-y-auto bg-ink-50 p-4" x-ref="log"
                 x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)" x-effect="open; pending; $nextTick(() => $el.scrollTop = $el.scrollHeight)"
                 @chat-scrolled.window="$el.scrollTop = $el.scrollHeight" aria-live="polite">
                <div class="max-w-[85%] rounded-2xl rounded-tl-md bg-white px-3.5 py-2.5 text-sm text-ink-800 ring-1 ring-ink-200/70">{{ $greeting }}</div>
                @if ($operatorActive)
                    <p class="flex items-center justify-center gap-1.5 text-center text-xs font-medium text-moss-700"><span class="size-1.5 rounded-full bg-moss-600"></span>{{ __('shop.chat_operator_active') }}</p>
                @endif
                @if (! $introDone && $messages->isEmpty())
                    <form wire:submit="saveIntro" class="rounded-2xl bg-white p-4 ring-1 ring-ink-200/70" aria-labelledby="kz-intro-title">
                        <p id="kz-intro-title" class="text-sm font-semibold text-ink-950">{{ __('shop.chat_intro_title') }}</p>
                        <p class="mt-0.5 text-xs text-ink-500">{{ __('shop.chat_intro_sub') }}</p>
                        <div class="mt-3 space-y-2">
                            <input wire:model="introName" class="field py-2" placeholder="{{ __('shop.name') }}" autocomplete="name" aria-label="{{ __('shop.name') }}" maxlength="120">
                            @error('introName')<p class="text-xs text-rust-600">{{ $message }}</p>@enderror
                            <input wire:model="introPhone" type="tel" class="field py-2" placeholder="{{ __('shop.phone') }} +373 …" autocomplete="tel" aria-label="{{ __('shop.phone') }}" maxlength="30">
                            @error('introPhone')<p class="text-xs text-rust-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <button type="button" wire:click="skipIntro" class="btn-ghost h-10">{{ __('shop.chat_intro_skip') }}</button>
                            <button type="submit" class="btn-primary h-10" wire:loading.attr="disabled" wire:target="saveIntro">{{ __('shop.chat_intro_go') }}</button>
                        </div>
                    </form>
                @elseif ($messages->isEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach (chat_suggestions() as $s)
                            <button type="button" class="chip bg-white px-3 py-1.5 text-ink-700 ring-1 ring-ink-200 hover:ring-ember-400" @click="$wire.input = @js($s); pending = @js($s); $wire.send().then(() => pending = '')">{{ $s }}</button>
                        @endforeach
                    </div>
                @endif
                @foreach ($messages as $m)
                    <div wire:key="m-{{ $m->id }}" @class(['flex flex-col', 'items-end' => $m->role === 'user', 'items-start' => $m->role !== 'user'])>
                        @if ($m->role === 'operator')
                            <span class="mb-1 flex items-center gap-1 px-1 text-[0.7rem] font-semibold text-ember-700"><x-icon name="users" class="size-3" /> {{ $m->author ? explode(' ', $m->author->name)[0].' · ' : '' }}{{ __('shop.chat_operator') }}</span>
                        @endif
                        <div @class(['max-w-[85%] whitespace-pre-line rounded-2xl px-3.5 py-2.5 text-sm',
                            'rounded-tr-md bg-ink-900 text-white' => $m->role === 'user',
                            'rounded-tl-md bg-ember-50 text-ink-900 ring-1 ring-ember-200' => $m->role === 'operator',
                            'rounded-tl-md bg-white text-ink-800 ring-1 ring-ink-200/70' => $m->role === 'assistant'])>{{ $m->content }}</div>
                    </div>
                    @if ($m->products)
                        <div class="space-y-1.5">
                            @foreach (collect($m->products)->map(fn ($id) => $products[$id] ?? null)->filter()->take(4) as $p)
                                <a href="{{ $p->url() }}" class="flex items-center gap-3 rounded-xl bg-white p-2 ring-1 ring-ink-200/70 transition hover:ring-ember-400">
                                    <img src="{{ $p->imageUrl(160) }}" alt="" width="44" height="44" class="size-11 shrink-0 rounded-lg object-contain mix-blend-multiply" loading="lazy">
                                    <span class="min-w-0 flex-1 text-xs"><span class="line-clamp-2 font-medium text-ink-900">{{ $p->name }}</span></span>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-ember-700">{{ format_price($p->price) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach

                <template x-if="pending">
                    <div>
                        <div class="flex justify-end"><div class="max-w-[85%] rounded-2xl rounded-tr-md bg-ink-900 px-3.5 py-2.5 text-sm text-white" x-text="pending"></div></div>
                        <div class="mt-3 flex w-16 items-center justify-center gap-1 rounded-2xl rounded-tl-md bg-white py-3 ring-1 ring-ink-200/70">
                            <span class="size-1.5 animate-bounce rounded-full bg-ink-400"></span><span class="size-1.5 animate-bounce rounded-full bg-ink-400 [animation-delay:120ms]"></span><span class="size-1.5 animate-bounce rounded-full bg-ink-400 [animation-delay:240ms]"></span>
                        </div>
                    </div>
                </template>

                @if ($form)
                    <form wire:submit="submitLead" class="rounded-2xl bg-white p-4 ring-2 ring-ember-300">
                        <p class="text-sm font-semibold text-ink-950">{{ __('shop.lead_title') }}</p>
                        <p class="mt-0.5 text-xs text-ink-500">{{ __('shop.lead_types.'.($form['type'] ?? 'consultation')) }}</p>
                        <div class="mt-3 space-y-2">
                            <input wire:model="leadName" class="field py-2" placeholder="{{ __('shop.name') }}" autocomplete="name" aria-label="{{ __('shop.name') }}">
                            @error('leadName')<p class="text-xs text-rust-600">{{ $message }}</p>@enderror
                            <input wire:model="leadPhone" type="tel" class="field py-2" placeholder="{{ __('shop.phone') }} +373 …" autocomplete="tel" aria-label="{{ __('shop.phone') }}">
                            @error('leadPhone')<p class="text-xs text-rust-600">{{ $message }}</p>@enderror
                            <textarea wire:model="leadMessage" rows="2" class="field py-2" placeholder="{{ __('shop.lead_message') }}" aria-label="{{ __('shop.lead_message') }}"></textarea>
                        </div>
                        <button type="submit" class="btn-primary mt-3 w-full" wire:loading.attr="disabled" wire:target="submitLead">{{ __('shop.lead_send') }}</button>
                    </form>
                @endif
            </div>

            <form class="flex items-end gap-2 border-t border-ink-100 bg-white p-3"
                  @submit.prevent="if (!$wire.input.trim()) return; pending = $wire.input; $wire.send().then(() => { pending = ''; $dispatch('chat-scrolled') })">
                <textarea wire:model="input" rows="1" maxlength="1000" placeholder="{{ __('shop.chat_placeholder') }}" aria-label="{{ __('shop.chat_placeholder') }}"
                          @keydown.enter.prevent="if (!$event.shiftKey) $el.form.requestSubmit()"
                          class="field max-h-28 min-h-11 flex-1 resize-none py-2.5"></textarea>
                <button type="submit" class="grid size-11 shrink-0 place-items-center rounded-full bg-ember-500 text-white transition hover:bg-ember-600 disabled:opacity-50" :disabled="!!pending || !String($wire.input ?? '').trim()" aria-label="Send">
                    <x-icon name="send" class="size-[1.1rem]" />
                </button>
            </form>
            @error('input')<p class="bg-white px-4 pb-2 text-xs text-rust-600">{{ $message }}</p>@enderror

            {{-- "Start over" confirmation, inside the chat panel (no browser alert). --}}
            <div x-show="confirmRestart" x-cloak class="absolute inset-0 z-10 flex items-end justify-center bg-ink-950/50 p-4 sm:items-center sm:rounded-3xl"
                 x-transition.opacity @click.self="confirmRestart = false" @keydown.escape.stop="confirmRestart = false">
                <div role="alertdialog" aria-modal="true" aria-labelledby="kz-restart-title" aria-describedby="kz-restart-text"
                     class="w-full max-w-xs rounded-2xl bg-white p-5 text-center shadow-[var(--shadow-pop)]"
                     x-show="confirmRestart" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-3 opacity-0"
                     x-effect="confirmRestart && $nextTick(() => $refs.restartYes.focus())">
                    <span class="mx-auto grid size-11 place-items-center rounded-full bg-ember-50 text-ember-600"><x-icon name="refresh" class="size-5" /></span>
                    <h2 id="kz-restart-title" class="mt-3 font-semibold text-ink-950">{{ __('shop.chat_restart') }}?</h2>
                    <p id="kz-restart-text" class="mt-1 text-sm text-ink-600">{{ __('shop.chat_restart_text') }}</p>
                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <button type="button" class="btn-ghost h-11" @click="confirmRestart = false">{{ __('shop.cancel') }}</button>
                        <button type="button" x-ref="restartYes" class="btn-primary h-11" wire:click="restart" @click="confirmRestart = false">{{ __('shop.chat_restart_yes') }}</button>
                    </div>
                </div>
            </div>
        </section>
    @endif
</div>
