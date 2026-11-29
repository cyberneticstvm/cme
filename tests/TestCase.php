<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    protected const string ADMIN_USERNAME = 'event-admin';

    protected const string ADMIN_PASSWORD = 'Simple-Test#42';

    protected function createAdmin(string $username = self::ADMIN_USERNAME, string $password = self::ADMIN_PASSWORD): int
    {
        return DB::table('admins')->insertGetId(['username' => $username, 'password' => Hash::make($password)]);
    }

    protected function signInAsAdmin(): void
    {
        Auth::guard('admin')->loginUsingId($this->createAdmin());
        $this->withSession(['admin_last_activity' => now()->timestamp]);
    }
}
