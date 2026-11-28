@props(['title'])
{{-- Layout for the admin sign-in, forgot-password and reset-password pages. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Kazinst</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-ink-950 p-4">
    <div class="pointer-events-none fixed -right-40 -top-40 size-[34rem] rounded-full bg-ember-500/20 blur-3xl"></div>
    <div class="relative w-full max-w-sm">
        <div class="rounded-3xl bg-white p-8 shadow-[var(--shadow-pop)]">
            <div class="mb-7 flex items-center gap-2.5">
                <img src="{{ asset('images/brand/icon-180.png') }}" alt="" width="40" height="40" class="size-10 rounded-xl">
                <div><p class="font-display font-bold">KAZINST</p><p class="text-xs text-ink-500">{{ __('Admin panel') }}</p></div>
            </div>
            <h1 class="text-lg font-semibold text-ink-950">{{ $title }}</h1>
            @if (session('status'))
                <p class="mt-3 rounded-xl bg-moss-50 px-3 py-2.5 text-sm text-moss-700" role="status">{{ session('status') }}</p>
            @endif
            {{ $slot }}
        </div>
        <div class="mt-4 flex justify-center gap-1 text-xs">
            @foreach (\App\Models\User::ADMIN_LOCALES as $code => $name)
                <form method="POST" action="{{ route('admin.locale', $code) }}">@csrf
                    <button @class(['rounded-full px-3 py-1.5 font-semibold transition', 'bg-white/15 text-white' => app()->getLocale() === $code, 'text-ink-400 hover:text-white' => app()->getLocale() !== $code])
                            lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</button>
                </form>
            @endforeach
        </div>
    </div>
</body>
</html>
