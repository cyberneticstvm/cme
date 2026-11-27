@php($registrationIsOpen = \App\RegistrationDeadline::isOpen())
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>VISION X 2026 | Eye Care CME &middot; Sasthamcotta, Kerala</title>
<meta name="description" content="Join VISION X 2026 on 6 December 2026 in Sasthamcotta. A CME programme for doctors, optometrists and opticians by Devi Eye Hospital in association with IOA Kerala.">
<meta name="theme-color" content="#092d62"><link rel="canonical" href="{{ url('/') }}">
<meta property="og:type" content="website"><meta property="og:title" content="VISION X 2026 &mdash; A shared vision. A brighter tomorrow."><meta property="og:description" content="Eye care CME programme &middot; 6 December 2026 &middot; Sasthamcotta, Kerala."><meta property="og:url" content="{{ url('/') }}"><meta property="og:image" content="{{ asset('images/visionx-2026-event-poster.jpeg') }}"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="preload" as="image" href="{{ asset('images/eye-hero.jpg') }}"><link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ filemtime(public_path('css/home.css')) }}"><script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script><script src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/poster-popup.css') }}?v={{ filemtime(public_path('css/poster-popup.css')) }}">
<script type="module" src="{{ asset('js/poster-popup.js') }}?v={{ filemtime(public_path('js/poster-popup.js')) }}"></script>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Event', 'name' => 'VISION X 2026 CME Programme', 'description' => 'A continuing medical education programme for doctors, optometrists, opticians and eye care professionals.', 'startDate' => '2026-12-06T08:45:00+05:30', 'endDate' => '2026-12-06T16:30:00+05:30', 'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode', 'location' => ['@type' => 'Place', 'name' => 'Gemini Heights Auditorium', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Sasthamcotta', 'addressRegion' => 'Kerala', 'addressCountry' => 'IN']], 'image' => [asset('images/visionx-2026-event-poster.jpeg')], 'url' => url('/'), 'organizer' => ['@type' => 'Organization', 'name' => 'Devi Eye Hospital']], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<x-site-header />
<main id="main">
<section class="hero" id="home" aria-label="Welcome to Vision X 2026"><div class="hero-photo"><img class="hero-slide is-active" src="{{ asset('images/eye-hero.jpg') }}" alt="Close-up of a human eye with a detailed blue iris" width="1800" height="1200" fetchpriority="high" data-eye-slide><img class="hero-slide" src="{{ asset('images/clinical-care.jpg') }}" alt="Doctor wearing a stethoscope and using a mobile device" width="1200" height="800" aria-hidden="true"><div class="photo-wash"></div><div class="iris-orbit" aria-hidden="true"><span></span><i></i></div><span class="image-label">A CLOSER LOOK. A GREATER VISION.</span></div><div class="container hero-content"><p class="eyebrow"><span></span> CONTINUING MEDICAL EDUCATION</p><h1>A shared vision.<br>A <em>brighter</em><br>tomorrow.</h1><p class="hero-description">Discover new perspectives in eye care.<br>Connect, learn and move practice forward at<br class="desktop-break"> <strong>VISION X 2026.</strong></p><div class="hero-actions"><a href="{{ route('program-schedule') }}" class="button">View the program schedule <x-icon name="arrow-up-right" /></a><a href="{{ route('registrations.create') }}" class="text-link">{{ $registrationIsOpen ? 'Register for free' : 'Registration closed' }} <x-icon name="arrow-right" /></a></div><div class="hero-partners"><img src="{{ asset('images/devi-eye-hospital-transparent.png') }}" alt="Devi Eye Hospital" width="110" height="78"><span>IN ASSOCIATION<br>WITH</span><img src="{{ asset('images/ioa-kerala.png') }}" alt="Indian Optometrists Association, Kerala" width="66" height="69"><div class="partner-name">Indian Optometrists<br>Association <strong>Kerala</strong></div></div></div><div class="slide-controls"><span class="slide-number">01 <i>/ 02</i></span><button data-slide="0" class="slide-dot selected" aria-label="Show eye photograph" aria-pressed="true"></button><button data-slide="1" class="slide-dot" aria-label="Show clinical care photograph" aria-pressed="false"></button><button class="slider-pause" aria-label="Pause slideshow"><svg class="icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zm8 0h4v16h-4z"/></svg></button></div><span class="hero-side-note">SCIENCE &middot; PRACTICE &middot; CONNECTION</span></section>
<section class="event-bar" aria-label="Event at a glance"><div class="container event-bar-inner"><div class="event-detail"><span class="line-icon" aria-hidden="true"><x-icon name="calendar" /></span><div><span class="small-label">SAVE THE DATE</span><strong>06 December 2026</strong><span>Sunday &middot; 8:45 AM–4:30 PM IST</span></div></div><div class="event-detail"><span class="line-icon" aria-hidden="true"><x-icon name="pin" /></span><div><span class="small-label">MEET US IN</span><strong>Gemini Heights Auditorium</strong><span>Sasthamcotta, Kerala</span></div></div><a href="{{ asset('visionx-2026.ics') }}" download class="calendar-link">Add to my calendar <x-icon name="arrow-up-right" /></a></div></section>
<section class="section about" id="about" data-lazy-section><div class="container about-grid"><div class="about-visual"><x-lazy-image src="{{ asset('images/clinical-care.jpg') }}" alt="Doctor in a white coat with a stethoscope" width="1200" height="800" /><div class="visual-tag"><span class="spark" aria-hidden="true"><x-icon name="spark" /></span><div>Better knowledge.<br><strong>Better eye care.</strong></div></div><span class="vertical-caption">A MEETING OF MINDS. A VISION FOR THE FUTURE.</span></div><div class="about-copy"><p class="eyebrow">WELCOME TO VISION X 2026</p><h2>Advancing eye care.<br><span>Inspiring what&rsquo;s next.</span></h2><p class="lead">Great care begins with a willingness to keep learning.</p><p>VISION X 2026 brings doctors, optometrists and opticians together for a continuing medical education programme in Sasthamcotta, Kerala. A space to explore ideas, share perspectives and strengthen the connections that support everyday eye care.</p><p>Organised by <strong>Devi Eye Hospital</strong> in association with the <strong>Indian Optometrists Association, Kerala</strong>, this is an invitation to look ahead, together.</p><div class="about-bottom"><div><strong>One community.</strong><span>A shared commitment to vision.</span></div><a class="circle-link" href="#community" aria-label="Explore who should attend"><x-icon name="arrow-up-right" /></a></div></div></div></section>
<section class="expertise-section" id="community" data-lazy-section>
    <div class="expertise-orbit" aria-hidden="true"></div>
    <div class="container">
        <div class="section-heading expertise-heading">
            <div><p class="eyebrow">DIFFERENT EXPERTISE. ONE PURPOSE.</p><h2>Three perspectives.<br><span>One extraordinary community.</span></h2></div>
            <p>For the minds that question. The hands that care.<br>The people who help the world see better.</p>
        </div>
        <div class="expertise-grid">
            <article class="expertise-card expertise-doctors">
                <div class="expertise-card-top"><span>01 / CLINICAL CARE</span><span class="expertise-pill">DOCTORS</span></div>
                <div class="expertise-symbol" aria-hidden="true"><svg viewBox="0 0 64 64"><path d="M17 10v18a12 12 0 0 0 24 0V10M12 10h10m14 0h10M29 40v7a10 10 0 0 0 20 0v-7"/><circle cx="49" cy="35" r="5"/></svg><span></span></div>
                <h3>Lead with insight.</h3><p>Bring your clinical perspective to a wider conversation on patient-centred eye care. Share knowledge that makes a difference.</p>
                <div class="expertise-tags"><span>Clinical perspectives</span><span>Patient care</span></div>
                <a href="#programme" class="expertise-link">Explore the programme <span aria-hidden="true"><x-icon name="arrow-up-right" /></span></a>
            </article>
            <article class="expertise-card expertise-optometrists">
                <div class="expertise-card-top"><span>02 / VISION SCIENCE</span><span class="expertise-pill">OPTOMETRISTS</span></div>
                <div class="expertise-symbol" aria-hidden="true"><svg viewBox="0 0 64 64"><path d="M5 32s10-17 27-17 27 17 27 17-10 17-27 17S5 32 5 32Z"/><circle cx="32" cy="32" r="10"/><circle cx="32" cy="32" r="3"/><path d="M32 5v6m0 42v6M5 12l6 6m42 28 6 6"/></svg><span></span></div>
                <h3>Look a little further.</h3><p>Discover fresh ideas in vision science. Exchange practice insights and find new inspiration among people who share your focus.</p>
                <div class="expertise-tags"><span>Vision science</span><span>Shared learning</span></div>
                <a href="#programme" class="expertise-link">Discover new perspectives <span aria-hidden="true"><x-icon name="arrow-up-right" /></span></a>
            </article>
            <article class="expertise-card expertise-opticians">
                <div class="expertise-card-top"><span>03 / OPTICAL EXPERTISE</span><span class="expertise-pill">OPTICIANS</span></div>
                <div class="expertise-symbol" aria-hidden="true"><svg viewBox="0 0 64 64"><circle cx="17" cy="35" r="12"/><circle cx="47" cy="35" r="12"/><path d="M29 34h6M5 32l5-17h9m40 17-5-17h-9"/></svg><span></span></div>
                <h3>Connect your craft.</h3><p>Bring optical expertise into a community built on collaboration. Connect with fellow professionals and broaden your outlook.</p>
                <div class="expertise-tags"><span>Optical practice</span><span>Collaboration</span></div>
                <a href="#programme" class="expertise-link">Find your next connection <span aria-hidden="true"><x-icon name="arrow-up-right" /></span></a>
            </article>
        </div>
        <div class="expertise-note"><span class="expertise-note-mark" aria-hidden="true"><x-icon name="spark" /></span><p>Different disciplines. <strong>A shared commitment to better vision.</strong></p><a href="{{ $registrationIsOpen ? route('registrations.create') : route('registrations.recover') }}">{{ $registrationIsOpen ? 'Be part of VISION X' : 'Recover registration ID' }} <span aria-hidden="true"><x-icon name="arrow-right" /></span></a></div>
    </div>
</section>
<section class="section programme" id="programme" data-lazy-section><div class="container"><div class="section-heading"><div><p class="eyebrow">EXPAND YOUR PERSPECTIVE</p><h2>Knowledge that goes<br><span>beyond the classroom.</span></h2></div><div><p>A fresh outlook on learning and collaboration.</p><a class="text-link" href="{{ route('program-schedule') }}">View the program schedule <x-icon name="arrow-right" /></a></div></div><div class="programme-grid"><div class="programme-image programme-visual"><span class="programme-photo-accent" aria-hidden="true"></span><x-lazy-image src="{{ asset('images/optometry-examination.jpg') }}" alt="Optometrist performing a slit-lamp eye examination in a modern clinic" width="1536" height="1024" /><div><span>VISION X 2026</span><h3>See more.<br>Think further.</h3></div></div><div class="learning-list"><article><span>01</span><div><h3>Explore new perspectives</h3><p>Make room for fresh ideas in vision science and the evolving landscape of eye care.</p></div><span aria-hidden="true"><x-icon name="arrow-up-right" /></span></article><article><span>02</span><div><h3>Connect knowledge with practice</h3><p>Reflect on how shared clinical understanding can inform everyday professional decisions.</p></div><span aria-hidden="true"><x-icon name="arrow-up-right" /></span></article><article><span>03</span><div><h3>Build meaningful connections</h3><p>Meet a community with a common commitment to vision.</p></div><span aria-hidden="true"><x-icon name="arrow-up-right" /></span></article><p class="programme-note">The day includes optometry talks and hands-on workshops in Low Vision Aid, OCT, Prism, A-Scan and B-Scan.</p></div></div></div></section>
<section class="speakers" id="speakers" data-lazy-section><div class="container speakers-inner"><div><p class="eyebrow">THE VOICES BEHIND THE VISION</p><h2>Perspectives worth<br>coming together for.</h2><p>Meet the speakers leading sessions on spectacle correction, paediatric eye care and low vision rehabilitation.</p><a href="{{ route('program-schedule') }}#sessions" class="text-link light">Meet the speakers <x-icon name="arrow-right" /></a></div><div class="faculty-art" aria-hidden="true"><div class="faculty-ring"></div><span class="faculty-cross"><x-icon name="spark" /></span><div class="faculty-label"><span>VISION X 2026</span><strong>Optometry CME</strong><span>SESSIONS &amp; SPEAKERS</span></div></div></div></section>
<section class="section venue" id="venue" data-lazy-section><div class="container venue-grid"><div><p class="eyebrow">THE DESTINATION</p><h2>A fresh perspective.<br><span>A familiar welcome.</span></h2><p class="lead">See you in Sasthamcotta.</p><p>Join the eye care community in Kerala for a day dedicated to continuing education and professional connection.</p><div class="venue-address"><span aria-hidden="true"><x-icon name="pin" /></span><div><strong>Gemini Heights Auditorium</strong><p>Sasthamcotta, Kerala</p></div></div><a class="text-link" href="https://www.google.com/maps/search/?api=1&amp;query=Gemini+Heights+Auditorium%2C+Sasthamcotta%2C+Kerala" target="_blank" rel="noopener">Explore the location <x-icon name="arrow-up-right" /></a></div><a class="poster-card" href="{{ asset('images/visionx-2026-event-poster.jpeg') }}" target="_blank" rel="noopener"><x-lazy-image src="{{ asset('images/visionx-2026-event-poster.jpeg') }}" alt="Official VISION X 2026 announcement: Sunday, 6 December 2026, Sasthamcotta; Devi Eye Hospital in association with IOA Kerala" width="1254" height="1254" /><span>THE OFFICIAL ANNOUNCEMENT <x-icon name="arrow-up-right" /></span></a></div></section>
<section class="registration-section" id="registration" data-lazy-section aria-labelledby="registration-heading">
    <div class="container">
        <div class="registration-invitation">
            <div class="registration-copy">
                <p class="eyebrow">MAKE SPACE FOR WHAT&rsquo;S NEXT</p>
                <span class="registration-availability">@if ($registrationIsOpen)<span class="live-dot"></span>@endif{{ $registrationIsOpen ? 'Delegate registration is open' : 'Delegate registration is closed' }}</span>
                <h2 id="registration-heading">Your next perspective<br><span>starts here.</span></h2>
                <p class="registration-description">Step away from the everyday. Join a community of eye care professionals for a day of learning, fresh ideas and meaningful connections.</p>
                <div class="registration-actions">
                    <a href="{{ $registrationIsOpen ? route('registrations.create') : route('registrations.recover') }}" class="button">{{ $registrationIsOpen ? 'Register for the CME' : 'Recover registration ID' }} <x-icon name="arrow-up-right" /></a>
                    <a href="{{ route('program-schedule') }}" class="registration-programme-link">Program Schedule <x-icon name="arrow-up-right" /></a>
                </div>
                <div class="registration-community"><span>ONE COMMUNITY. A SHARED VISION.</span><p>Doctors <i aria-hidden="true"></i> Optometrists <i aria-hidden="true"></i> Opticians</p></div>
            </div>
            <div class="registration-event-card">
                <div class="registration-card-heading"><span>YOUR NEXT CME</span><span class="registration-edition">VISION X 2026</span></div>
                <div class="registration-event-date"><strong aria-hidden="true">06</strong><div><span>SUNDAY</span><time datetime="2026-12-06" aria-label="Sunday, 6 December 2026">December 2026</time><p>A day for new perspectives.</p></div></div>
                <div class="registration-event-location"><span class="registration-location-icon"><x-icon name="pin" /></span><div><strong>Gemini Heights Auditorium</strong><span>Sasthamcotta, Kerala</span></div></div>
                <div class="registration-timer-block">
                    <span id="countdown-heading">COUNTING DOWN TO A SHARED VISION</span>
                    <div class="registration-clock" role="timer" aria-labelledby="countdown-heading">
                        <div><strong id="days">--</strong><span>DAYS</span></div>
                        <span class="registration-clock-separator" aria-hidden="true">:</span>
                        <div><strong id="hours">--</strong><span>HOURS</span></div>
                        <span class="registration-clock-separator" aria-hidden="true">:</span>
                        <div><strong id="minutes">--</strong><span>MINUTES</span></div>
                    </div>
                    <noscript><p>Save the date: Sunday, 6 December 2026.</p></noscript>
                </div>
                <div class="registration-card-footnote"><x-icon name="eye" /><span>Better knowledge. Better eye care.</span></div>
            </div>
        </div>
    </div>
</section>
<section class="faq-section" id="faq" data-lazy-section>
    <div class="container faq-layout">
        <div class="faq-intro">
            <p class="eyebrow">A LITTLE MORE CLARITY</p>
            <h2>Good questions.<br><span>Clear answers.</span></h2>
            <p>Everything you need to plan your day with the eye care community.</p>
            <div class="faq-help-card">
                <span class="faq-help-icon"><x-icon name="chat" /></span>
                <h3>A day worth looking forward to.</h3>
                <p>Sunday, 6 December 2026<br>Sasthamcotta, Kerala</p>
                <a href="{{ $registrationIsOpen ? route('registrations.create') : route('registrations.recover') }}">{{ $registrationIsOpen ? 'Register for VISION X' : 'Recover registration ID' }} <x-icon name="arrow-right" /></a>
            </div>
        </div>
        <div class="faq-accordion">
            <details class="faq-item" name="visionx-faq" open>
                <summary><span class="faq-number">01</span><span class="faq-question">What is VISION X 2026?</span><span class="faq-toggle"><x-icon name="plus" /></span></summary>
                <div class="faq-panel"><span class="faq-category">ABOUT THE CME</span><p>VISION X 2026 is a continuing medical education (CME) programme organised by Devi Eye Hospital in association with the Indian Optometrists Association, Kerala. It brings the eye care community together to learn, exchange ideas and connect.</p></div>
            </details>
            <details class="faq-item" name="visionx-faq">
                <summary><span class="faq-number">02</span><span class="faq-question">Who is the programme for?</span><span class="faq-toggle"><x-icon name="plus" /></span></summary>
                <div class="faq-panel"><span class="faq-category">OUR COMMUNITY</span><p>Doctors, optometrists, opticians and eye care professionals interested in continuing education and professional exchange are invited to be part of the programme.</p></div>
            </details>
            <details class="faq-item" name="visionx-faq">
                <summary><span class="faq-number">03</span><span class="faq-question">When and where will we meet?</span><span class="faq-toggle"><x-icon name="plus" /></span></summary>
                <div class="faq-panel"><span class="faq-category">DATE &amp; LOCATION</span><p>Join us at Gemini Heights Auditorium, Sasthamcotta, Kerala, on Sunday, 6 December 2026 from 8:45 AM to 4:30 PM IST.</p></div>
            </details>
            <details class="faq-item" name="visionx-faq">
                <summary><span class="faq-number">04</span><span class="faq-question">How can I register?</span><span class="faq-toggle"><x-icon name="plus" /></span></summary>
                <div class="faq-panel">
                    <span class="faq-category">REGISTRATION</span>
                    @if ($registrationIsOpen)
                        <p>Registration is free. Complete the online form to receive your registration ID. The organising team will email your delegate pass separately.</p>
                        <a href="{{ route('registrations.create') }}">Open the registration form <x-icon name="arrow-right" /></a>
                    @else
                        <p>Online registration for VISION X 2026 is closed. If you already registered, you can retrieve your registration ID by email.</p>
                        <a href="{{ route('registrations.recover') }}">Recover registration ID <x-icon name="arrow-right" /></a>
                    @endif
                </div>
            </details>
            <details class="faq-item" name="visionx-faq">
                <summary><span class="faq-number">05</span><span class="faq-question">Where can I see the speakers and agenda?</span><span class="faq-toggle"><x-icon name="plus" /></span></summary>
                <div class="faq-panel"><span class="faq-category">SCIENTIFIC PROGRAMME</span><p>See session times, speakers and hands-on workshop topics on the program schedule page.</p><a href="{{ route('program-schedule') }}">View the program schedule <x-icon name="arrow-right" /></a></div>
            </details>
        </div>
    </div>
</section>
</main>
<x-site-footer />
<x-whatsapp-button />
@if ($registrationIsOpen)
    <x-registration-deadline-popup :deadline="\App\RegistrationDeadline::at()" />
@endif
<x-poster-popup />
</body>
</html>
