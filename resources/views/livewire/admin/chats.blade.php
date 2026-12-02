<div wire:poll.5s.visible="refresh" x-data="{ del: null }" @keydown.escape.window="del = null">
    <x-admin.header title="{{ __('Chat conversations') }}" subtitle="{{ __('Conversations with the AI assistant. Reply to answer a visitor yourself.') }}" />
    @if (! $aiEnabled && auth()->user()->hasAbility('admin')) {{-- setup notice: only admins can act on it --}}
        <div class="mb-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-ink-800 ring-1 ring-amber-600/20">
            <strong>{{ __('OpenAI is not configured.') }}</strong> {{ __('The chat runs in basic mode (keyword search + form). Set') }} <code class="text-xs">OPENAI_API_KEY</code> {{ __('in the file') }} <code class="text-xs">.env</code> {{ __('for AI answers.') }}
        </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['' => __('All'), 'unread' => __('Unread'), 'operator' => __('Answered by a person')] as $k => $v)
            <button wire:click="$set('filter', '{{ $k }}')" @class(['chip px-3 py-1.5 ring-1', 'bg-ink-900 text-white ring-ink-900' => $filter === $k, 'bg-white ring-ink-200' => $filter !== $k])>
                {{ $v }}@if ($k === 'unread' && $unreadCount) <span class="ml-1 rounded-full bg-ember-500 px-1.5 text-[0.7rem] text-white">{{ $unreadCount }}</span>@endif
            </button>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_32rem]">
        <div class="adm-card overflow-hidden">
            <ul class="divide-y divide-ink-100">
                @forelse ($sessions as $s)
                    <li wire:click="open('{{ $s->id }}')" wire:key="cs-{{ $s->id }}" @class(['flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-ink-50/60', 'bg-ember-50/60' => $openId === $s->id])>
                        <span class="relative grid size-9 shrink-0 place-items-center rounded-full bg-ink-100">
                            <x-icon :name="$s->operator_active ? 'users' : 'chat'" class="size-4 text-ink-600" />
                            @if ($s->isUnread() && $openId !== $s->id)<span class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-ember-500 ring-2 ring-white" title="{{ __('Unread') }}"></span>@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <p @class(['truncate text-sm', 'font-semibold' => $s->isUnread(), 'font-medium' => ! $s->isUnread()])>
                                {{ $s->displayName() }} <span class="text-xs font-normal text-ink-400">{{ strtoupper($s->locale) }}</span>
                            </p>
                            <p class="truncate text-xs text-ink-500">{{ $s->visitor_phone ?? $s->lead?->phone ?? parse_url((string) $s->page_url, PHP_URL_PATH) }}</p>
                        </div>
                        @if ($s->operator_active)<x-admin.badge tone="amber">{{ __('Person') }}</x-admin.badge>@endif
                        @if ($s->lead)<x-admin.badge tone="moss">Lead</x-admin.badge>@endif
                        <button type="button" @click.stop="del = @js(['id' => $s->id, 'name' => $s->displayName(), 'count' => trans_choice(':count message|:count messages', $s->messages_count), 'lead' => (bool) $s->lead])" class="grid size-8 shrink-0 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600" aria-label="{{ __('Delete conversation') }}" title="{{ __('Delete') }}"><x-icon name="trash" class="size-4" /></button>
                        <div class="shrink-0 text-right text-xs text-ink-500">{{ trans_choice(':count message|:count messages', $s->messages_count) }}<br>{{ $s->updated_at->diffForHumans() }}</div>
                    </li>
                @empty
                    <li class="px-4 py-12 text-center text-sm text-ink-500">{{ __('No conversations yet.') }}</li>
                @endforelse
            </ul>
            <div class="border-t border-ink-100 p-4">{{ $sessions->links() }}</div>
        </div>

        <aside class="xl:sticky xl:top-8 xl:self-start">
            @if ($current)
                <div class="adm-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-lg font-semibold">{{ $current->displayName() }}</p>
                            @if ($phone = $current->visitor_phone ?? $current->lead?->phone)
                                <a href="{{ tel_href($phone) }}" class="mt-0.5 inline-flex items-center gap-1.5 text-sm font-semibold tabular-nums text-ember-700"><x-icon name="phone" class="size-4" />{{ $phone }}</a>
                            @endif
                            <p class="mt-1 text-xs text-ink-500">{{ __('Started :date', ['date' => $current->created_at->format('d.m.Y H:i')]) }} · {{ strtoupper($current->locale) }}@if ($current->page_url) · {{ parse_url($current->page_url, PHP_URL_PATH) }}@endif</p>
                        </div>
                        @if ($current->operator_active)
                            <button wire:click="setOperator(false)" class="btn-ghost btn-sm shrink-0">{{ __('Hand back to AI') }}</button>
                        @else
                            <button wire:click="setOperator(true)" class="btn-ghost btn-sm shrink-0">{{ __('Pause AI') }}</button>
                        @endif
                    </div>
                    <p @class(['mt-3 rounded-lg px-3 py-2 text-xs', 'bg-amber-50 text-ink-800' => $current->operator_active, 'bg-ink-50 text-ink-600' => ! $current->operator_active])>
                        {{ $current->operator_active
                            ? __('AI paused: :name answers this chat. The visitor sees your replies within a few seconds.', ['name' => $current->operator?->name ?? __('a person')])
                            : __('The AI answers. Sending a reply pauses the AI for this chat.') }}
                    </p>

                    <div class="mt-3 max-h-[52vh] space-y-2 overflow-y-auto rounded-xl bg-ink-50 p-3" x-data x-init="$el.scrollTop = $el.scrollHeight"
                         x-effect="$wire.openId; $nextTick(() => $el.scrollTop = $el.scrollHeight)">
                        @foreach ($current->messages as $m)
                            <div wire:key="cm-{{ $m->id }}" @class(['flex flex-col', 'items-end' => $m->role === 'user', 'items-start' => $m->role !== 'user'])>
                                <span class="mb-0.5 px-1 text-[0.68rem] text-ink-400">
                                    {{ match ($m->role) { 'user' => __('Visitor'), 'operator' => $m->author ? $m->author->name.' (“'.$m->author->chatDisplayName().'”)' : __('Operator'), default => __('AI assistant') } }} · {{ $m->created_at->format('H:i') }}
                                </span>
                                <div @class(['max-w-[90%] whitespace-pre-line rounded-xl px-3 py-2 text-sm',
                                    'bg-ink-900 text-white' => $m->role === 'user',
                                    'bg-ember-50 ring-1 ring-ember-200' => $m->role === 'operator',
                                    'bg-white ring-1 ring-ink-200' => $m->role === 'assistant'])>{{ $m->content }}</div>
                            </div>
                        @endforeach
                    </div>

                    <form wire:submit="saveChatName" class="mt-3 flex items-end gap-2">
                        <div class="min-w-0 flex-1">
                            <label for="chat-name" class="label">{{ __('Your name in the chat (optional, overrides Settings)') }}</label>
                            <input id="chat-name" wire:model="chatName" maxlength="60" class="field py-2" placeholder="{{ auth()->user()->chatDisplayName() }}">
                        </div>
                        <button type="submit" class="btn-ghost h-10 shrink-0">{{ __('Save') }}</button>
                    </form>
                    @error('chatName')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-ink-500">{{ __('Visitors see: :name', ['name' => auth()->user()->chatDisplayName()]) }}</p>

                    <form wire:submit="send" class="mt-3">
                        <label for="chat-reply" class="sr-only">{{ __('Reply') }}</label>
                        <textarea id="chat-reply" wire:model="reply" rows="3" maxlength="2000" class="field" placeholder="{{ __('Write a reply to the visitor…') }}"
                                  @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit() }"></textarea>
                        @error('reply')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror
                        <div class="mt-2 flex items-center justify-between gap-3">
                            <span class="text-xs text-ink-400">{{ __('Enter sends · Shift+Enter new line') }}</span>
                            <button type="submit" class="btn-primary h-10 px-5" wire:loading.attr="disabled" wire:target="send"><x-icon name="send" class="size-4" /> {{ __('Send') }}</button>
                        </div>
                    </form>

                    <button type="button" @click="del = @js(['id' => $current->id, 'name' => $current->displayName(), 'count' => trans_choice(':count message|:count messages', $current->messages->count()), 'lead' => (bool) $current->lead])" class="btn-ghost mt-4 w-full text-rust-600 ring-rust-200 hover:bg-rust-50 hover:ring-rust-400"><x-icon name="trash" class="size-4" /> {{ __('Delete conversation') }}</button>
                    @if ($current->lead)
                        @if (auth()->user()->hasAbility('leads'))<a href="{{ route('admin.leads', ['search' => $current->lead->phone]) }}" wire:navigate class="btn-ghost mt-4 w-full">{{ __('Open the lead (:phone)', ['phone' => $current->lead->phone]) }}</a>@endif
                    @endif
                </div>
            @else
                <div class="adm-card p-10 text-center text-sm text-ink-500">{{ __('Select a conversation.') }}</div>
            @endif
        </aside>
    </div>

    {{-- Delete confirmation --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink-950/50 p-4" x-transition.opacity @click.self="del = null">
        <template x-if="del">
            <div role="alertdialog" aria-modal="true" aria-labelledby="del-chat-title" aria-describedby="del-chat-text"
                 class="w-full max-w-md rounded-2xl bg-white p-6 shadow-[var(--shadow-pop)]" x-init="$nextTick(() => $refs.cancelChatDelete.focus())">
                <span class="grid size-11 place-items-center rounded-full bg-rust-50 text-rust-600"><x-icon name="trash" class="size-5" /></span>
                <h2 id="del-chat-title" class="mt-4 text-lg font-semibold text-ink-950">{{ __('Delete this conversation?') }}</h2>
                <p id="del-chat-text" class="mt-1 text-sm text-ink-600">
                    <span class="font-medium text-ink-900" x-text="del.name"></span> · <span x-text="del.count"></span><br>
                    {{ __('All messages are removed permanently. This cannot be undone.') }}
                    <span x-show="del.lead" class="mt-2 block text-xs text-ink-500">{{ __('The lead created from this chat is kept in Leads.') }}</span>
                </p>
                <div class="mt-6 grid grid-cols-2 gap-2">
                    <button type="button" x-ref="cancelChatDelete" @click="del = null" class="btn-ghost h-11">{{ __('Cancel') }}</button>
                    <button type="button" @click="$wire.delete(del.id).then(() => del = null)" wire:loading.attr="disabled" wire:target="delete"
                            class="btn h-11 bg-rust-600 text-white hover:bg-rust-700">{{ __('Delete permanently') }}</button>
                </div>
            </div>
        </template>
    </div>
</div>
