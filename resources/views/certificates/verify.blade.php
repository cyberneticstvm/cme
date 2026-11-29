@extends('layouts.site')

@section('title', 'Certificate Verification | VISION X 2026')
@section('description', 'Verify a certificate of participation for the VISION X 2026 Optometry CME Programme.')
@section('head')
    <link rel="stylesheet" href="{{ asset('css/certificate-verification.css') }}?v={{ filemtime(public_path('css/certificate-verification.css')) }}">
@endsection

@section('content')
    <section class="verification-page" aria-labelledby="verification-name">
        <article class="container verification-card">
            <header class="verification-header">
                @if ($registration === null)
                    <h1 id="verification-name">Certificate preview</h1>
                    <p>Scan the QR code on an issued certificate to verify participation in VISION X 2026.</p>
                @else
                    <p class="verification-status"><x-icon name="check" /> Certificate verified</p>
                    <h1 id="verification-name">{{ $registration->full_name }}</h1>
                    <p>Certificate of Participation</p>
                @endif
            </header>

            @if ($registration !== null)
            <div class="verification-details">
                <section aria-labelledby="verification-delegate-heading">
                    <h2 id="verification-delegate-heading">Delegate details</h2>
                    <dl>
                        <div><dt>Profession</dt><dd>{{ $registration->profession->label() }}</dd></div>
                        @if(filled($registration->organisation))
                            <div><dt>Organisation</dt><dd>{{ $registration->organisation }}</dd></div>
                        @endif
                        <div><dt>Certificate number</dt><dd>{{ $registration->certificate_number }}</dd></div>
                        <div><dt>Issued on</dt><dd><time datetime="{{ $registration->certificate_issued_at->timezone('Asia/Kolkata')->toDateString() }}">{{ $registration->certificate_issued_at->timezone('Asia/Kolkata')->format('j F Y') }}</time></dd></div>
                    </dl>
                </section>

                <section aria-labelledby="verification-event-heading">
                    <h2 id="verification-event-heading">CME details</h2>
                    <dl>
                        <div><dt>Programme</dt><dd>VISION X 2026 Optometry CME Programme</dd></div>
                        <div><dt>Event date</dt><dd><time datetime="2026-12-06">Sunday, 6 December 2026</time></dd></div>
                        <div><dt>Venue</dt><dd>Gemini Heights Auditorium, Sasthamcotta, Kerala</dd></div>
                        <div><dt>Organisers</dt><dd>Devi Eye Hospital in association with Indian Optometrists Association Kerala</dd></div>
                    </dl>
                    <a class="verification-schedule" href="{{ route('program-schedule') }}">View programme schedule <x-icon name="arrow-up-right" /></a>
                </section>
            </div>
            @endif
        </article>
    </section>
@endsection
