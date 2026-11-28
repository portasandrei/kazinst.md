<x-admin.auth-card :title="__('Forgot password')">
    <p class="mt-1.5 text-sm text-ink-600">{{ __('Enter your account email and we will send you a link to choose a new password.') }}</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-5">
        @csrf
        <label class="label" for="email">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">
        @error('email')<p class="mt-3 text-sm text-rust-600" role="alert">{{ $message }}</p>@enderror
        <button class="btn-primary mt-6 h-11 w-full">{{ __('Send reset link') }}</button>
    </form>
    <a href="{{ route('login') }}" class="mt-5 inline-flex items-center gap-1 text-sm font-medium text-ink-600 hover:text-ink-950">← {{ __('Back to sign in') }}</a>
</x-admin.auth-card>
