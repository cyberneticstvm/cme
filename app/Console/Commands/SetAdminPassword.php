<?php

namespace App\Console\Commands;

use App\Auth\DatabaseAdminProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

#[Signature('admin:set-password {username}')]
#[Description('Create an admin account or update its password')]
class SetAdminPassword extends Command
{
    public function handle(): int
    {
        $username = trim($this->argument('username'));
        if ($username === '' || mb_strlen($username) > 100) {
            $this->error('The username must be between 1 and 100 characters.');

            return self::FAILURE;
        }

        $password = $this->secret('New password', false);
        if (! is_string($password) || trim($password) === '') {
            $this->error('Enter a password.');

            return self::FAILURE;
        }

        if (! DatabaseAdminProvider::supportsPassword($password)) {
            $this->error('The password must be at most '.DatabaseAdminProvider::MAX_PASSWORD_BYTES.' bytes and cannot contain a null character.');

            return self::FAILURE;
        }

        DB::table('admins')->upsert([
            'username' => $username,
            'password' => Hash::make($password),
        ], ['username'], ['password']);

        $this->info('Admin password saved.');

        return self::SUCCESS;
    }
}
