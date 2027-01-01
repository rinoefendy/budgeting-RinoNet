<?php

namespace App\Http\Controllers;

use App\Constants\UserConst;
use App\Usecase\Budgeting\CentralAuthUsecase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        protected CentralAuthUsecase $centralAuth
    ) {}

    public function login()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('_admin.auth.login');
    }

    public function doLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($credentials['email']);
        $password = $credentials['password'];

        if ($this->centralAuth->isEnabled()) {
            $user = $this->centralAuth->authenticateAndSyncShadow($login, $password);

            if ($user) {
                $remember = $request->has('remember') ? $request->boolean('remember') : true;
                Auth::login($user, $remember);
                $request->session()->regenerate();

                return $this->redirectByRole($user);
            }

            return back()->withErrors([
                'login_error' => 'Username/Email atau Password tidak sesuai, atau akun tidak memiliki akses ke Budgeting RinoNet.',
            ])->onlyInput('email');
        }

        $matchedEmail = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? \Illuminate\Support\Facades\DB::table('users')
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($login)])
                ->where('is_active', 1)
                ->whereNull('deleted_at')
                ->value('email')
            : \Illuminate\Support\Facades\DB::table('users')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($login)])
                ->where('is_active', 1)
                ->whereNull('deleted_at')
                ->value('email');

        if ($matchedEmail && Auth::attempt(['email' => $matchedEmail, 'password' => $password, 'is_active' => 1])) {
            $request->session()->regenerate();

            return $this->redirectByRole(Auth::user());
        }

        return back()->withErrors([
            'login_error' => 'Username/Email atau Password tidak sesuai, periksa kembali.',
        ])->onlyInput('email');
    }

    private function redirectByRole($user)
    {
        switch ($user->access_type) {
            case UserConst::SUPERADMIN:
                return redirect()->route('admin.dashboard');
            default:
                return redirect()->intended(route('admin.dashboard'));
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function impersonate(Request $request)
    {
        $token = (string) $request->query('token', '');
        $result = $this->centralAuth->consumeImpersonationToken($token);

        if (! $result) {
            return redirect()->route('login')->withErrors([
                'login_error' => 'Link masuk sementara tidak valid, sudah dipakai, atau kedaluwarsa (30 detik).',
            ]);
        }

        Auth::login($result['user'], false);
        $request->session()->regenerate();
        $request->session()->put([
            'central_role' => $result['role'],
            'central_permissions' => $result['permissions'],
            'impersonated_by' => $result['actor_username'],
            'impersonate_mode' => $result['mode'],
            'impersonate_role' => $result['role'],
            'impersonate_expires_at' => now()->addMinutes(32)->timestamp,
        ]);

        return redirect()->route('admin.dashboard');
    }

    public function extendImpersonation(Request $request)
    {
        if (! $request->session()->has('impersonated_by')) {
            return response()->json(['message' => 'Bukan sesi uji coba.'], 400);
        }

        $newExpiresAt = now()->addMinutes(32)->timestamp;
        $request->session()->put('impersonate_expires_at', $newExpiresAt);

        return response()->json([
            'ok' => true,
            'expires_at' => $newExpiresAt,
        ]);
    }
}
