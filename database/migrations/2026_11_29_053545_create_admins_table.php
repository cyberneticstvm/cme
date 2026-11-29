<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $username = trim((string) config('admin.username'));
        $password = (string) config('admin.password');
        $initialPasswordHash = null;

        if ($username !== '' && $password !== '') {
            if (mb_strlen($username) > 100 || strlen($password) > 72 || str_contains($password, "\0")) {
                throw new RuntimeException('The configured admin credentials cannot be imported. Set a username of at most 100 characters and a password of at most 72 bytes, then retry the migration.');
            }

            $initialPasswordHash = Hash::make($password);
        }

        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 100)->unique();
            $table->string('password');
            $table->rememberToken();
        });

        if ($initialPasswordHash !== null) {
            DB::table('admins')->insert(['username' => $username, 'password' => $initialPasswordHash]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
