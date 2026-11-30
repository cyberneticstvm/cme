<?php

namespace Tests\Feature;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    #[TestWith(['home'])]
    #[TestWith(['registrations.create'])]
    #[TestWith(['program-schedule'])]
    public function test_public_pages_offer_free_registration(string $routeName): void
    {
        $this->travelTo('2026-11-27 12:00:00 UTC');

        $this->get(route($routeName))->assertOk()
            ->assertSeeText('Registration is free.')
            ->assertDontSee(['registration-payment', 'visionx-payment-qr.png', 'Rs.500/-']);
    }

    public function test_new_poster_appears_in_the_popup_and_announcement_links(): void
    {
        $posterUrl = asset('images/visionx-2026-event-poster.jpeg');

        $this->get(route('home'))->assertOk()
            ->assertSee('data-popup-poster data-src="'.$posterUrl.'"', false)
            ->assertSee('property="og:image" content="'.$posterUrl.'"', false)
            ->assertSee('href="'.$posterUrl.'"', false)
            ->assertSee('width="1254" height="1254"', false);
        $this->get(route('program-schedule'))->assertOk()
            ->assertSee('property="og:image" content="'.$posterUrl.'"', false);
    }

    public function test_homepage_shows_the_registration_notice_before_the_deadline(): void
    {
        $this->travelTo('2026-11-30 18:29:59 UTC');

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSeeText('Registration ending soon')
            ->assertSeeTextInOrder(['Monday, 30 November 2026', '11:59:59 PM Indian Standard Time (IST)'])
            ->assertSee('datetime="2026-11-30T23:59:59+05:30"', false);
    }

    #[TestWith(['home'])]
    #[TestWith(['program-schedule'])]
    public function test_public_pages_show_registration_closed_after_the_deadline(string $routeName): void
    {
        $this->travelTo('2026-11-30 18:30:00 UTC');

        $response = $this->get(route($routeName));

        $response->assertOk()
            ->assertSeeText('Registration closed')
            ->assertSee('href="'.route('registrations.create').'"', false)
            ->assertSeeText('Recover registration ID')
            ->assertDontSee('id="registration-deadline"', false)
            ->assertDontSeeText('Registration is free.');
    }

    public function test_program_schedule_is_linked_and_publishes_sessions_and_workshops(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('program-schedule').'"', false);

        $this->get(route('program-schedule'))->assertOk()
            ->assertSeeText('Gemini Heights Auditorium')
            ->assertSeeTextInOrder(['Inauguration', 'Kishor Kumar K R', 'Dr Anju Mery Thomas', 'Dr Roshni R S', 'Abdul Majeed P', 'Refreshment Break', 'Sreelatha O K', 'Manjulata Devi Sharma', 'Lunch'])
            ->assertSeeTextInOrder(['Hands-on workshops', 'Low Vision Aid', 'OCT', 'Prism', 'A-Scan', 'B-Scan'])
            ->assertSee('href="'.route('registrations.create').'"', false);
    }

    public function test_footer_uses_the_current_year_while_event_date_remains_in_2026(): void
    {
        $this->travelTo(new DateTimeImmutable('2028-02-01 12:00:00'));

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeText('2028 VISION X. All rights reserved.')
            ->assertSeeText('06 December 2026');
    }

    public function test_homepage_punctuation_and_icons_do_not_contain_encoding_corruption(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertDontSee([
            "\u{00C2}",
            "\u{00E2}\u{20AC}",
            "\u{00E2}\u{2020}",
            "\u{FFFD}",
        ], false);
    }
}
