<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SsoConsumeController extends Controller
{
    /**
     * Consume a one-time signed jump link from Portal A.
     * Query: email, expires (unix), nonce, signature
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $secret = trim((string) config('services.sso.secret', ''));
        if ($secret === '') {
            abort(503, 'SSO is not configured.');
        }

        $email = strtolower(trim((string) $request->query('email', '')));
        $expires = (string) (int) $request->query('expires', 0);
        $nonce = trim((string) $request->query('nonce', ''));
        $signature = strtolower(trim((string) $request->query('signature', '')));

        if ($email === '' || (int) $expires < 1 || $nonce === '' || $signature === '') {
            abort(403, 'Invalid SSO link.');
        }

        if ((int) $expires < time()) {
            abort(403, 'SSO link expired. Open DIG again from the other portal.');
        }

        // Must match Portal A: email|expires|nonce  (expires as digits string)
        $payload = $email.'|'.$expires.'|'.$nonce;
        $expected = hash_hmac('sha256', $payload, $secret);

        if (! hash_equals($expected, $signature)) {
            abort(403, 'Invalid SSO signature.');
        }

        // One-time use (survives ~2 minutes in cache)
        $cacheKey = 'sso_nonce:'.hash('sha256', $nonce);
        if (! Cache::add($cacheKey, 1, 120)) {
            abort(403, 'SSO link already used.');
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->isSuperAdmin()) {
            abort(403, 'SSO user not found or not super admin.');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->put('sso_from_portal_a', true);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
