@extends('layouts.admin')
@section('title', 'Change Password')
@section('content')
<div class="admin-page-heading">
    <div>
        <h1>Change password</h1>
        <p>Changing the admin password signs you out on all devices.</p>
    </div>
</div>
<form action="{{ route('admin.password.update') }}" method="POST" class="admin-edit-card admin-password-form" data-admin-submit>
    @csrf
    @method('PUT')

    @if($errors->any())
        <div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary>{{ $errors->first() }}</div>
    @endif

    <div class="admin-field">
        <label for="current_password">Current password</label>
        <input type="password" name="current_password" id="current_password" maxlength="512" required autocomplete="current-password" placeholder="Enter your current password" @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
        @error('current_password')<p class="admin-field-error" id="current_password-error">{{ $message }}</p>@enderror
    </div>
    <div class="admin-field">
        <label for="password">New password</label>
        <input type="password" name="password" id="password" required autocomplete="new-password" placeholder="Enter your new password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        @error('password')<p class="admin-field-error" id="password-error">{{ $message }}</p>@enderror
    </div>
    <div class="admin-save-row">
        <button type="submit" class="admin-button admin-button-primary"><x-icon name="check" />Change password</button>
    </div>
</form>
@endsection
