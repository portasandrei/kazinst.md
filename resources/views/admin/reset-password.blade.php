@php($invite = $invite ?? false)
<x-admin.auth-card :title="$invite ? __('Set your password') : __('Choose a new password')">
    <form method="POST" action="{{ $invite ? route('password.invite.update') : route('password.update') }}" class="mt-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="label" for="email">{{ __('Email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" class="field">
        <label class="label mt-4" for="password">{{ $invite ? __('Password') : __('New password') }}</label>
        <x-admin.password-input id="password" name="password" required autofocus autocomplete="new-password" aria-describedby="pw-help" />
        <p id="pw-help" class="mt-1 text-xs text-ink-500">{{ __('At least 10 characters, letters and digits.') }}</p>
        <label class="label mt-4" for="password_confirmation">{{ $invite ? __('Repeat the password') : __('Repeat the new password') }}</label>
        <x-admin.password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
        @if ($errors->any())<p class="mt-3 text-sm text-rust-600" role="alert">{{ $errors->first() }}</p>@endif
        <button class="btn-primary mt-6 h-11 w-full">{{ $invite ? __('Save the password') : __('Save the new password') }}</button>
    </form>
</x-admin.auth-card>
