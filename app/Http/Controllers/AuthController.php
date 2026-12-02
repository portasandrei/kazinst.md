<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Admin sign-in (by email), sign-out, password reset and the admin language switch. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return Auth::check() ? redirect(Auth::user()->adminHome()) : view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('auth.failed')])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->adminHome());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgot()
    {
        return view('admin.forgot-password');
    }

    /** Always answers the same way, so the form cannot be used to find out which emails have accounts. */
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $email = mb_strtolower(trim($request->string('email')));

        if (User::where('email', $email)->where('is_active', true)->exists()) {
            $status = Password::sendResetLink(['email' => $email]);
            if ($status === Password::RESET_THROTTLED) {
                return back()->withErrors(['email' => __($status)])->onlyInput('email');
            }
        }

        return back()->with('status', __(Password::RESET_LINK_SENT));
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        return $this->choosePassword($request, 'users');
    }

    /** Page of the "set your password" link sent from Admin → Users. */
    public function showSetPassword(Request $request, string $token)
    {
        return view('admin.reset-password', ['token' => $token, 'email' => (string) $request->query('email'), 'invite' => true]);
    }

    public function setPassword(Request $request)
    {
        return $this->choosePassword($request, 'invites');
    }

    /** Saves the password chosen through a reset link (broker "users") or an invitation link (broker "invites"). */
    private function choosePassword(Request $request, string $broker)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::broker($broker)->reset(
            [...$request->only('password', 'password_confirmation', 'token'), 'email' => mb_strtolower(trim($request->string('email')))],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
                event(new PasswordReset($user));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', $broker === 'invites' ? __('Your password is set. Sign in with your email and the new password.') : __($status))
            : back()->withErrors(['email' => __($broker === 'invites' && $status === Password::INVALID_TOKEN ? 'This link has expired or was already used. Ask an administrator for a new one.' : $status)])->onlyInput('email');
    }

    /** Switches the admin language (saved on the user, or in the session on the sign-in pages). */
    public function setLocale(Request $request, string $locale)
    {
        validator(['locale' => $locale], ['locale' => ['required', Rule::in(array_keys(User::ADMIN_LOCALES))]])->validate();

        $request->session()->put('admin_locale', $locale);
        $request->user()?->forceFill(['admin_locale' => $locale])->save();

        return back();
    }
}
