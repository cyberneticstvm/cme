<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.password');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $guard = Auth::guard('admin');
        $admin = $guard->user();
        $currentHash = $admin->getAuthPassword();
        if (! $guard->getProvider()->validateCredentials($admin, ['password' => $request->validated('current_password')])) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }

        $updated = DB::table('admins')->where('id', $admin->getAuthIdentifier())->where('password', $currentHash)
            ->update(['password' => Hash::make($request->validated('password'))]);

        if ($updated !== 1) {
            throw ValidationException::withMessages(['current_password' => 'The password has changed. Sign in again and retry.']);
        }

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('admin.login')->with('status', 'Password changed. Sign in with your new password.');
    }
}
