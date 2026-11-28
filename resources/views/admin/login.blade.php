<x-admin.auth-card :title="__('Sign in')">
    <form method="POST" action="{{ url('admin/login') }}" class="mt-5">
        @csrf
        <label class="label" for="email">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">
        <div class="mt-4 flex items-baseline justify-between gap-3">
            <label class="label" for="password">{{ __('Password') }}</label>
            <a href="{{ route('password.request') }}" class="text-xs font-medium text-ember-700 hover:underline">{{ __('Forgot password?') }}</a>
        </div>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="field">
        @error('email')<p class="mt-3 text-sm text-rust-600" role="alert">{{ $message }}</p>@enderror
        <label class="mt-4 flex items-center gap-2 text-sm text-ink-600"><input type="checkbox" name="remember" class="size-4 rounded border-ink-300 text-ember-500"> {{ __('Remember me') }}</label>
        <button class="btn-primary mt-6 h-11 w-full">{{ __('Sign in') }}</button>
    </form>
</x-admin.auth-card>
