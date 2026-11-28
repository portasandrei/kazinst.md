@php
    $user = auth()->user();
    $nav = [
        [__('Dashboard'), 'admin.dashboard', 'chart', 'dashboard'],
        ['Magazin', null, null, null],
        [__('Products'), 'admin.products', 'box', 'products.content'],
        [__('Stock & prices'), 'admin.stock', 'layers', 'stock'],
        [__('Categories'), 'admin.categories', 'tag', 'categories'],
        [__('Attributes'), 'admin.attributes', 'filter', 'attributes'],
        [__('Orders'), 'admin.orders', 'receipt', 'orders'],
        [__('Customers'), null, null, null],
        ['Lead-uri', 'admin.leads', 'inbox', 'leads'],
        [__('Contact messages'), 'admin.messages', 'mail', 'messages'],
        [__('Chat conversations'), 'admin.chats', 'chat', 'chats'],
        [__('Content'), null, null, null],
        [__('Pages'), 'admin.pages', 'file', 'pages'],
        [__('Menus'), 'admin.menus', 'menu', 'menus'],
        [__('Slider'), 'admin.slides', 'image', 'slides'],
        ['Sistem', null, null, null],
        [__('Users'), 'admin.users', 'users', 'admin'],
        [__('Redirects'), 'admin.redirects', 'link', 'admin'],
        [__('Settings'), 'admin.settings', 'settings', 'admin'],
    ];
    $newLeads = $user->hasAbility('leads') ? \App\Models\Lead::where('status', 'new')->count() : 0;
    $newOrders = $user->hasAbility('orders') ? \App\Models\Order::where('status', 'new')->count() : 0;
    $newMessages = $user->hasAbility('messages') ? \App\Models\ContactMessage::where('status', 'new')->count() : 0;
    $newChats = $user->hasAbility('chats') ? \App\Models\ChatSession::where('message_count', '>', 0)->unread()->count() : 0;
    $badges = ['admin.leads' => $newLeads, 'admin.orders' => $newOrders, 'admin.messages' => $newMessages, 'admin.chats' => $newChats];
    // Hide group headings that have no visible item.
    $visible = [];
    foreach ($nav as $i => $item) {
        if ($item[1] === null) { $visible[] = $item; continue; }
        if ($user->hasAbility($item[3])) { $visible[] = $item; }
    }
    $visible = array_values(array_filter($visible, fn ($it, $i) => $it[1] !== null || (isset($visible[$i + 1]) && $visible[$i + 1][1] !== null), ARRAY_FILTER_USE_BOTH));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __($title ?? 'Admin') }} · Kazinst</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @livewireStyles
    <script>
        document.addEventListener('alpine:init', () => Alpine.store('lang', { current: 'ro' }));
    </script>
</head>
<body class="bg-ink-100/60" x-data="{ nav: false }">
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-ink-950 transition-transform lg:translate-x-0">
        <a href="{{ route('admin.dashboard') }}" class="flex h-16 items-center gap-2.5 px-5">
            <span class="grid size-8 place-items-center rounded-lg bg-ember-500 text-white"><x-icon name="flame" class="size-[1.1rem]" /></span>
            <span class="font-display text-[0.95rem] font-bold text-white">KAZINST <span class="font-sans text-xs font-medium text-ink-400">admin</span></span>
        </a>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 pb-6">
            @foreach ($visible as [$label, $route, $icon])
                @if ($route === null)
                    <p class="px-3 pb-1 pt-5 text-[0.68rem] font-semibold uppercase tracking-wider text-ink-500">{{ $label }}</p>
                @else
                    <a href="{{ route($route) }}" wire:navigate @class(['adm-nav', 'is-active' => request()->routeIs($route.'*')])>
                        <x-icon :name="$icon" class="size-[1.1rem]" /> <span class="flex-1">{{ $label }}</span>
                        @if (($badges[$route] ?? 0) > 0)
                            <span class="rounded-full bg-ember-500 px-1.5 text-[0.68rem] font-bold leading-5 text-white">{{ $badges[$route] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="adm-nav"><x-icon name="external" class="size-[1.1rem]" /> {{ __('View site') }}</a>
            {{-- Admin language: saved on the user. --}}
            <div class="mt-1 flex items-center gap-2 px-3 py-1.5" role="group" aria-label="{{ __('Admin language') }}">
                <x-icon name="globe" class="size-[1.1rem] text-ink-400" />
                @foreach (\App\Models\User::ADMIN_LOCALES as $code => $name)
                    <form method="POST" action="{{ route('admin.locale', $code) }}">@csrf
                        <button lang="{{ $code }}" title="{{ $name }}" @if (app()->getLocale() === $code) aria-current="true" @endif
                                @class(['rounded-md px-2 py-1 text-xs font-semibold uppercase transition', 'bg-white/15 text-white' => app()->getLocale() === $code, 'text-ink-400 hover:bg-white/10 hover:text-white' => app()->getLocale() !== $code])>{{ $code }}</button>
                    </form>
                @endforeach
            </div>
            <div class="mt-2 flex items-center gap-3 rounded-lg px-3 py-2">
                <span class="grid size-8 place-items-center rounded-full bg-white/10 text-xs font-semibold text-white">{{ $user->initials() }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
                    <p class="truncate text-xs text-ink-400">{{ $user->is_super_admin ? __('Super admin') : $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="grid size-8 place-items-center rounded-lg text-ink-400 hover:bg-white/10 hover:text-white" title="{{ __('Sign out') }}"><x-icon name="logout" class="size-4" /></button></form>
            </div>
        </div>
    </aside>
    <div class="fixed inset-0 z-30 bg-ink-950/40 lg:hidden" x-show="nav" x-cloak @click="nav = false"></div>

    <div class="min-w-0 flex-1 lg:pl-64">
        <div class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-ink-200 bg-white/90 px-4 backdrop-blur lg:hidden">
            <button type="button" @click="nav = true" class="grid size-9 place-items-center rounded-lg hover:bg-ink-100"><x-icon name="menu" /></button>
            <span class="font-display text-sm font-bold">KAZINST</span>
        </div>
        <main class="mx-auto max-w-[90rem] p-4 sm:p-6 lg:p-8">
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Toasts --}}
<div x-data="{ items: [] }" @toast.window="items.push({ id: Date.now(), ...$event.detail }); setTimeout(() => items.shift(), 3500)"
     class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 flex-col gap-2">
    <template x-for="t in items" :key="t.id">
        <div x-transition class="pointer-events-auto flex items-center gap-3 rounded-xl px-4 py-3 text-sm text-white shadow-[var(--shadow-pop)]"
             :class="t.type === 'error' ? 'bg-rust-600' : 'bg-ink-950'">
            <span x-text="t.message"></span>
        </div>
    </template>
</div>
@livewireScripts
</body>
</html>
