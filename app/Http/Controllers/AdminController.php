<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->role === 'admin', 403);
        $encryptedRecoveryCode = $request->session()->pull('issued_recovery_code');
        $recoveryCode = is_string($encryptedRecoveryCode)
            ? Crypt::decryptString($encryptedRecoveryCode)
            : null;
        $recoveryUsername = $request->session()->pull('issued_recovery_username');

        $response = response()->view('admin', [
            'users' => User::query()
                ->select(['id', 'username', 'role', 'created_at'])
                ->withMax('loginLogs', 'logged_at')
                ->latest()
                ->get(),
            'logins' => LoginLog::query()
                ->with('user:id,username')
                ->latest('logged_at')
                ->limit(100)
                ->get(),
            'recoveryCode' => $recoveryCode,
            'recoveryUsername' => $recoveryUsername,
        ]);

        if ($recoveryCode !== null) {
            $response->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    public function issueRecoveryCode(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $recoveryCode = $user->issueRecoveryCode();

        return redirect()->route('admin.index')
            ->with('issued_recovery_code', Crypt::encryptString($recoveryCode))
            ->with('issued_recovery_username', $user->username);
    }
}
