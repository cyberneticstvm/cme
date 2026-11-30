@extends('layouts.admin')
@section('title', 'Add Registration')
@section('content')
<a class="admin-back-link" href="{{ route('admin.dashboard') }}"><x-icon name="arrow-left" />Back to registrations</a>
<div class="admin-page-heading">
    <div><h1>Add registration</h1><p>Register an attendee directly from the admin workspace.</p></div>
</div>
@if($errors->any())
    <div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary>
        <strong>Please check the registration details.</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<form class="admin-edit-card" action="{{ route('admin.registrations.store') }}" method="POST" data-admin-submit>
    @csrf
    <div class="admin-edit-grid">
        @include('admin.registrations.fields', ['registration' => null])
    </div>
    <div class="admin-field admin-wide-field">
        <label for="message">Delegate message <small>Optional</small></label>
        <textarea id="message" name="message" rows="3" maxlength="1500" placeholder="Questions, accessibility needs or a note from the delegate" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ is_string(old('message')) ? old('message') : '' }}</textarea>
        @error('message')<p class="admin-field-error" id="message-error">{{ $message }}</p>@enderror
    </div>
    <div class="admin-wide-field">
        <label class="admin-registration-consent" for="consent">
            <input type="checkbox" id="consent" name="consent" value="1" required @checked(old('consent') === '1') @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
            <span>The attendee agreed to Devi Eye Hospital using their details for registration and event updates. *</span>
        </label>
        @error('consent')<p class="admin-field-error" id="consent-error">{{ $message }}</p>@enderror
    </div>
    <div class="admin-save-row">
        <button type="submit" class="admin-button admin-button-primary"><x-icon name="check" />Save registration</button>
        <p>You can send emails or generate a gate pass from the saved registration.</p>
    </div>
</form>
@endsection
