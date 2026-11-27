@extends('layouts.admin')
@section('title', 'Delegate Pass')
@section('content')
<a class="admin-back-link" href="{{ route('admin.dashboard') }}"><x-icon name="arrow-left" />Back to registrations</a>
<div class="admin-page-heading admin-detail-heading"><div><p class="admin-eyebrow">DELEGATE PASS</p><h1>{{ $registration->full_name }}</h1><p class="admin-reference">Registration ID {{ $registration->reference }}</p></div></div>
<x-admin-registration-tabs :registration="$registration" />
@if($errors->any())<div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary><strong>Please check these details.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($registration->checked_in_at)<div class="admin-attendance-banner"><x-icon name="check" /><div><strong>Attendance recorded &middot; {{ $registration->checked_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><p>Each registration permits one entry at the check-in desk.</p></div></div>@endif
<div class="admin-pass-column">
    <section class="admin-pass-card" aria-labelledby="pass-heading">
        <div class="admin-panel-heading"><div><h2 id="pass-heading">Delegate pass preview</h2></div></div>
        <div class="admin-pass-workspace">
            <div class="admin-pass-document">
                @if($pdfAvailable && $passReady)
                    <iframe src="{{ route('admin.registrations.pass.preview', $registration) }}#view=Fit" title="Delegate pass PDF preview"></iframe>
                    <a href="{{ route('admin.registrations.pass.preview', $registration) }}" class="admin-text-link" target="_blank" rel="noopener">Open PDF preview <x-icon name="arrow-up-right" /></a>
                @elseif(!$registration->canIssuePass())
                    <p>Passes are available for active registrations.</p>
                @elseif(!$pdfAvailable)
                    <p>The PDF service needs to be configured before issuing a pass.</p>
                @else
                    <p>Prepare the personalised PDF to review the delegate details and check-in QR code.</p>
                @endif
            </div>
            <div class="admin-pass-actions">
                <div class="admin-pass-recipient"><x-icon name="mail" /><div><span>REGISTERED EMAIL</span><strong>{{ $registration->email }}</strong></div></div>
                @if($pdfAvailable && $registration->canIssuePass())
                    @unless($passReady)
                        <form method="POST" action="{{ route('admin.registrations.pass.prepare-preview', $registration) }}" data-admin-submit>
                            @csrf
                            <button type="submit" class="admin-button admin-button-primary"><x-icon name="eye" />Prepare Preview</button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('admin.registrations.pass.send', $registration) }}" data-admin-submit>
                        @csrf
                        <button type="submit" class="admin-button {{ $passReady ? 'admin-button-primary' : 'admin-button-navy' }}"><x-icon name="mail" />{{ $registration->pass_sent_at ? 'Resend Email' : 'Send Email' }}</button>
                    </form>
                    @if($passReady)
                        <a class="admin-button admin-button-navy" href="{{ route('admin.registrations.pass.download', $registration) }}"><x-icon name="download" />Download PDF Pass</a>
                    @endif
                @endif
                @if($registration->pass_sent_at)
                    <p class="admin-pass-delivery">Last handed to the mail service<br><strong>{{ $registration->pass_sent_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><br>{{ $registration->pass_sent_to }}</p>
                @elseif($passReady)
                    <p class="admin-pass-delivery">PDF ready to send</p>
                @endif
            </div>
        </div>
    </section>
    <p class="admin-pass-note"><x-icon name="lock" />If you change delegate details, prepare a new pass so the registration and QR code stay in sync.</p>
</div>
@endsection
