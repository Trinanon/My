<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function signup(): View
    {
        return view('auth.signup');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['username' => mb_strtolower(trim((string) $request->input('username')))]);
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $recoveryCode = DB::transaction(function () use ($data): string {
            $user = User::create([
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
            ]);

            return $user->issueRecoveryCode();
        });

        return redirect()->route('recovery-code.show')
            ->with('recovery_code', Crypt::encryptString($recoveryCode))
            ->with('recovery_context', 'signup');
    }

    public function showRecoveryCode(Request $request): Response
    {
        $encryptedCode = $request->session()->pull('recovery_code');
        abort_unless(is_string($encryptedCode), 404);
        $context = $request->session()->pull('recovery_context', 'signup');

        return response()->view('auth.recovery-code', [
            'recoveryCode' => Crypt::decryptString($encryptedCode),
            'context' => $context,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $username = $request->input('username');
        $recoveryCode = $request->input('recovery_code');
        $username = is_string($username) ? mb_strtolower(trim($username)) : '';
        $recoveryCode = is_string($recoveryCode) ? strtoupper(trim($recoveryCode)) : '';
        $request->merge([
            'username' => $username,
            'recovery_code' => $recoveryCode,
        ]);

        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:50'],
            'recovery_code' => ['required', 'string', 'max:64'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('password.help')
                ->withErrors($validator)
                ->withInput(['username' => $username]);
        }

        $data = $validator->validated();
        $newRecoveryCode = DB::transaction(function () use ($data): ?string {
            $user = User::where('username', $data['username'])->lockForUpdate()->first();
            if (! $user || ! $user->hasValidRecoveryCode($data['recovery_code'])) {
                return null;
            }

            $recoveryCode = $user->issueRecoveryCode();
            $user->forceFill([
                'password_hash' => Hash::make($data['new_password']),
                'remember_token' => Str::random(60),
            ])->save();

            return $recoveryCode;
        });
        if ($newRecoveryCode === null) {
            return redirect()->route('password.help')
                ->withErrors(['recovery' => 'Username or recovery code is incorrect.'])
                ->withInput(['username' => $username]);
        }

        return redirect()->route('recovery-code.show')
            ->with('recovery_code', Crypt::encryptString($newRecoveryCode))
            ->with('recovery_context', 'reset');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);
        $credentials['username'] = mb_strtolower(trim($credentials['username']));

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'username' => 'Username or password is incorrect.',
            ]);
        }

        $request->session()->regenerate();
        $request->user()->loginLogs()->create([
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            'logged_at' => now(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
