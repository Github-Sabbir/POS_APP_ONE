<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function show()
    {
        $brand = \App\Services\Branding::get();
        return view('auth.login', ['brand' => $brand, 'faviconUrl' => $brand['favicon']]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:4096'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $key = $email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->recordAuthenticationEvent($request, 'Login blocked by rate limiter', 'Blocked', [
                'email' => $email,
                'retry_after_seconds' => $seconds,
            ]);

            return back()->withErrors([
                'email' => "অনেকবার ভুল চেষ্টা হয়েছে। {$seconds} সেকেন্ড পরে আবার চেষ্টা করুন।",
            ])->onlyInput('email');
        }

        if (Auth::attempt(['email' => $email, 'password' => $credentials['password'], 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            $user = $request->user();
            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->roles()->pluck('name')->implode(', ') ?: 'User',
                'action' => 'User logged in',
                'module' => 'Authentication',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 2000),
                'result' => 'Success',
                'details' => ['email' => $email],
            ]);

            return redirect()->intended(route('pos'));
        }

        RateLimiter::hit($key, 60);
        $this->recordAuthenticationEvent($request, 'Failed login attempt', 'Failed', [
            'email' => $email,
            'remaining_attempts' => RateLimiter::remaining($key, 5),
        ]);

        return back()->withErrors(['email' => 'Email অথবা Password সঠিক নয়।'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->roles()->pluck('name')->implode(', ') ?: 'User',
                'action' => 'User logged out',
                'module' => 'Authentication',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 2000),
                'result' => 'Success',
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function recordAuthenticationEvent(Request $request, string $action, string $result, array $details): void
    {
        ActivityLog::create([
            'user_id' => null,
            'user_name' => null,
            'user_role' => null,
            'action' => $action,
            'module' => 'Authentication',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            'result' => $result,
            'details' => $details,
        ]);
    }
}
