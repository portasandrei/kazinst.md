<div>
    <x-admin.header title="{{ __('Chat conversations') }}" subtitle="{{ __('Visitors\' conversations with the AI assistant.') }}" />
    @unless ($aiEnabled)
        <div class="mb-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-ink-800 ring-1 ring-amber-600/20">
            <strong>{{ __('OpenAI is not configured.') }}</strong> {{ __('The chat runs in basic mode (keyword search + form). Set') }} <code class="text-xs">OPENAI_API_KEY</code> {{ __('in the file') }} <code class="text-xs">.env</code> {{ __('for AI answers.') }}
        </div>
    @endunless
    <div class="grid gap-6 xl:grid-cols-[1fr_30rem]">
        <div class="adm-card overflow-hidden">
            <ul class="divide-y divide-ink-100">
                @forelse ($sessions as $s)
                    <li wire:click="open('{{ $s->id }}')" wire:key="cs-{{ $s->id }}" @class(['flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-ink-50/60', 'bg-ember-50/60' => $openId === $s->id])>
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink-100"><x-icon name="chat" class="size-4 text-ink-600" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $s->lead?->name ?? __('Anonymous visitor') }} <span class="text-xs font-normal text-ink-400">{{ strtoupper($s->locale) }}</span></p>
                            <p class="truncate text-xs text-ink-500">{{ parse_url((string) $s->page_url, PHP_URL_PATH) }}</p>
                        </div>
                        @if ($s->lead)<x-admin.badge tone="moss">Lead</x-admin.badge>@endif
                        <div class="shrink-0 text-right text-xs text-ink-500"><span class="tabular-nums">{{ $s->messages_count }}</span> mesaje<br>{{ $s->updated_at->diffForHumans() }}</div>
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
                    <p class="text-xs text-ink-500">{{ __('Started :date', ['date' => $current->created_at->format('d.m.Y H:i')]) }}</p>
                    <div class="mt-3 max-h-[60vh] space-y-2 overflow-y-auto rounded-xl bg-ink-50 p-3">
                        @foreach ($current->messages as $m)
                            <div @class(['max-w-[90%] whitespace-pre-line rounded-xl px-3 py-2 text-sm', 'ml-auto bg-ink-900 text-white' => $m->role === 'user', 'bg-white ring-1 ring-ink-200' => $m->role !== 'user'])>{{ $m->content }}</div>
                        @endforeach
                    </div>
                    @if ($current->lead)
                        <a href="{{ route('admin.leads', ['search' => $current->lead->phone]) }}" wire:navigate class="btn-ghost mt-4 w-full">Deschide lead-ul ({{ $current->lead->phone }})</a>
                    @endif
                </div>
            @else
                <div class="adm-card p-10 text-center text-sm text-ink-500">{{ __('Select a conversation.') }}</div>
            @endif
        </aside>
    </div>
</div>
