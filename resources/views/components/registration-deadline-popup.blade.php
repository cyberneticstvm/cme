@props(['deadline'])

<dialog id="registration-deadline" class="poster-dialog registration-deadline-dialog" aria-labelledby="registration-deadline-title" aria-describedby="registration-deadline-description registration-deadline-time" aria-modal="true">
    <button type="button" class="poster-close" data-dismiss-poster aria-label="Close registration notice" autofocus>
        <x-icon name="plus" />
    </button>
    <div class="registration-deadline-copy">
        <p class="eyebrow">VISION X 2026 <span aria-hidden="true">&middot;</span> EYE CARE CME</p>
        <h2 id="registration-deadline-title">Registration <span>ending soon</span></h2>
        <p id="registration-deadline-description">Complete your free delegate registration by the deadline below.</p>
        <div class="registration-deadline-date">
            <x-icon name="calendar" />
            <time id="registration-deadline-time" datetime="{{ $deadline->toIso8601String() }}">
                <strong>{{ $deadline->format('l, j F Y') }}</strong>
                <span>{{ $deadline->format('g:i:s A') }} Indian Standard Time (IST)</span>
            </time>
        </div>
        <div class="registration-deadline-actions">
            <a class="button" href="{{ route('registrations.create') }}">Register for free <x-icon name="arrow-up-right" /></a>
            <button type="button" data-dismiss-poster>Continue browsing</button>
        </div>
    </div>
</dialog>
