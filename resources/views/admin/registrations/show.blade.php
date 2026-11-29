@extends('layouts.admin')
@section('title', 'Manage Registration')
@section('content')
<a class="admin-back-link" href="{{ route('admin.dashboard') }}"><x-icon name="arrow-left" />Back to registrations</a>
<div class="admin-page-heading admin-detail-heading"><div><p class="admin-eyebrow">DELEGATE REGISTRATION</p><h1>{{ $registration->full_name }}</h1><p class="admin-reference">{{ $registration->reference }}</p></div><span class="admin-status admin-status-{{ $registration->status->value }}"><i></i>{{ $registration->status->label() }}</span></div>
<x-admin-registration-tabs :registration="$registration" />
@if($errors->any())<div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary><strong>Please check the highlighted details.</strong><ul>@foreach($errors->getMessages() as $field => $messages)<li><a href="#{{ $field }}">{{ $messages[0] }}</a></li>@endforeach</ul></div>@endif
<div class="admin-detail-layout"><section class="admin-edit-card" aria-labelledby="details-heading"><div class="admin-card-heading"><span><x-icon name="users" /></span><div><h2 id="details-heading">Delegate details</h2><p>Keep contact and professional information up to date.</p></div></div><form action="{{ route('admin.registrations.update', $registration) }}" method="POST" data-admin-submit>@csrf @method('PUT')
<div class="admin-edit-grid">
@foreach([
    'full_name' => ['Full name', 'text', 120, 'name', 'Enter the delegate’s full name'],
    'email' => ['Email address', 'email', 254, 'email', 'name@example.com'],
    'phone' => ['Mobile number', 'tel', 24, 'tel', '+91 98765 43210'],
    'organisation' => ['Hospital / practice / organisation', 'text', 180, 'organization', 'Enter a hospital, practice or organisation'],
    'city' => ['City / town', 'text', 100, 'address-level2', 'Enter a city or town'],
    'state' => ['State / region', 'text', 100, 'address-level1', 'Enter a state or region'],
] as $name => [$label, $type, $maxLength, $autocomplete, $placeholder])
    <div class="admin-field">
        <label for="{{ $name }}">{{ $label }} @if($name !== 'organisation')<span>*</span>@else<small>Optional</small>@endif</label>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" maxlength="{{ $maxLength }}" autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}" value="{{ is_string(old($name, $registration->$name)) ? old($name, $registration->$name) : $registration->$name }}" @required($name !== 'organisation') @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        @error($name)<p class="admin-field-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
    </div>
@endforeach
<div class="admin-field">
    <label for="profession">Profession <span>*</span></label>
    <select id="profession" name="profession" required>
        <option value="" disabled @selected(blank(old('profession', $registration->profession->value)))>Select a profession</option>
        @foreach($professions as $profession)
            <option value="{{ $profession->value }}" @selected(old('profession', $registration->profession->value) === $profession->value)>{{ $profession->label() }}</option>
        @endforeach
    </select>
    @error('profession')<p class="admin-field-error">{{ $message }}</p>@enderror
</div>
<div class="admin-field">
    <label for="status">Registration status <span>*</span></label>
    <select id="status" name="status" required>
        <option value="" disabled @selected(blank(old('status', $registration->status->value)))>Select a registration status</option>
        @foreach($statuses as $status)
            <option value="{{ $status->value }}" @selected(old('status', $registration->status->value) === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </select>
    @error('status')<p class="admin-field-error">{{ $message }}</p>@enderror
</div>
<div class="admin-field">
    <label for="attendance_intention">Attendance intention</label>
    <select id="attendance_intention" name="attendance_intention" required @error('attendance_intention') aria-invalid="true" aria-describedby="attendance_intention-error" @enderror>
        <option value="" disabled @selected(blank(old('attendance_intention', $registration->attendance_intention->value)))>Select an attendance intention</option>
        @foreach($attendanceIntentions as $intention)
            <option value="{{ $intention->value }}" @selected(old('attendance_intention', $registration->attendance_intention->value) === $intention->value)>{{ $intention->label() }}</option>
        @endforeach
    </select>
    @error('attendance_intention')<p class="admin-field-error" id="attendance_intention-error">{{ $message }}</p>@enderror
</div>
</div><div class="admin-field admin-wide-field"><label for="message">Delegate message <small>Optional</small></label><textarea id="message" name="message" rows="3" maxlength="1500" placeholder="Questions, accessibility needs or a note from the delegate">{{ is_string(old('message', $registration->message)) ? old('message', $registration->message) : $registration->message }}</textarea>@error('message')<p class="admin-field-error">{{ $message }}</p>@enderror</div><div class="admin-internal-notes"><div class="admin-field"><label for="admin_notes"><x-icon name="lock" />Internal notes <small>Visible to admin only</small></label><textarea id="admin_notes" name="admin_notes" rows="4" maxlength="5000" placeholder="Follow-up notes, confirmation details or anything useful for the organising team">{{ is_string(old('admin_notes', $registration->admin_notes)) ? old('admin_notes', $registration->admin_notes) : $registration->admin_notes }}</textarea>@error('admin_notes')<p class="admin-field-error">{{ $message }}</p>@enderror</div></div><div class="admin-save-row"><button type="submit" class="admin-button admin-button-primary"><x-icon name="check" />Save changes</button><p>Changes are saved to this registration.<br>Email delivery is managed separately below.</p></div></form></section>
<aside class="admin-detail-aside">
    <section class="admin-summary-card" id="event-attendance" aria-labelledby="event-attendance-heading">
        <p class="admin-eyebrow">EVENT ATTENDANCE</p>
        <h2 id="event-attendance-heading">{{ $registration->checked_in_at ? 'Checked in' : 'Not checked in' }}</h2>
        @if($registration->checked_in_at)
            <p class="admin-email-help">{{ $registration->checked_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST<br>Recorded by {{ $registration->checked_in_by }}</p>
            @if($registration->certificate_id)
                <p class="admin-email-help">Clearing check-in revokes the issued certificate.</p>
            @endif
        @elseif($registration->status === \App\RegistrationStatus::Cancelled)
            <p class="admin-email-help">This registration is cancelled.</p>
        @elseif(!$manualCheckInOpen)
            <p class="admin-email-help">{{ \App\ManualCheckInDeadline::CLOSED_MESSAGE }}</p>
        @else
            <p class="admin-email-help">Record attendance here or scan the delegate’s QR pass at the check-in desk.</p>
        @endif
        <div class="admin-attendance-actions" id="checked_in">
            @if($registration->checked_in_at || ($manualCheckInOpen && $registration->status !== \App\RegistrationStatus::Cancelled))
                <form action="{{ route('admin.registrations.check-in.update', $registration) }}" method="POST" data-admin-submit>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="checked_in" value="{{ $registration->checked_in_at ? '0' : '1' }}">
                    <button type="submit" class="admin-button admin-button-navy"><x-icon name="check" />{{ $registration->checked_in_at ? 'Clear check-in' : 'Mark checked in' }}</button>
                </form>
            @endif
            <a class="admin-text-link" href="{{ route('admin.check-in.index') }}">Open check-in desk <x-icon name="arrow-up-right" /></a>
        </div>
    </section>
    <section class="admin-summary-card"><p class="admin-eyebrow">REGISTRATION TIMELINE</p><div class="admin-timeline-item"><span><x-icon name="calendar" /></span><div><strong>Registration received</strong><p>{{ $registration->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</p></div></div><div class="admin-timeline-item"><span><x-icon name="lock" /></span><div><strong>Event contact consent</strong><p>{{ $registration->consented_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</p></div></div><div class="admin-timeline-item"><span><x-icon name="check" /></span><div><strong>Last updated</strong><p>{{ $registration->updated_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</p></div></div></section>
<section class="admin-summary-card admin-email-card"><div class="admin-card-heading"><span><x-icon name="mail" /></span><div><h2>Email delivery</h2><p>Track both registration messages.</p></div></div>@foreach(['acknowledgement_sent_at' => 'Delegate acknowledgement', 'notification_sent_at' => 'Organiser notification'] as $attribute => $label)<div class="admin-email-status"><strong>{{ $label }}</strong><span class="{{ $registration->$attribute ? 'is-sent' : 'is-pending' }}">{{ $registration->$attribute ? 'Sent to mail service' : 'Pending' }}</span>@if($registration->$attribute)<small>{{ $registration->$attribute->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</small>@endif</div>@endforeach
@if(!$registration->acknowledgement_sent_at || !$registration->notification_sent_at)<form method="POST" action="{{ route('admin.registrations.emails', $registration) }}" data-admin-submit>@csrf<button class="admin-button admin-button-navy" type="submit"><x-icon name="mail" />Send pending emails</button></form><p class="admin-email-help">Only pending messages are sent. Save any contact changes before sending.</p>@endif</section>
<section class="admin-summary-card admin-delete-card"><p class="admin-eyebrow">REGISTRATION CONTROLS</p><h2>Remove registration</h2><p>Permanently remove this delegate and their registration details.</p><x-admin-delete-button :registration="$registration" /></section>
<div class="admin-detail-event"><x-icon name="eye" /><strong>Different expertise.<br>One purpose.</strong><p>VISION X 2026 &middot; 06 December<br>Sasthamcotta, Kerala</p></div></aside></div>
<x-admin-delete-dialog />
@endsection
