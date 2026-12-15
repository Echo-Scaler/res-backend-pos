<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user) {
            return $this->redirectBasedOnRole($user);
        }

        return view('admin.auth.login');
    }

    /**
     * Handle login attempt.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->hasAnyRole(['OWNER', 'MANAGER', 'CASHIER', 'STAFF'])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Access denied. You do not have permission to access the POS system.',
            ])->onlyInput('email');
        }

        if ($user->two_factor_confirmed_at !== null && $user->two_factor_secret) {
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->put([
                '2fa_pending_user_id' => $user->id,
                '2fa_pending_remember' => $remember,
            ]);

            return redirect()->route('admin.two-factor.challenge');
        }

        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user);
    }

    /**
     * Show the 2FA OTP verification screen.
     */
    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('2fa_pending_user_id')) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor');
    }

    /**
     * Verify 6-digit TOTP or recovery code to complete login.
     */
    public function verifyTwoFactorChallenge(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        if (! $userId) {
            return redirect()->route('admin.login');
        }

        $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $user = User::findOrFail($userId);
        $code = trim((string) $request->input('code'));
        $secret = decrypt($user->two_factor_secret);

        $verified = TwoFactorAuthService::verify($secret, $code);

        if (! $verified && $user->two_factor_recovery_codes) {
            $recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true) ?: [];
            $idx = array_search($code, $recoveryCodes, true);
            if ($idx !== false) {
                unset($recoveryCodes[$idx]);
                $user->forceFill([
                    'two_factor_recovery_codes' => encrypt(json_encode(array_values($recoveryCodes))),
                ])->save();
                $verified = true;
            }
        }

        if (! $verified) {
            return back()->withErrors(['code' => 'Invalid 2FA verification or recovery code.']);
        }

        $remember = (bool) $request->session()->pull('2fa_pending_remember', false);
        $request->session()->forget('2fa_pending_user_id');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user);
    }

    /**
     * Redirect users to their dedicated dashboard based on role.
     */
    public function redirectBasedOnRole(User $user): RedirectResponse
    {
        if ($user->hasRole('OWNER')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('MANAGER')) {
            return redirect()->route('manager.dashboard');
        }

        if ($user->hasRole('CASHIER')) {
            return redirect()->route('cashier.dashboard');
        }

        if ($user->hasRole('STAFF')) {
            return redirect()->route('staff.dashboard');
        }

        Auth::logout();

        return redirect()->route('admin.login')->withErrors([
            'email' => 'Your account does not have a designated POS role assigned.',
        ]);
    }

    /**
     * Log the user out of the portal.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been successfully logged out.');
    }
}
