<x-admin.auth-card :title="__('Choose a new password')">
    <form method="POST" action="{{ route('password.update') }}" class="mt-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="label" for="email">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" class="field">
        <label class="label mt-4" for="password">{{ __('New password') }}</label>
        <input id="password" name="password" type="password" required autofocus autocomplete="new-password" class="field" aria-describedby="pw-help">
        <p id="pw-help" class="mt-1 text-xs text-ink-500">{{ __('At least 10 characters, letters and digits.') }}</p>
        <label class="label mt-4" for="password_confirmation">{{ __('Repeat the new password') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field">
        @if ($errors->any())<p class="mt-3 text-sm text-rust-600" role="alert">{{ $errors->first() }}</p>@endif
        <button class="btn-primary mt-6 h-11 w-full">{{ __('Save the new password') }}</button>
    </form>
</x-admin.auth-card>
