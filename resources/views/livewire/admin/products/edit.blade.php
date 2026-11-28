@php
    $p = $form->product;
    $tabs = ['general' => __('Content'), 'pricing' => __('Price & stock'), 'taxonomy' => __('Categories & attributes'), 'media' => 'Imagini', 'links' => __('Linked products'), 'seo' => 'SEO'];
    if (! $this->canEditCommerce) { unset($tabs['pricing'], $tabs['taxonomy'], $tabs['media'], $tabs['links']); }
@endphp
<div>
    <x-admin.header :title="$p ? $p->getTranslation('name', 'ro') : __('New product')" :back="route('admin.products')"
                    :subtitle="$p ? 'ID '.$p->id.($p->sku ? ' · '.__('SKU').' '.$p->sku : '').' · '.__('Updated :when', ['when' => $p->updated_at?->diffForHumans()]) : null">
        <x-slot:actions>
            @if ($p)
                <a href="{{ $p->url('ro') }}" target="_blank" rel="noopener" class="btn-ghost h-10"><x-icon name="eye" class="size-4" /> {{ __('View') }}</a>
            @endif
            <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn-primary h-10 px-6">
                <span wire:loading.remove wire:target="save">{{ __('Save') }}</span><span wire:loading wire:target="save">{{ __('Saving…') }}</span>
            </button>
        </x-slot:actions>
    </x-admin.header>

    <div class="mb-5 flex items-center justify-between gap-4 border-b border-ink-200">
        <nav class="scrollbar-none -mb-px flex gap-1 overflow-x-auto">
            @foreach ($tabs as $key => $label)
                <button type="button" wire:click="$set('tab', '{{ $key }}')" @class(['whitespace-nowrap border-b-2 px-3 py-2.5 text-sm font-medium transition',
                    'border-ember-500 text-ink-950' => $tab === $key, 'border-transparent text-ink-500 hover:text-ink-800' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </nav>
        <div class="hidden sm:block"><x-admin.lang-switch /></div>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-xl bg-rust-50 px-4 py-3 text-sm text-rust-600 ring-1 ring-rust-600/20">
            <p class="font-semibold">{{ trans_choice('Fix :count field:|Fix :count fields:', $errors->count()) }}</p>
            <ul class="mt-1 list-disc pl-5">@foreach (array_slice($errors->all(), 0, 5) as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
        <div class="min-w-0 space-y-6">
            {{-- Content --}}
            <section @class(['adm-card space-y-5 p-5', 'hidden' => $tab !== 'general'])>
                <x-admin.tr-field label="{{ __('Name') }}" model="form.name" />
                <x-admin.tr-field label="{{ __('Short description') }}" model="form.short_description" type="rich" />
                <x-admin.tr-field label="{{ __('Full description') }}" model="form.description" type="rich" />
            </section>

            {{-- Pricing & stock --}}
            @if ($this->canEditCommerce)
                <section @class(['adm-card p-5', 'hidden' => $tab !== 'pricing'])>
                    <h2 class="mb-4 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Price') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="label" for="rp">{{ __('Regular price (lei)') }}</label><input id="rp" type="number" step="0.01" min="0" wire:model.live.debounce.500ms="form.regular_price" class="field tabular-nums">@error('form.regular_price')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="sp">{{ __('Sale price (lei)') }}</label><input id="sp" type="number" step="0.01" min="0" wire:model.live.debounce.500ms="form.sale_price" class="field tabular-nums">@error('form.sale_price')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                        <div><label class="label" for="ss">{{ __('Sale from') }}</label><input id="ss" type="date" wire:model="form.sale_starts_at" class="field"></div>
                        <div><label class="label" for="se">{{ __('Sale until') }}</label><input id="se" type="date" wire:model="form.sale_ends_at" class="field">@error('form.sale_ends_at')<p class="mt-1 text-xs text-rust-600">{{ $message }}</p>@enderror</div>
                    </div>
                    @if (is_numeric($form->regular_price) && is_numeric($form->sale_price) && (float) $form->regular_price > 0 && (float) $form->sale_price < (float) $form->regular_price)
                        <p class="mt-3 text-sm text-ember-700">Reducere {{ round(100 - $form->sale_price / $form->regular_price * 100) }}% · economie {{ format_price($form->regular_price - $form->sale_price) }}</p>
                    @endif

                    <h2 class="mb-4 mt-8 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Stock') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="label" for="sku">{{ __('SKU') }}</label><input id="sku" wire:model="form.sku" class="field font-mono"></div>
                        <div>
                            <label class="label" for="sst">{{ __('Stock status') }}</label>
                            <select id="sst" wire:model="form.stock_status" class="field">
                                @foreach (\App\Models\Product::STOCK_STATUSES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-2.5 text-sm sm:col-span-2">
                            <input type="checkbox" wire:model.live="form.manage_stock" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500">
                            {{ __('Manage stock quantity (decreases automatically with orders)') }}
                        </label>
                        @if ($form->manage_stock)
                            <div><label class="label" for="sq">{{ __('Quantity') }}</label><input id="sq" type="number" wire:model="form.stock_qty" class="field tabular-nums"></div>
                            <div><label class="label" for="lt">{{ __('Low stock threshold') }}</label><input id="lt" type="number" min="0" wire:model="form.low_stock_threshold" class="field tabular-nums" placeholder="3"></div>
                        @endif
                        <div><label class="label" for="w">{{ __('Weight (kg)') }}</label><input id="w" type="number" step="0.001" min="0" wire:model="form.weight" class="field"></div>
                    </div>
                    @if ($p && $p->stockMovements()->exists())
                        <h3 class="mb-2 mt-8 text-sm font-semibold text-ink-700">{{ __('Stock history') }}</h3>
                        <ul class="divide-y divide-ink-100 text-sm">
                            @foreach ($p->stockMovements()->with('user')->limit(8)->get() as $m)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="text-ink-500">{{ $m->created_at->format('d.m.Y H:i') }} · {{ $m->user?->name ?? 'sistem' }} · {{ $m->reason }} {{ $m->note }}</span>
                                    <span @class(['font-semibold tabular-nums', 'text-moss-700' => $m->change > 0, 'text-rust-600' => $m->change < 0])>{{ $m->change > 0 ? '+' : '' }}{{ $m->change }} → {{ $m->qty_after }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Categories & attributes --}}
                <section @class(['space-y-6', 'hidden' => $tab !== 'taxonomy'])>
                    <div class="adm-card p-5">
                        <h2 class="mb-1 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Categories') }}</h2>
                        <p class="mb-4 text-xs text-ink-500">{{ __('The star marks the primary category (used in the URL and breadcrumbs).') }}</p>
                        <div class="max-h-[28rem] space-y-0.5 overflow-y-auto pr-2">
                            @foreach ($categoryTree[''] ?? [] as $root)
                                @include('livewire.admin.products.partials.category-node', ['cat' => $root, 'tree' => $categoryTree, 'depth' => 0])
                            @endforeach
                        </div>
                    </div>
                    <div class="adm-card p-5">
                        <h2 class="mb-4 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Attributes (filters)') }}</h2>
                        <div class="grid gap-4 md:grid-cols-2">
                            @foreach ($attributeList->filter(fn ($a) => $a->values->isNotEmpty()) as $attr)
                                <div x-data="{ q: '' }" wire:key="attr-{{ $attr->id }}">
                                    <p class="label">{{ $attr->getTranslation('name', 'ro') }}</p>
                                    @if ($attr->values->count() > 8)<input x-model="q" class="field mb-2 py-1.5 text-xs" placeholder="{{ __('Filter…') }}">@endif
                                    <div class="max-h-40 space-y-1 overflow-y-auto rounded-xl bg-ink-50 p-2.5">
                                        @foreach ($attr->values as $v)
                                            <label class="flex items-center gap-2 text-sm" x-show="!q || @js(mb_strtolower($v->getTranslation('value', 'ro'))).includes(q.toLowerCase())">
                                                <input type="checkbox" value="{{ $v->id }}" wire:model="form.attribute_values" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500">
                                                {{ $v->getTranslation('value', 'ro') }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-8">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-sm font-semibold">{{ __('Free-form specs') }}</h3>
                                <button type="button" wire:click="addSpec" class="btn-ghost btn-sm"><x-icon name="plus" class="size-3.5" /> {{ __('Add') }}</button>
                            </div>
                            <div class="space-y-2">
                                @foreach ($form->specs as $i => $spec)
                                    <div class="grid grid-cols-[1fr_1.4fr_auto] gap-2" wire:key="spec-{{ $i }}">
                                        @foreach (config('shop.locales') as $l)
                                            <input x-show="$store.lang.current === '{{ $l }}'" wire:model="form.specs.{{ $i }}.name.{{ $l }}" class="field py-2" placeholder="Nume ({{ $l }})">
                                            <input x-show="$store.lang.current === '{{ $l }}'" wire:model="form.specs.{{ $i }}.value.{{ $l }}" class="field py-2" placeholder="Valoare ({{ $l }})">
                                        @endforeach
                                        <button type="button" wire:click="removeSpec({{ $i }})" class="grid size-10 place-items-center rounded-lg text-ink-400 hover:bg-rust-50 hover:text-rust-600"><x-icon name="trash" class="size-4" /></button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Media --}}
                <section @class(['adm-card p-5', 'hidden' => $tab !== 'media'])>
                    <h2 class="mb-4 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Main image') }}</h2>
                    <div class="flex flex-col gap-5 sm:flex-row">
                        <div class="relative size-44 shrink-0 overflow-hidden rounded-2xl bg-ink-50 ring-1 ring-ink-200">
                            @if ($form->image)
                                <img src="{{ media_url($form->image, 320) }}" alt="" class="size-full object-contain p-2 mix-blend-multiply">
                            @else
                                <div class="grid size-full place-items-center text-ink-300"><x-icon name="image" class="size-10" /></div>
                            @endif
                            <div wire:loading wire:target="upload" class="absolute inset-0 grid place-items-center bg-white/80 text-sm">{{ __('Loading…') }}</div>
                        </div>
                        <div class="flex-1 space-y-3">
                            <label class="btn-ghost cursor-pointer"><x-icon name="image" class="size-4" /> {{ __('Upload image') }}<input type="file" wire:model="upload" accept="image/jpeg,image/png,image/webp" class="sr-only"></label>
                            @error('upload')<p class="text-xs text-rust-600">{{ $message }}</p>@enderror
                            <x-admin.tr-field label="{{ __('Alt text') }}" model="form.image_alt" hint="{{ __('Describes the image for Google Images and screen readers.') }}" />
                        </div>
                    </div>
                    <div class="mt-8 mb-3 flex items-center justify-between">
                        <h2 class="font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Gallery') }}</h2>
                        <label class="btn-ghost btn-sm cursor-pointer"><x-icon name="plus" class="size-3.5" /> {{ __('Add images') }}<input type="file" wire:model="galleryUploads" multiple accept="image/jpeg,image/png,image/webp" class="sr-only"></label>
                    </div>
                    @error('galleryUploads.*')<p class="mb-2 text-xs text-rust-600">{{ $message }}</p>@enderror
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                        @foreach ($form->gallery as $i => $g)
                            <div class="group relative aspect-square overflow-hidden rounded-xl bg-ink-50 ring-1 ring-ink-200" wire:key="g-{{ $i }}-{{ md5($g['path']) }}">
                                <img src="{{ media_url($g['path'], 160) }}" alt="" class="size-full object-contain p-1.5 mix-blend-multiply">
                                <div class="absolute inset-x-0 bottom-0 flex justify-between bg-ink-950/70 p-1 opacity-0 transition group-hover:opacity-100">
                                    <button type="button" wire:click="moveGallery({{ $i }}, -1)" class="grid size-7 place-items-center rounded text-white hover:bg-white/20" title="{{ __('Left') }}"><x-icon name="chevron-right" class="size-4 rotate-180" /></button>
                                    <button type="button" wire:click="makeMain({{ $i }})" class="grid size-7 place-items-center rounded text-white hover:bg-white/20" title="{{ __('Make primary') }}"><x-icon name="star" class="size-4" /></button>
                                    <button type="button" wire:click="removeGallery({{ $i }})" class="grid size-7 place-items-center rounded text-white hover:bg-white/20" title="{{ __('Delete') }}"><x-icon name="trash" class="size-4" /></button>
                                    <button type="button" wire:click="moveGallery({{ $i }}, 1)" class="grid size-7 place-items-center rounded text-white hover:bg-white/20" title="{{ __('Right') }}"><x-icon name="chevron-right" class="size-4" /></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Linked products --}}
                <section @class(['adm-card p-5', 'hidden' => $tab !== 'links'])>
                    <p class="mb-4 text-sm text-ink-600">{{ __('If left empty, the site automatically picks similar products (same category, shared attributes, similar price) and complementary ones (see') }} <code class="text-xs">config/shop.php</code>).</p>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <select wire:model.live="linkType" class="field sm:w-56">
                            <option value="related">{{ __('Similar') }}</option><option value="upsell">{{ __('Upsell (more expensive)') }}</option><option value="cross_sell">{{ __('Complementary') }}</option>
                        </select>
                        <div class="relative flex-1">
                            <input wire:model.live.debounce.300ms="linkSearch" class="field" placeholder="{{ __('Search product by name or SKU…') }}">
                            @if ($suggestions->isNotEmpty())
                                <div class="absolute inset-x-0 top-full z-10 mt-1 overflow-hidden rounded-xl bg-white shadow-[var(--shadow-pop)] ring-1 ring-ink-200">
                                    @foreach ($suggestions as $s)
                                        <button type="button" wire:click="addLink({{ $s->id }})" class="flex w-full items-center gap-3 px-3 py-2 text-left text-sm hover:bg-ink-50">
                                            <img src="{{ $s->imageUrl(160) }}" alt="" class="size-9 rounded object-contain"> <span class="flex-1 truncate">{{ $s->name }}</span><span class="text-xs text-ink-500">{{ format_price($s->price) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                    @foreach (['related' => 'Similare', 'upsell' => 'Upsell', 'cross_sell' => 'Complementare'] as $type => $label)
                        <h3 class="mb-2 mt-6 text-sm font-semibold">{{ $label }} <span class="font-normal text-ink-400">({{ $linked[$type]->count() }})</span></h3>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($linked[$type] as $lp)
                                <span class="inline-flex items-center gap-2 rounded-full bg-ink-50 py-1 pl-1 pr-2 text-sm ring-1 ring-ink-200">
                                    <img src="{{ $lp->imageUrl(160) }}" alt="" class="size-7 rounded-full bg-white object-contain"> {{ \Illuminate\Support\Str::limit($lp->name, 40) }}
                                    <button type="button" wire:click="removeLink('{{ $type }}', {{ $lp->id }})" class="text-ink-400 hover:text-rust-600"><x-icon name="x" class="size-3.5" /></button>
                                </span>
                            @empty
                                <span class="text-sm text-ink-400">{{ __('Automatic') }}</span>
                            @endforelse
                        </div>
                    @endforeach
                </section>
            @endif

            <div @class(['hidden' => $tab !== 'seo'])>
                <x-admin.seo-panel :base-url="$baseUrl" keyword
                    :fallback-title="$p?->metaTitle() ?? ''" :fallback-description="$p?->metaDescription() ?? ''" />
            </div>
        </div>

        {{-- Side: publish box --}}
        <aside class="space-y-4 xl:sticky xl:top-8 xl:self-start">
            <div class="adm-card p-5">
                <h2 class="mb-4 font-semibold" style="font-family: var(--font-sans); letter-spacing: 0">{{ __('Publishing') }}</h2>
                @if ($this->canEditCommerce)
                    <label class="label" for="st">{{ __('Status') }}</label>
                    <select id="st" wire:model="form.status" class="field">
                        <option value="published">{{ __('Published') }}</option><option value="draft">{{ __('Draft (hidden)') }}</option>
                    </select>
                    <label class="mt-4 flex items-center gap-2.5 text-sm">
                        <input type="checkbox" wire:model="form.is_featured" class="size-4 rounded border-ink-300 text-ember-500 focus:ring-ember-500"> {{ __('Featured product (home page)') }}
                    </label>
                @else
                    <p class="text-sm text-ink-500">{{ __('Your role can edit texts and SEO. Price and stock are managed by the shop manager.') }}</p>
                @endif
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn-primary mt-5 w-full">{{ __('Save') }}</button>
            </div>
            @if ($p)
                <div class="adm-card space-y-2 p-5 text-sm">
                    <div class="flex justify-between"><span class="text-ink-500">{{ __('Displayed price') }}</span><span class="font-semibold tabular-nums">{{ format_price($p->price) }}</span></div>
                    <div class="flex justify-between"><span class="text-ink-500">{{ __('Sales') }}</span><span class="tabular-nums">{{ $p->total_sales }}</span></div>
                    <div class="flex justify-between"><span class="text-ink-500">{{ __('Views') }}</span><span class="tabular-nums">{{ $p->views }}</span></div>
                    @if ($p->wp_id)<div class="flex justify-between"><span class="text-ink-500">{{ __('WordPress ID') }}</span><span class="tabular-nums">{{ $p->wp_id }}</span></div>@endif
                </div>
            @endif
        </aside>
    </div>
</div>
