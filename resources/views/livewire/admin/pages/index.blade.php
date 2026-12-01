<div>
    <x-admin.header title="{{ __('Pages') }}" :subtitle="trans_choice(':count page|:count pages', $pages->total())">
        <x-slot:actions><a href="{{ route('admin.pages.create') }}" wire:navigate class="btn-primary h-10"><x-icon name="plus" class="size-4" /> {{ __('New page') }}</a></x-slot:actions>
    </x-admin.header>
    <div class="adm-card overflow-hidden">
        <div class="border-b border-ink-100 p-4"><input wire:model.live.debounce.300ms="search" type="search" class="field" placeholder="{{ __('Search pages…') }}"></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[40rem]">
                <thead class="border-b border-ink-100 bg-ink-50/60"><tr>
                    <x-admin.th column="title" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Title') }}</x-admin.th>
                    <x-admin.th>URL</x-admin.th>
                    <x-admin.th column="status" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Status') }}</x-admin.th>
                    <x-admin.th>SEO</x-admin.th>
                    <x-admin.th column="updated" :sort-by="$sortBy" :sort-dir="$sortDir">{{ __('Updated') }}</x-admin.th>
                    <th></th>
                </tr></thead>
                <tbody class="divide-y divide-ink-100">
                    @foreach ($pages as $pg)
                        <tr class="hover:bg-ink-50/60" wire:key="pg-{{ $pg->id }}">
                            <td class="adm-td"><a href="{{ route('admin.pages.edit', $pg) }}" wire:navigate class="font-medium hover:text-ember-700">{{ $pg->getTranslation('title', 'ro') }}</a> @if ($pg->is_home)<x-admin.badge tone="ember">{{ __('Home') }}</x-admin.badge>@elseif ($pg->isPost())<x-admin.badge tone="amber">{{ __('Blog') }}</x-admin.badge>@endif</td>
                            <td class="adm-td font-mono text-xs text-ink-500">/{{ $pg->is_home ? '' : $pg->slug }}</td>
                            <td class="adm-td"><x-admin.badge :tone="$pg->status === 'published' ? 'green' : 'orange'" dot>{{ $pg->status === 'published' ? __('Published') : __('Draft') }}</x-admin.badge></td>
                            <td class="adm-td">@if ($pg->seo_description)<x-admin.badge tone="moss">OK</x-admin.badge>@else<x-admin.badge tone="amber">{{ __('No meta') }}</x-admin.badge>@endif</td>
                            <td class="adm-td text-xs text-ink-500">{{ $pg->updated_at?->format('d.m.Y H:i') }} {{ $pg->editor ? '· '.$pg->editor->name : '' }}</td>
                            <td class="adm-td text-right">
                                <a href="{{ $pg->url('ro') }}" target="_blank" rel="noopener" class="inline-grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-ink-100"><x-icon name="eye" class="size-4" /></a>
                                @unless ($pg->is_home)
                                    <button wire:click="delete({{ $pg->id }})" wire:confirm="{{ __('Delete the page “:title”?', ['title' => $pg->getTranslation('title', 'ro')]) }}" class="inline-grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600"><x-icon name="trash" class="size-4" /></button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-ink-100 p-4">{{ $pages->links() }}</div>
    </div>
</div>
