<div>
    <x-admin.header title="Redirectări" subtitle="Păstrează traficul din Google când un URL se schimbă. URL-urile vechi de produs/categorie din WordPress se redirecționează automat." />
    <form wire:submit="add" class="adm-card mb-6 grid gap-3 p-4 sm:grid-cols-[1fr_1fr_8rem_auto]">
        <div><input wire:model="from" class="field font-mono text-xs" placeholder="/url-vechi">@error('from')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
        <div><input wire:model="to" class="field font-mono text-xs" placeholder="/url-nou sau https://…">@error('to')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
        <select wire:model="code" class="field"><option value="301">301</option><option value="302">302</option></select>
        <button class="btn-primary">Adaugă</button>
    </form>
    <div class="adm-card overflow-hidden">
        <table class="w-full">
            <thead class="border-b border-ink-100 bg-ink-50/60"><tr><x-admin.th>De la</x-admin.th><x-admin.th>Către</x-admin.th><x-admin.th>Cod</x-admin.th><x-admin.th>Accesări</x-admin.th><th></th></tr></thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($redirects as $r)
                    <tr wire:key="r-{{ $r->id }}">
                        <td class="adm-td font-mono text-xs">{{ $r->from }}</td><td class="adm-td font-mono text-xs">{{ $r->to }}</td>
                        <td class="adm-td">{{ $r->code }}</td><td class="adm-td tabular-nums">{{ $r->hits }}</td>
                        <td class="adm-td text-right"><button wire:click="delete({{ $r->id }})" wire:confirm="Ștergeți redirectarea?" class="text-ink-400 hover:text-rust-600"><x-icon name="trash" class="size-4" /></button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-500">Nicio redirectare.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-ink-100 p-4">{{ $redirects->links() }}</div>
    </div>
</div>
