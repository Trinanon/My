<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('admin', [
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
        ]);
    }
}
