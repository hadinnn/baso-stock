<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasswordRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    private const SESSION_KEY = 'password_reset_token';

    public function __construct(private readonly PasswordRecoveryService $recovery) {}

    public function create(Request $request): View
    {
        $tab = $request->query('tab') === 'owner' ? 'owner' : 'user';
        $activeRequest = $this->recovery->findByToken($request->session()->get(self::SESSION_KEY));

        return view('auth.forgot-password', [
            'tab' => $tab,
            'hasActiveRequest' => $activeRequest && ($activeRequest->isPending() || $activeRequest->isApproved()),
        ]);
    }

    public function storeUserRequest(Request $request): RedirectResponse
    {
        $this->throttle('pwd-req|'.$request->ip(), 5, 'username');

        $validated = $request->validate(['username' => ['required', 'string', 'max:50']]);
        $token = $this->recovery->submitUserReset($validated['username'], $request->ip());

        $request->session()->put(self::SESSION_KEY, $token);

        return redirect()->route('password.forgot.status');
    }

    public function status(Request $request): View|RedirectResponse
    {
        $resetRequest = $this->recovery->findByToken($request->session()->get(self::SESSION_KEY));

        if (! $resetRequest) {
            return redirect()->route('password.forgot')
                ->with('error', 'Belum ada permintaan reset password aktif di browser ini.');
        }

        return view('auth.forgot-status', ['resetRequest' => $resetRequest]);
    }

    public function completeUserReset(Request $request): RedirectResponse
    {
        $token = $request->session()->get(self::SESSION_KEY);
        if (! $token) {
            return redirect()->route('password.forgot')->with('error', 'Sesi permintaan tidak ditemukan.');
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $this->recovery->completeUserReset($token, $validated['password']);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('login')->with('success', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    public function recoverOwner(Request $request): RedirectResponse
    {
        $key = 'owner-rec|'.mb_strtolower((string) $request->input('username')).'|'.$request->ip();
        $this->throttle($key, 5, 'recovery_code');

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'recovery_code' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], [
            'recovery_code' => 'kode pemulihan',
        ]);

        $this->recovery->recoverOwnerWithCode($validated['username'], $validated['recovery_code'], $validated['password']);
        RateLimiter::clear($key);

        return redirect()->route('login')->with('success', 'Password Owner berhasil direset. Silakan masuk dengan password baru.');
    }

    private function throttle(string $key, int $maxPerMinute, string $field): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxPerMinute)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([$field => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        RateLimiter::hit($key, 60);
    }
}
