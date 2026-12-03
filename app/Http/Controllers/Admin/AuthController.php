<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 60;

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.polls.index');
        }

        return view('admin.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $login = mb_strtolower(trim($request->input('login')));
        $throttleKey = 'admin_login:' . $login . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => "Слишком много неудачных попыток входа. Повторите через {$seconds} сек."])
                ->with('lockout_seconds', $seconds);
        }

        $credentials = [
            'login' => trim($request->input('login')),
            'password' => $request->input('password'),
        ];

        if (!Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                return back()
                    ->withInput($request->only('login'))
                    ->withErrors(['login' => "Слишком много неудачных попыток входа. Повторите через {$seconds} сек."])
                    ->with('lockout_seconds', $seconds);
            }

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Неверный логин или пароль.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.polls.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
