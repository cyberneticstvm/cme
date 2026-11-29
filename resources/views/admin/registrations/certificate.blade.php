@extends('layouts.admin')
@section('title', 'Participation Certificate')
@section('content')
@php
    $eligibleForCertificate = $registration->canIssueCertificate();
    $cancelled = $registration->status === \App\RegistrationStatus::Cancelled;
@endphp
<a class="admin-back-link" href="{{ route('admin.dashboard') }}"><x-icon name="arrow-left" />Back to registrations</a>
<div class="admin-page-heading admin-detail-heading"><div><p class="admin-eyebrow">PARTICIPATION, RECOGNISED</p><h1>{{ $registration->full_name }}</h1><p class="admin-reference">Registration ID {{ $registration->reference }}</p></div><span @class(['admin-certificate-status', 'is-eligible' => $eligibleForCertificate])><x-icon name="{{ $eligibleForCertificate ? 'check' : 'lock' }}" />{{ $eligibleForCertificate ? 'Certificate available' : 'Certificate unavailable' }}</span></div>
<x-admin-registration-tabs :registration="$registration" />
@if($errors->any())<div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<div class="admin-certificate-layout"><section class="admin-certificate-preview-card" aria-labelledby="certificate-preview-heading"><div class="admin-card-heading"><span><x-icon name="eye" /></span><div><h2 id="certificate-preview-heading">Certificate preview</h2><p>A4 landscape PDF</p></div></div>
@if($eligibleForCertificate && $pdfAvailable)
    <iframe class="admin-certificate-frame" src="{{ route('admin.registrations.certificate.preview', $registration) }}#view=Fit" title="Participation certificate PDF preview"></iframe>
    <div class="admin-certificate-preview-actions">
        <a class="admin-button admin-button-navy" href="{{ route('admin.registrations.certificate.download', $registration) }}"><x-icon name="download" />{{ $registration->hasVerifiableCertificate() ? 'Download certificate PDF' : 'Download preview PDF' }}</a>
        <a class="admin-text-link" href="{{ route('admin.registrations.certificate.preview', $registration) }}" target="_blank" rel="noopener">Open PDF preview <x-icon name="arrow-up-right" /></a>
    </div>
    @unless($registration->hasVerifiableCertificate())
        <p class="admin-pass-note"><x-icon name="qr" />The preview shows a sample QR code. Issue the certificate to activate delegate verification.</p>
    @endunless
@elseif(!$eligibleForCertificate)
    <p class="admin-certificate-preview-unavailable">{{ $cancelled ? 'Certificate access is unavailable for cancelled registrations.' : 'Check this delegate in to preview or download a certificate.' }}</p>
@else
    <p class="admin-certificate-preview-unavailable">The PDF service needs to be configured before a preview is available.</p>
@endif
@if($registration->hasVerifiableCertificate())<div class="admin-certificate-record"><p><span>CERTIFICATE NUMBER</span><strong>{{ $registration->certificate_number }}</strong></p><p><span>ISSUED</span><strong>{{ $registration->certificate_issued_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><small>By {{ $registration->certificate_issued_by }}</small></p></div>@endif
</section>
<aside class="admin-certificate-delivery"><section class="admin-summary-card"><div class="admin-card-heading"><span><x-icon name="mail" /></span><div><h2>Certificate delivery</h2><p>Recognise verified event participation.</p></div></div>
<div class="admin-certificate-recipient"><span>REGISTERED DELEGATE</span><strong>{{ $registration->full_name }}</strong><p>{{ $registration->profession->label() }}</p><div><x-icon name="mail" /><span>{{ $registration->email }}</span></div></div>
@if($eligibleForCertificate)
<div class="admin-certificate-attendance"><x-icon name="check" /><div><strong>Attendance verified</strong><p>{{ $registration->checked_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST<br>Checked in by {{ $registration->checked_in_by }}</p></div></div>
@if($pdfAvailable)
<form method="POST" action="{{ route('admin.registrations.certificate.send', $registration) }}" data-admin-submit>@csrf<button type="submit" class="admin-button admin-button-primary"><x-icon name="mail" />{{ $registration->certificate_id ? ($registration->certificate_sent_at ? 'Resend certificate' : 'Send certificate PDF') : 'Generate & email certificate' }}</button></form>
@else<div class="admin-pass-locked"><x-icon name="lock" /><strong>PDF service awaiting setup</strong><p>The system administrator needs to finish PDF service setup before issuing certificates.</p></div>@endif
@elseif($cancelled)
<div class="admin-pass-locked"><x-icon name="lock" /><strong>Registration cancelled</strong></div>
@else
<div class="admin-pass-locked"><x-icon name="lock" /><strong>Event check-in required</strong><p>Record the delegate&rsquo;s attendance to generate their certificate.</p></div>
<a class="admin-button admin-button-navy" href="{{ route('admin.registrations.show', $registration) }}#event-attendance"><x-icon name="check" />Manage check-in status</a>
@endif
@if($registration->hasVerifiableCertificate())
    @if($registration->certificate_sent_at)<div class="admin-certificate-email-state is-sent"><span>HANDED TO THE MAIL SERVICE</span><strong>{{ $registration->certificate_sent_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><p>{{ $registration->certificate_sent_to }}</p></div>@else<div class="admin-certificate-email-state"><span>PDF GENERATED</span><strong>Email delivery pending</strong><p>Retry sending after SMTP is available. The existing certificate will be reused.</p></div>@endif
@endif
<p class="admin-certificate-privacy"><x-icon name="lock" />Delivery uses the email address saved on this registration. Save any delegate corrections before issuing or resending.</p>
</section><p class="admin-pass-note"><x-icon name="check" />Certificates recognise recorded participation. Their numbers remain consistent with the delegate&rsquo;s registration ID.</p></aside></div>
@endsection
