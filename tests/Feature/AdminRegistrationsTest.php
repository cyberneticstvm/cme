<?php

namespace Tests\Feature;

use App\Mail\RegistrationAcknowledgement;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminRegistrationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['GET', '/admin'])]
    #[TestWith(['GET', '/admin/registrations/export'])]
    #[TestWith(['GET', '/admin/registrations/create'])]
    #[TestWith(['POST', '/admin/registrations'])]
    #[TestWith(['GET', '/admin/registrations/1'])]
    #[TestWith(['PUT', '/admin/registrations/1'])]
    #[TestWith(['DELETE', '/admin/registrations/1'])]
    #[TestWith(['POST', '/admin/registrations/1/emails'])]
    public function test_every_registration_action_requires_admin_authentication(string $method, string $path): void
    {
        Mail::fake();

        $this->call($method, $path)->assertRedirectToRoute('admin.login');

        $this->assertDatabaseEmpty('registrations');
        Mail::assertNothingSent();
    }

    public function test_dashboard_totals_are_global_while_results_follow_profession_and_search(): void
    {
        $doctor = Registration::factory()->create(['full_name' => 'Dr Arun Nair', 'profession' => 'doctor']);
        $optometrist = Registration::factory()->create(['full_name' => 'Meera Menon', 'profession' => 'optometrist']);
        Registration::factory()->create(['full_name' => 'Biju Thomas', 'profession' => 'optician']);
        $this->signInAsAdmin();

        $response = $this->get(route('admin.dashboard', ['q' => 'MEERA', 'profession' => 'optometrist']));

        $response->assertOk()->assertSeeText('Meera Menon')->assertDontSeeText('Dr Arun Nair')->assertDontSeeText('Biju Thomas')
            ->assertViewHas('total', 3)->assertViewHas('registrations', fn ($rows) => $rows->total() === 1 && $rows->first()->is($optometrist));
    }

    public function test_admin_can_open_the_registration_form_after_the_public_deadline(): void
    {
        $this->travelTo('2026-12-01 09:00:00 Asia/Kolkata');
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('href="'.route('admin.registrations.create').'"', false)
            ->assertSeeText('Add registration');

        $this->get(route('admin.registrations.create'))->assertOk()
            ->assertSee('action="'.route('admin.registrations.store').'"', false)
            ->assertSeeText(['Doctor', 'Optometrist', 'Optician', 'Speaker', 'Staff', 'Participant type', 'Save registration'])
            ->assertSee('type="radio" name="participant_type" value="delegate" checked', false)
            ->assertSee('type="radio" name="participant_type" value="staff"', false);
    }

    #[TestWith(['speaker', 'Speaker', 'delegate'])]
    #[TestWith(['staff', 'Staff', 'staff'])]
    #[TestWith(['optometrist', 'Optometrist', 'staff'])]
    public function test_admin_can_register_and_find_attendees_by_designation_after_closure(string $designation, string $label, string $participantType): void
    {
        $this->travelTo('2026-12-01 09:00:00 Asia/Kolkata');
        $this->signInAsAdmin();
        Mail::fake();
        $payload = Registration::factory()->raw([
            'profession' => $designation, 'participant_type' => $participantType, 'email' => ' AFTER-CLOSURE@EXAMPLE.TEST ', 'phone' => '+91 (98765) 43210',
            'consent' => '1', 'reference' => 'client-provided', 'status' => 'confirmed',
        ]);

        $response = $this->post(route('admin.registrations.store'), $payload);

        $response->assertSessionHasNoErrors();
        $registration = Registration::sole();
        $response->assertRedirectToRoute('admin.registrations.show', $registration);
        $this->assertDatabaseHas('registrations', [
            'email' => 'after-closure@example.test', 'phone' => '+919876543210',
            'profession' => $designation, 'participant_type' => $participantType, 'reference' => '10000', 'status' => 'new',
        ]);
        $this->assertTrue($registration->consented_at->equalTo(now()));
        Mail::assertNothingSent();
        $this->get(route('admin.dashboard', ['profession' => $designation]))->assertOk()
            ->assertSeeText([$registration->full_name, $label])
            ->assertViewHas('registrations', fn ($rows) => $rows->total() === 1 && $rows->first()->is($registration));
    }

    public function test_admin_registration_validates_unique_email_participant_type_and_attendee_consent(): void
    {
        Registration::factory()->create(['email' => 'existing@example.test']);
        $this->signInAsAdmin();
        Mail::fake();

        $response = $this->post(route('admin.registrations.store'), Registration::factory()->raw([
            'email' => ' EXISTING@EXAMPLE.TEST ', 'profession' => 'staff', 'participant_type' => 'speaker',
        ]));

        $response->assertRedirectToRoute('admin.registrations.create')->assertSessionHasErrors(['email', 'participant_type', 'consent']);
        $this->assertDatabaseCount('registrations', 1);
        Mail::assertNothingSent();
    }

    public function test_status_and_inclusive_date_filters_work_together(): void
    {
        Registration::factory()->create(['full_name' => 'Included Delegate', 'status' => 'reviewed', 'created_at' => '2026-11-13 18:29:59']);
        Registration::factory()->create(['full_name' => 'Earlier Delegate', 'status' => 'reviewed', 'created_at' => '2026-11-12 18:29:59']);
        Registration::factory()->create(['full_name' => 'Other Status', 'status' => 'confirmed', 'created_at' => '2026-11-13 15:00:00']);
        Registration::factory()->create(['full_name' => 'Following Day IST', 'status' => 'reviewed', 'created_at' => '2026-11-13 18:30:00']);
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard', ['status' => 'reviewed', 'from' => '2026-11-13', 'to' => '2026-11-13']))
            ->assertOk()->assertSeeText('Included Delegate')->assertDontSeeText('Earlier Delegate')->assertDontSeeText('Other Status')->assertDontSeeText('Following Day IST');
        $this->get(route('admin.dashboard', ['to' => '2026-11-13']))->assertOk()
            ->assertSeeText(['First date to include', 'Last date to include'])
            ->assertViewHas('registrations', fn ($rows) => $rows->total() === 3);
    }

    public function test_search_treats_wildcards_as_literal_text(): void
    {
        Registration::factory()->create(['full_name' => '100% Vision']);
        Registration::factory()->create(['full_name' => 'Other Delegate']);
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard', ['q' => '%']))->assertOk()->assertSeeText('100% Vision')->assertDontSeeText('Other Delegate');
    }

    public function test_attendance_planning_totals_exclude_cancellations_and_filters_keep_check_in_independent(): void
    {
        $planned = Registration::factory()->create(['attendance_intention' => 'attending']);
        Registration::factory()->create(['attendance_intention' => 'attending', 'checked_in_at' => now()]);
        Registration::factory()->create(['attendance_intention' => 'attending', 'status' => 'cancelled']);
        Registration::factory()->create(['attendance_intention' => 'not_attending']);
        Registration::factory()->create(['attendance_intention' => 'undecided']);
        Registration::factory()->create();
        $this->signInAsAdmin();

        $response = $this->get(route('admin.dashboard', [
            'attendance_intention' => 'attending', 'attendance' => 'not_checked_in', 'status' => 'new',
        ]));

        $response->assertOk()->assertSeeText('Attendance planning')->assertSeeText('Plans to attend')
            ->assertViewHas('attendanceTotals', fn ($totals) => $totals->sortKeys()->all() === [
                'attending' => 2, 'awaiting_response' => 1, 'not_attending' => 1, 'undecided' => 1,
            ])->assertViewHas('registrations', fn ($rows) => $rows->total() === 1 && $rows->first()->is($planned));
    }

    #[TestWith(['profession', 'nurse'])]
    #[TestWith(['status', 'unknown'])]
    #[TestWith(['attendance_intention', 'unknown'])]
    #[TestWith(['from', 'not-a-date'])]
    public function test_invalid_filters_redirect_to_the_dashboard_with_errors(string $field, string $value): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard', [$field => $value]))->assertRedirectToRoute('admin.dashboard')->assertSessionHasErrors($field);
    }

    public function test_admin_can_update_details_participant_type_status_and_notes_without_sending_emails(): void
    {
        $registration = Registration::factory()->create(['email' => 'existing@example.test', 'attendance_intention' => 'undecided']);
        $this->signInAsAdmin();
        Mail::fake();
        $payload = $this->payload($registration, ['email' => ' UPDATED@EXAMPLE.TEST ', 'phone' => '+91 (98765) 43210', 'participant_type' => 'staff', 'status' => 'confirmed', 'admin_notes' => 'Confirmed by organising team.', 'reference' => 'visitor-controlled']);

        $this->put(route('admin.registrations.update', $registration), $payload)->assertRedirectToRoute('admin.registrations.show', $registration)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'email' => 'updated@example.test', 'phone' => '+919876543210', 'participant_type' => 'staff', 'status' => 'confirmed', 'admin_notes' => 'Confirmed by organising team.', 'reference' => $registration->reference, 'attendance_intention' => 'undecided']);
        $this->assertNull($registration->fresh()->acknowledgement_sent_at);
        Mail::assertNothingSent();
        $this->get(route('admin.registrations.show', $registration))->assertOk()
            ->assertSee('type="radio" name="participant_type" value="staff" checked', false);
    }

    public function test_registration_edit_fields_have_placeholders_and_select_prompts(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();

        $this->get(route('admin.registrations.show', $registration))->assertOk()
            ->assertSee([
                'placeholder="Enter the delegate’s full name"',
                'placeholder="name@example.com"',
                'placeholder="+91 98765 43210"',
                'placeholder="Enter a hospital, practice or organisation"',
                'placeholder="Enter a city or town"',
                'placeholder="Enter a state or region"',
                'placeholder="Questions, accessibility needs or a note from the delegate"',
            ], false)
            ->assertSeeText(['Select a profession', 'Select a registration status', 'Select an attendance intention']);
    }

    #[TestWith(['attending'])]
    #[TestWith(['not_attending'])]
    #[TestWith(['undecided'])]
    #[TestWith(['awaiting_response'])]
    public function test_admin_can_update_attendance_intention_without_changing_check_in_or_credentials(string $intention): void
    {
        $registration = Registration::factory()->create([
            'status' => 'confirmed',
            'attendance_intention' => $intention === 'undecided' ? 'attending' : 'undecided',
            'checked_in_at' => '2026-12-06 03:30:00',
            'pass_id' => '11398496-bf8e-4874-baf6-86d0c94fe3ba',
            'certificate_id' => '21f19b50-1dd4-472f-86f8-9970f0740bdc',
        ]);
        $this->signInAsAdmin();
        Mail::fake();

        $response = $this->put(route('admin.registrations.update', $registration), $this->payload($registration, [
            'status' => 'confirmed', 'attendance_intention' => $intention,
        ]));

        $response->assertRedirectToRoute('admin.registrations.show', $registration)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id, 'status' => 'confirmed', 'attendance_intention' => $intention,
            'checked_in_at' => '2026-12-06 03:30:00', 'pass_id' => $registration->pass_id,
            'certificate_id' => $registration->certificate_id,
        ]);
        Mail::assertNothingSent();
    }

    public function test_admin_cannot_save_an_unrecognised_attendance_intention(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();
        Mail::fake();

        $response = $this->put(route('admin.registrations.update', $registration), $this->payload($registration, [
            'attendance_intention' => 'checked_in',
        ]));

        $response->assertSessionHasErrors('attendance_intention');
        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'attendance_intention' => 'awaiting_response', 'checked_in_at' => null]);
        Mail::assertNothingSent();
    }

    public function test_editing_rejects_duplicate_email_invalid_participant_type_and_invalid_status_without_changes(): void
    {
        $registration = Registration::factory()->create(['email' => 'existing@example.test']);
        Registration::factory()->create(['email' => 'duplicate@example.test']);
        $this->signInAsAdmin();
        Mail::fake();

        $this->put(route('admin.registrations.update', $registration), $this->payload($registration, ['email' => 'DUPLICATE@EXAMPLE.TEST', 'participant_type' => 'speaker', 'status' => 'invalid']))->assertSessionHasErrors(['email', 'participant_type', 'status']);

        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'email' => 'existing@example.test', 'status' => 'new']);
        Mail::assertNothingSent();
    }

    public function test_internal_notes_and_delegate_fields_are_escaped_in_admin_views(): void
    {
        $registration = Registration::factory()->create(['full_name' => '<script>delegate</script>', 'organisation' => '<svg onload=alert(1)>', 'message' => '</textarea><script>message</script>', 'admin_notes' => '</textarea><script>notes</script>']);
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard'))->assertOk()->assertSee($registration->full_name)->assertDontSee($registration->full_name, false);
        $this->get(route('admin.registrations.show', $registration))->assertOk()->assertSee($registration->message)->assertSee($registration->admin_notes)
            ->assertDontSee($registration->admin_notes, false)->assertDontSee($registration->organisation, false);
    }

    public function test_admin_can_send_only_pending_registration_emails(): void
    {
        $registration = Registration::factory()->create(['notification_sent_at' => now()]);
        $this->signInAsAdmin();
        config(['mail.default' => 'smtp']);
        Mail::fake();

        $this->post(route('admin.registrations.emails', $registration))->assertRedirectToRoute('admin.registrations.show', $registration);
        $this->post(route('admin.registrations.emails', $registration))->assertRedirectToRoute('admin.registrations.show', $registration);

        $this->assertNotNull($registration->fresh()->acknowledgement_sent_at);
        Mail::assertSent(RegistrationAcknowledgement::class, 1);
        Mail::assertSentCount(1);
    }

    public function test_dashboard_paginates_without_loading_all_records(): void
    {
        Registration::factory()->count(51)->create();
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('registrations', fn ($rows) => $rows->total() === 51 && $rows->count() === 50 && $rows->hasMorePages());
        $this->get(route('admin.dashboard', ['page' => 2]))->assertOk()
            ->assertViewHas('registrations', fn ($rows) => $rows->count() === 1 && $rows->currentPage() === 2);
    }

    public function test_admin_can_delete_only_the_confirmed_record_and_keep_active_filters(): void
    {
        $registration = Registration::factory()->create(['full_name' => 'Arun Menon', 'profession' => 'optometrist']);
        $other = Registration::factory()->create();
        $this->signInAsAdmin();
        Mail::fake();

        $this->delete(route('admin.registrations.destroy', ['registration' => $registration, 'profession' => 'optometrist', 'q' => 'Arun']), ['confirm_delete' => '1'])
            ->assertRedirectToRoute('admin.dashboard', ['q' => 'Arun', 'profession' => 'optometrist'])
            ->assertSessionHas('status', 'Registration for Arun Menon was deleted.');

        $this->assertModelMissing($registration);
        $this->assertModelExists($other);
        $this->assertDatabaseCount('registrations', 1);
        Mail::assertNothingSent();
    }

    #[TestWith([[]])]
    #[TestWith([['confirm_delete' => '0']])]
    public function test_deletion_requires_explicit_confirmation(array $payload): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();
        Mail::fake();

        $this->delete(route('admin.registrations.destroy', $registration), $payload)
            ->assertRedirectToRoute('admin.dashboard')->assertSessionHasErrors(['confirm_delete' => 'Please confirm the registration deletion.']);

        $this->assertModelExists($registration);
        Mail::assertNothingSent();
    }

    public function test_public_site_user_cannot_delete_a_registration(): void
    {
        $registration = Registration::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->delete(route('admin.registrations.destroy', $registration), ['confirm_delete' => '1'])->assertRedirectToRoute('admin.login');

        $this->assertModelExists($registration);
    }

    public function test_deleting_an_already_missing_registration_returns_not_found(): void
    {
        $this->signInAsAdmin();

        $this->delete(route('admin.registrations.destroy', 999999), ['confirm_delete' => '1'])->assertNotFound();
    }

    public function test_delete_buttons_identify_the_delegate_and_render_a_shared_confirmation_dialog(): void
    {
        $registration = Registration::factory()->create(['full_name' => '<script>delegate</script>']);
        $this->signInAsAdmin();

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('data-delete-registration', false)
            ->assertSee('data-delegate-name="&lt;script&gt;delegate&lt;/script&gt;"', false)
            ->assertSee('Delete this registration?')->assertSee('Keep registration')
            ->assertSee('name="confirm_delete" value="1"', false)->assertSee('This action cannot be undone.');
        $this->get(route('admin.registrations.show', $registration))->assertOk()->assertSee('Remove registration')->assertSee('Delete this registration?');
    }

    public function test_public_registration_cannot_set_admin_fields(): void
    {
        $this->travelTo('2026-11-27 12:00:00 UTC');
        Mail::fake();
        $payload = Registration::factory()->raw(['profession' => 'doctor', 'email' => 'newdelegate@example.test']);

        $this->post(route('registrations.store'), array_merge($payload, ['consent' => '1', 'participant_type' => 'staff', 'status' => 'confirmed', 'admin_notes' => 'Untrusted notes', 'attendance_intention' => 'attending']))
            ->assertRedirectToRoute('registrations.thanks');

        $this->assertDatabaseHas('registrations', ['email' => 'newdelegate@example.test', 'participant_type' => 'delegate', 'status' => 'new', 'admin_notes' => null, 'attendance_intention' => 'awaiting_response']);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(Registration $registration, array $overrides = []): array
    {
        return array_replace($registration->only(['full_name', 'email', 'phone', 'organisation', 'city', 'state', 'message']), ['profession' => $registration->profession->value, 'status' => 'reviewed', 'admin_notes' => null], $overrides);
    }
}
