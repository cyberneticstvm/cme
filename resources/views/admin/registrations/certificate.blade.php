@extends('layouts.admin')
@section('title', 'Participation Certificate')
@section('content')
<a class="admin-back-link" href="{{ route('admin.dashboard') }}"><x-icon name="arrow-left" />Back to registrations</a>
<div class="admin-page-heading admin-detail-heading"><div><p class="admin-eyebrow">PARTICIPATION, RECOGNISED</p><h1>{{ $registration->full_name }}</h1><p class="admin-reference">Registration ID {{ $registration->reference }}</p></div><span @class(['admin-certificate-status', 'is-eligible' => $registration->canViewCertificate()])><x-icon name="{{ $registration->canViewCertificate() ? 'check' : 'lock' }}" />{{ $registration->canViewCertificate() ? 'Certificate available' : 'Certificate unavailable' }}</span></div>
<x-admin-registration-tabs :registration="$registration" />
@if($errors->any())<div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<div class="admin-certificate-layout"><section class="admin-certificate-preview-card" aria-labelledby="certificate-preview-heading"><div class="admin-card-heading"><span><x-icon name="eye" /></span><div><h2 id="certificate-preview-heading">Certificate preview</h2><p>A4 landscape PDF</p></div></div>
@if($registration->canViewCertificate() && $pdfAvailable)
    <iframe class="admin-certificate-frame" src="{{ route('admin.registrations.certificate.preview', $registration) }}#view=Fit" title="Participation certificate PDF preview"></iframe>
    <div class="admin-certificate-preview-actions">
        <a class="admin-button admin-button-navy" href="{{ route('admin.registrations.certificate.download', $registration) }}"><x-icon name="download" />Download certificate PDF</a>
        <a class="admin-text-link" href="{{ route('admin.registrations.certificate.preview', $registration) }}" target="_blank" rel="noopener">Open PDF preview <x-icon name="arrow-up-right" /></a>
    </div>
@elseif(!$registration->canViewCertificate())
    <p class="admin-certificate-preview-unavailable">Certificate access is available for active registrations.</p>
@else
    <p class="admin-certificate-preview-unavailable">The PDF service needs to be configured before a preview is available.</p>
@endif
@if($registration->certificate_id)<div class="admin-certificate-record"><p><span>CERTIFICATE NUMBER</span><strong>{{ $registration->certificate_number }}</strong></p><p><span>ISSUED</span><strong>{{ $registration->certificate_issued_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><small>By {{ $registration->certificate_issued_by }}</small></p></div>@endif
</section>
<aside class="admin-certificate-delivery"><section class="admin-summary-card"><div class="admin-card-heading"><span><x-icon name="mail" /></span><div><h2>Certificate delivery</h2><p>Recognise verified event participation.</p></div></div>
<div class="admin-certificate-recipient"><span>REGISTERED DELEGATE</span><strong>{{ $registration->full_name }}</strong><p>{{ $registration->profession->label() }}</p><div><x-icon name="mail" /><span>{{ $registration->email }}</span></div></div>
@if($registration->canIssueCertificate())
<div class="admin-certificate-attendance"><x-icon name="check" /><div><strong>Attendance verified</strong><p>{{ $registration->checked_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST<br>Checked in by {{ $registration->checked_in_by }}</p></div></div>
@if($pdfAvailable)
<form method="POST" action="{{ route('admin.registrations.certificate.send', $registration) }}" data-admin-submit>@csrf<button type="submit" class="admin-button admin-button-primary"><x-icon name="mail" />{{ $registration->certificate_id ? ($registration->certificate_sent_at ? 'Resend certificate' : 'Send certificate PDF') : 'Generate & email certificate' }}</button></form>
@else<div class="admin-pass-locked"><x-icon name="lock" /><strong>PDF service awaiting setup</strong><p>The system administrator needs to finish PDF service setup before issuing certificates.</p></div>@endif
@elseif($registration->canViewCertificate())
<div class="admin-pass-locked"><x-icon name="lock" /><strong>Event check-in required for email</strong><p>Record the delegate&rsquo;s attendance to email the certificate.</p></div>
<a class="admin-button admin-button-navy" href="{{ route('admin.check-in.index') }}"><x-icon name="qr" />Open event check-in</a>
@else
<div class="admin-pass-locked"><x-icon name="lock" /><strong>Registration cancelled</strong></div>
@endif
@if($registration->certificate_sent_at)<div class="admin-certificate-email-state is-sent"><span>HANDED TO THE MAIL SERVICE</span><strong>{{ $registration->certificate_sent_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</strong><p>{{ $registration->certificate_sent_to }}</p></div>@elseif($registration->certificate_id)<div class="admin-certificate-email-state"><span>PDF GENERATED</span><strong>Email delivery pending</strong><p>Retry sending after SMTP is available. The existing certificate will be reused.</p></div>@endif
<p class="admin-certificate-privacy"><x-icon name="lock" />Delivery uses the email address saved on this registration. Save any delegate corrections before issuing or resending.</p>
</section><p class="admin-pass-note"><x-icon name="check" />Certificates recognise recorded participation. Their numbers remain consistent with the delegate&rsquo;s registration ID.</p></aside></div>
@endsection
