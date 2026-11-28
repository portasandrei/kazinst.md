@php($tones = ['new' => 'ember', 'contacted' => 'frost', 'won' => 'moss', 'lost' => 'ink'])
<div>
    <x-admin.header title="{{ __('Leads') }}" subtitle="{{ __('Call-back, service and consultation requests from forms and chat.') }}">
        <x-slot:actions><button wire:click="export" class="btn-ghost h-10"><x-icon name="file" class="size-4" /> {{ __('Export CSV') }}</button></x-slot:actions>
    </x-admin.header>

    <div class="mb-4 flex flex-wrap gap-2">
        <button wire:click="$set('status', '')" @class(['chip px-3 py-1.5 ring-1', 'bg-ink-900 text-white ring-ink-900' => $status === '', 'bg-white ring-ink-200' => $status !== ''])>{{ __('All') }}</button>
        @foreach (\App\Models\Lead::statuses() as $k => $v)
            <button wire:click="$set('status', '{{ $k }}')" @class(['chip px-3 py-1.5 ring-1', 'bg-ink-900 text-white ring-ink-900' => $status === $k, 'bg-white ring-ink-200' => $status !== $k])>{{ $v }}</button>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_28rem]">
        <div class="adm-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-ink-100 p-4 sm:flex-row">
                <input wire:model.live.debounce.300ms="search" type="search" class="field" placeholder="{{ __('Name, phone or message…') }}">
                <select wire:model.live="type" class="field sm:w-48"><option value="">{{ __('Any type') }}</option>@foreach (\App\Models\Lead::types() as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                <select wire:model.live="source" class="field sm:w-36"><option value="">{{ __('Any source') }}</option><option value="form">{{ __('Form') }}</option><option value="chat">{{ __('Chat') }}</option></select>
            </div>
            <ul class="divide-y divide-ink-100">
                @forelse ($leads as $l)
                    <li wire:click="open({{ $l->id }})" wire:key="l-{{ $l->id }}" @class(['flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-ink-50/60', 'bg-ember-50/60' => $openId === $l->id])>
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-ink-100 text-ink-600" title="{{ $l->source }}"><x-icon :name="$l->source === 'chat' ? 'chat' : 'phone'" class="size-4" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm"><span class="font-semibold">{{ $l->name }}</span> · <span class="tabular-nums">{{ $l->phone }}</span></p>
                            <p class="truncate text-xs text-ink-500">{{ \App\Models\Lead::types()[$l->type] ?? $l->type }}{{ $l->product ? ' · '.$l->product->getTranslation('name', 'ro') : '' }}{{ $l->message ? ' — '.$l->message : '' }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <x-admin.badge :tone="$tones[$l->status] ?? 'ink'">{{ \App\Models\Lead::statuses()[$l->status] ?? $l->status }}</x-admin.badge>
                            <p class="mt-0.5 text-[0.7rem] text-ink-400">{{ $l->created_at->format('d.m H:i') }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-12 text-center text-sm text-ink-500">{{ __('No leads.') }}</li>
                @endforelse
            </ul>
            <div class="border-t border-ink-100 p-4">{{ $leads->links() }}</div>
        </div>

        <aside class="xl:sticky xl:top-8 xl:self-start">
            @if ($current)
                <div class="adm-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-lg font-semibold">{{ $current->name }}</p>
                            <a href="{{ tel_href($current->phone) }}" class="mt-1 inline-flex items-center gap-1.5 font-semibold tabular-nums text-ember-700"><x-icon name="phone" class="size-4" />{{ $current->phone }}</a>
                        </div>
                        <x-admin.badge>{{ $current->source === 'chat' ? 'Chat' : 'Formular' }} · {{ strtoupper($current->locale) }}</x-admin.badge>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div><label class="label">{{ __('Status') }}</label>
                            <select wire:change="updateLead({{ $current->id }}, 'status', $event.target.value)" class="field py-2">@foreach (\App\Models\Lead::statuses() as $k => $v)<option value="{{ $k }}" @selected($current->status === $k)>{{ $v }}</option>@endforeach</select></div>
                        <div><label class="label">{{ __('Assignee') }}</label>
                            <select wire:change="updateLead({{ $current->id }}, 'assigned_to', $event.target.value)" class="field py-2"><option value="">—</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected($current->assigned_to === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
                    </div>
                    <dl class="mt-4 space-y-1.5 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Type') }}</dt><dd>{{ \App\Models\Lead::types()[$current->type] ?? $current->type }}</dd></div>
                        @if ($current->product)<div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Product') }}</dt><dd class="text-right"><a href="{{ $current->product->url('ro') }}" target="_blank" rel="noopener" class="text-ember-700 hover:underline">{{ $current->product->getTranslation('name', 'ro') }}</a></dd></div>@endif
                        @if ($current->page_url)<div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Page') }}</dt><dd class="truncate text-right text-xs">{{ parse_url($current->page_url, PHP_URL_PATH) }}</dd></div>@endif
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">{{ __('Received') }}</dt><dd>{{ $current->created_at->format('d.m.Y H:i') }}</dd></div>
                    </dl>
                    @if ($current->message)<p class="mt-4 whitespace-pre-line rounded-xl bg-ink-50 p-3 text-sm">{{ $current->message }}</p>@endif

                    @if ($current->chatMessages->isNotEmpty())
                        <h3 class="mb-2 mt-5 text-sm font-semibold">{{ __('Chat conversation') }}</h3>
                        <div class="max-h-72 space-y-2 overflow-y-auto rounded-xl bg-ink-50 p-3">
                            @foreach ($current->chatMessages as $m)
                                <div @class(['max-w-[90%] whitespace-pre-line rounded-xl px-3 py-2 text-xs', 'ml-auto bg-ink-900 text-white' => $m->role === 'user', 'bg-white ring-1 ring-ink-200' => $m->role !== 'user'])>{{ $m->content }}</div>
                            @endforeach
                        </div>
                    @endif

                    <label class="label mt-5" for="ln">{{ __('Internal note') }}</label>
                    <textarea id="ln" wire:model="adminNote" rows="3" class="field" placeholder="{{ __('What was discussed, offer sent…') }}"></textarea>
                    <button wire:click="saveNote" class="btn-dark btn-sm mt-2">{{ __('Save note') }}</button>
                </div>
            @else
                <div class="adm-card p-10 text-center text-sm text-ink-500">{{ __('Select a lead for details.') }}</div>
            @endif
        </aside>
    </div>
</div>
