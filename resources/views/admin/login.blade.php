<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Autentificare · Kazinst</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-ink-950 p-4">
    <div class="pointer-events-none fixed -right-40 -top-40 size-[34rem] rounded-full bg-ember-500/20 blur-3xl"></div>
    <form method="POST" action="{{ url('admin/login') }}" class="relative w-full max-w-sm rounded-3xl bg-white p-8 shadow-[var(--shadow-pop)]">
        @csrf
        <div class="mb-8 flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-xl bg-ember-500 text-white"><x-icon name="flame" class="size-5" /></span>
            <div><p class="font-display font-bold">KAZINST</p><p class="text-xs text-ink-500">Panou de administrare</p></div>
        </div>
        <label class="label" for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">
        <label class="label mt-4" for="password">Parolă</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="field">
        @error('email')<p class="mt-3 text-sm text-rust-600">{{ $message }}</p>@enderror
        <label class="mt-4 flex items-center gap-2 text-sm text-ink-600"><input type="checkbox" name="remember" class="size-4 rounded border-ink-300 text-ember-500"> Ține-mă minte</label>
        <button class="btn-primary mt-6 h-11 w-full">Intră</button>
    </form>
</body>
</html>
