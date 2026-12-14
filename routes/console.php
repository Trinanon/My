<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('make:admin {username}', function (string $username) {
    $user = User::where('username', mb_strtolower($username))->first();
    if (! $user) {
        $this->error('User not found. Sign up first.');

        return 1;
    }

    $user->update(['role' => 'admin']);
    $this->info("{$user->username} is now an admin.");

    return 0;
})->purpose('Give an existing user admin access');
