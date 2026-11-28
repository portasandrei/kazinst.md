@php($tones = ['new' => 'ember', 'read' => 'ink', 'replied' => 'moss', 'spam' => 'amber'])
<div>
    <x-admin.header title="{{ __('Contact messages') }}" subtitle="{{ __('Messages sent from the form on the Contacte page. Email recipient: :to (Admin → Settings).', ['to' => $destination ?: __('not set')]) }}" />

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <button wire:click="$set('status', '')" @class(['chip px-3 py-1.5 ring-1', 'bg-ink-900 text-white ring-ink-900' => $status === '', 'bg-white ring-ink-200' => $status !== ''])>{{ __('All') }}</button>
        @foreach (\App\Models\ContactMessage::statuses() as $k => $v)
            <button wire:click="$set('status', '{{ $k }}')" @class(['chip px-3 py-1.5 ring-1', 'bg-ink-900 text-white ring-ink-900' => $status === $k, 'bg-white ring-ink-200' => $status !== $k])>{{ $v }} <span class="opacity-60">{{ $counts[$k] ?? 0 }}</span></button>
        @endforeach
        @if ($status === 'spam' && ($counts['spam'] ?? 0) > 0)
            <button wire:click="emptySpam" wire:confirm="{{ __('Permanently delete all spam messages?') }}" class="btn-ghost btn-sm ml-auto text-rust-600"><x-icon name="trash" class="size-4" /> {{ __('Empty spam') }}</button>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_30rem]">
        <div class="adm-card overflow-hidden">
            <div class="border-b border-ink-100 p-4">
                <input wire:model.live.debounce.300ms="search" type="search" class="field" placeholder="{{ __('Name, email, subject or text…') }}">
            </div>
            <ul class="divide-y divide-ink-100">
                @forelse ($messages as $m)
                    <li wire:click="open({{ $m->id }})" wire:key="cm-{{ $m->id }}" @class(['flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-ink-50/60', 'bg-ember-50/60' => $openId === $m->id])>
                        <span @class(['size-2 shrink-0 rounded-full', 'bg-ember-500' => $m->status === 'new', 'bg-transparent' => $m->status !== 'new'])></span>
                        <div class="min-w-0 flex-1">
                            <p @class(['truncate text-sm', 'font-semibold' => $m->status === 'new'])>{{ $m->name }} <span class="font-normal text-ink-500">· {{ $m->email }}</span></p>
                            <p class="truncate text-xs text-ink-500">{{ $m->subject ? $m->subject.' — ' : '' }}{{ $m->message }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <x-admin.badge :tone="$tones[$m->status] ?? 'ink'">{{ \App\Models\ContactMessage::statuses()[$m->status] ?? $m->status }}</x-admin.badge>
                            <p class="mt-0.5 text-[0.7rem] text-ink-400">{{ $m->created_at->format('d.m H:i') }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-12 text-center text-sm text-ink-500">{{ __('No messages.') }}</li>
                @endforelse
            </ul>
            <div class="border-t border-ink-100 p-4">{{ $messages->links() }}</div>
        </div>

        <aside class="xl:sticky xl:top-8 xl:self-start">
            @if ($current)
                <div class="adm-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-lg font-semibold">{{ $current->name }}</p>
                            <a href="mailto:{{ $current->email }}?subject={{ rawurlencode('Re: '.($current->subject ?: setting('site_name', 'Kazinst'))) }}" class="mt-1 block truncate text-sm font-medium text-ember-700 hover:underline">{{ $current->email }}</a>
                            @if ($current->phone)<a href="{{ tel_href($current->phone) }}" class="mt-0.5 block text-sm tabular-nums text-ember-700">{{ $current->phone }}</a>@endif
                        </div>
                        <x-admin.badge>{{ strtoupper($current->locale) }}</x-admin.badge>
                    </div>

                    @if ($current->subject)<p class="mt-4 font-medium">{{ $current->subject }}</p>@endif
                    <div class="mt-3 whitespace-pre-line rounded-xl bg-ink-50 p-4 text-sm leading-relaxed">{{ $current->message }}</div>

                    <dl class="mt-4 space-y-1.5 text-xs text-ink-500">
                        <div class="flex justify-between gap-3"><dt>{{ __('Received') }}</dt><dd>{{ $current->created_at->format('d.m.Y H:i') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>{{ __('Email to the shop') }}</dt>
                            <dd @class(['text-right', 'text-rust-600' => $current->mail_error])>
                                {{ $current->mailed_at ? 'trimis '.$current->mailed_at->format('d.m H:i') : ($current->mail_error ?: ($current->status === 'spam' ? __('not sent (spam)') : 'netrimis')) }}
                            </dd></div>
                        @if ($current->spam_reason)<div class="flex justify-between gap-3"><dt>{{ __('Spam reason') }}</dt><dd>{{ $current->spam_reason }}</dd></div>@endif
                        @if ($current->reader)<div class="flex justify-between gap-3"><dt>{{ __('Read by') }}</dt><dd>{{ $current->reader->name }} · {{ $current->read_at?->format('d.m H:i') }}</dd></div>@endif
                    </dl>

                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <a href="mailto:{{ $current->email }}?subject={{ rawurlencode('Re: '.($current->subject ?: setting('site_name', 'Kazinst'))) }}" wire:click="setStatus({{ $current->id }}, 'replied')" class="btn-primary"><x-icon name="mail" class="size-4" /> {{ __('Reply') }}</a>
                        <select wire:change="setStatus({{ $current->id }}, $event.target.value)" class="field py-2" aria-label="{{ __('Status') }}">
                            @foreach (\App\Models\ContactMessage::statuses() as $k => $v)<option value="{{ $k }}" @selected($current->status === $k)>{{ $v }}</option>@endforeach
                        </select>
                        <button wire:click="resend({{ $current->id }})" class="btn-ghost"><x-icon name="send" class="size-4" /> {{ __('Resend email') }}</button>
                        <button wire:click="delete({{ $current->id }})" wire:confirm="{{ __('Permanently delete this message?') }}" class="btn-ghost text-rust-600"><x-icon name="trash" class="size-4" /> {{ __('Delete') }}</button>
                    </div>
                </div>
            @else
                <div class="adm-card p-8 text-center text-sm text-ink-500">{{ __('Select a message to read it.') }}</div>
            @endif
        </aside>
    </div>
</div>
