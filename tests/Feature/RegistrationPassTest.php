<?php

namespace Tests\Feature;

use App\Mail\DelegatePass;
use App\Models\Registration;
use App\Services\DelegatePassPdf;
use App\Services\PassQrCode;
use App\Services\RegistrationPassService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View as BladeView;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class RegistrationPassTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp']);
        Mail::fake();
        Storage::fake('passes');
    }

    #[TestWith(['POST', '/admin/registrations/1/pass'])]
    #[TestWith(['GET', '/admin/registrations/1/pass'])]
    #[TestWith(['GET', '/admin/registrations/1/pass/manage'])]
    #[TestWith(['GET', '/admin/registrations/1/pass/preview'])]
    #[TestWith(['POST', '/admin/registrations/1/pass/preview'])]
    #[TestWith(['POST', '/admin/registrations/passes/print'])]
    public function test_pass_endpoints_require_admin_authentication(string $method, string $path): void
    {
        $this->call($method, $path)->assertRedirectToRoute('admin.login');
        Mail::assertNothingSent();
    }

    public function test_public_registration_cannot_set_payment_or_pass_fields(): void
    {
        $this->travelTo('2026-11-27 12:00:00 UTC');
        $this->post(route('registrations.store'), array_merge(Registration::factory()->raw(['profession' => 'doctor', 'consented_at' => '2026-11-13 12:00:00']), [
            'consent' => '1', 'payment_status' => 'confirmed', 'payment_confirmed_at' => '2026-11-13 12:00:00', 'pass_id' => (string) Str::uuid(), 'checked_in_at' => '2026-11-13 12:00:00', 'pass_qr_version' => 1,
        ]))->assertRedirectToRoute('registrations.thanks');
        $registration = Registration::sole();
        $this->assertSame('pending', $registration->fresh()->payment_status);
        $this->assertNull($registration->payment_confirmed_at);
        $this->assertNull($registration->pass_id);
        $this->assertNull($registration->checked_in_at);
        $this->assertSame(0, $registration->pass_qr_version);
    }

    public function test_cancelled_registrations_cannot_generate_or_download_passes(): void
    {
        $registration = Registration::factory()->create(['status' => 'cancelled']);
        $this->signInAsAdmin();
        $this->post(route('admin.registrations.pass.send', $registration))->assertSessionHasErrors('registration');
        $this->get(route('admin.registrations.pass.download', $registration))->assertForbidden();
        $this->assertNull($registration->fresh()->pass_id);
        Storage::disk('passes')->assertDirectoryEmpty('/');
        Mail::assertNothingSent();
    }

    public function test_pass_service_rechecks_current_registration_status_instead_of_trusting_a_stale_model(): void
    {
        $registration = Registration::factory()->create();
        Registration::whereKey($registration->id)->update(['status' => 'cancelled']);
        $this->expectException(ValidationException::class);
        app(RegistrationPassService::class)->generateAndSend($registration);
    }

    public function test_admin_can_generate_a_private_pdf_and_email_only_the_registered_delegate(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();
        $this->mock(DelegatePassPdf::class)->shouldReceive('render')->times(3)->andReturn('%PDF-1.4 test document');
        $this->post(route('admin.registrations.pass.send', $registration), ['email' => 'attacker@example.test'])
            ->assertRedirectToRoute('admin.registrations.pass', $registration)->assertSessionHasNoErrors();
        $registration->refresh();
        Storage::disk('passes')->assertExists($registration->passPath());
        $this->assertNotNull($registration->pass_sent_at);
        $this->assertSame($registration->email, $registration->pass_sent_to);
        Mail::assertSent(DelegatePass::class, fn ($mail) => $mail->hasTo($registration->email) && ! $mail->hasTo('attacker@example.test')
            && $mail->hasAttachment(Attachment::fromStorageDisk('passes', $registration->passPath())->as('VISION-X-2026-pass-'.$registration->reference.'.pdf')->withMime('application/pdf')));
        Storage::disk('passes')->put($registration->passPath(), '%PDF-1.4 old copy');
        $this->get(route('admin.registrations.pass.download', $registration))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-1.4 test document');
        $passId = $registration->pass_id;
        $this->post(route('admin.registrations.pass.send', $registration))->assertRedirect();
        $this->assertSame($passId, $registration->fresh()->pass_id);
        $this->assertSame('%PDF-1.4 test document', Storage::disk('passes')->get($registration->passPath()));
        Mail::assertSentCount(2);
    }

    public function test_log_transport_retains_pdf_but_leaves_email_pending(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();
        config(['mail.default' => 'log']);
        $this->mock(DelegatePassPdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 test');
        $this->post(route('admin.registrations.pass.send', $registration))->assertSessionHas('warning');
        $registration->refresh();
        Storage::disk('passes')->assertExists($registration->passPath());
        $this->assertNull($registration->pass_sent_at);
        Mail::assertNothingSent();
    }

    #[TestWith(['email', 'new@example.test'])]
    #[TestWith(['full_name', 'Updated Delegate'])]
    #[TestWith(['participant_type', 'staff'])]
    #[TestWith(['status', 'cancelled'])]
    public function test_changes_to_pass_details_and_cancellation_revoke_an_existing_pass(string $field, string $value): void
    {
        $registration = $this->issued();
        $path = $registration->passPath();
        $this->signInAsAdmin();
        $data = array_merge($registration->only(['full_name', 'email', 'phone', 'organisation', 'city', 'state', 'message']), [
            'profession' => $registration->profession->value, 'status' => $registration->status->value, 'admin_notes' => null,
        ], [$field => $value]);
        $this->put(route('admin.registrations.update', $registration), $data)->assertSessionHasNoErrors();
        $this->assertNull($registration->fresh()->pass_id);
        Storage::disk('passes')->assertMissing($path);
        Mail::assertNothingSent();
    }

    public function test_deleting_registration_also_removes_the_private_pass(): void
    {
        $registration = $this->issued();
        $path = $registration->passPath();
        $this->signInAsAdmin();
        $this->delete(route('admin.registrations.destroy', $registration), ['confirm_delete' => '1'])->assertRedirectToRoute('admin.dashboard');
        Storage::disk('passes')->assertMissing($path);
        $this->assertModelMissing($registration);
    }

    public function test_admin_can_manage_passes_for_legacy_pending_and_refunded_registrations(): void
    {
        $this->signInAsAdmin();

        foreach (['pending', 'refunded'] as $status) {
            $registration = Registration::factory()->create(['payment_status' => $status]);
            $this->get(route('admin.registrations.pass', $registration))->assertOk()
                ->assertSeeText('Prepare Preview')->assertSeeText('Send Email')->assertDontSeeText('Payment');
        }
    }

    public function test_smtp_failure_keeps_pdf_private_and_allows_a_retry_with_the_same_pass_id(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();
        $this->mock(DelegatePassPdf::class)->shouldReceive('render')->twice()->andReturn('%PDF-1.4 test');
        Exceptions::fake();
        $mailFake = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->with($registration->email, $registration->full_name)->andThrow(new RuntimeException('SMTP unavailable'));
        $this->post(route('admin.registrations.pass.send', $registration))->assertSessionHas('warning');
        $registration->refresh();
        $passId = $registration->pass_id;
        Storage::disk('passes')->assertExists($registration->passPath());
        $this->assertNull($registration->pass_sent_at);
        Exceptions::assertReported(RuntimeException::class);
        Mail::swap($mailFake);
        $this->post(route('admin.registrations.pass.send', $registration))->assertSessionHas('status');
        $this->assertSame($passId, $registration->fresh()->pass_id);
        $this->assertNotNull($registration->fresh()->pass_sent_at);
        Mail::assertSent(DelegatePass::class);
    }

    public function test_registration_without_a_generated_pass_has_no_download(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();
        $this->get(route('admin.registrations.pass.download', $registration))->assertNotFound();
        $this->assertNull($registration->fresh()->pass_id);
    }

    #[TestWith(['doctor', 'delegate', null, 'visionx-2026-delegate-pass-template.png'])]
    #[TestWith(['staff', 'delegate', 'STAFF', 'visionx-2026-staff-speaker-pass-template.png'])]
    #[TestWith(['speaker', 'delegate', 'SPEAKER', 'visionx-2026-staff-speaker-pass-template.png'])]
    #[TestWith(['doctor', 'staff', 'STAFF', 'visionx-2026-staff-speaker-pass-template.png'])]
    #[TestWith(['speaker', 'staff', 'STAFF', 'visionx-2026-staff-speaker-pass-template.png'])]
    public function test_individual_pass_download_uses_the_title_and_artwork_for_its_role(string $profession, string $participantType, ?string $title, string $artwork): void
    {
        $registration = $this->issued();
        $registration->forceFill(['profession' => $profession, 'participant_type' => $participantType, 'pass_qr_version' => PassQrCode::VERSION])->save();
        $this->signInAsAdmin();
        $badge = null;
        View::composer('passes.delegate', function (BladeView $view) use (&$badge): void {
            $badge = $view->getData()['badges'][0];
        });

        $this->get(route('admin.registrations.pass.download', $registration))
            ->assertOk()->assertDownload('VISION-X-2026-pass-'.$registration->reference.'.pdf')->assertHeader('Content-Type', 'application/pdf');

        $this->assertIsArray($badge);
        $this->assertSame($title, $badge['role']);
        $this->assertSame(hash_file('sha256', public_path('images/'.$artwork)), hash_file('sha256', $badge['artwork']));
    }

    public function test_admin_can_prepare_a_pass_preview_before_emailing_the_same_credential(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();

        $this->post(route('admin.registrations.pass.prepare-preview', $registration))
            ->assertRedirectToRoute('admin.registrations.pass', $registration)->assertSessionHasNoErrors();
        $registration->refresh();
        $this->assertNotNull($registration->pass_id);
        Storage::disk('passes')->assertExists($registration->passPath());
        $this->assertNull($registration->pass_sent_at);
        Mail::assertNothingSent();

        $previewUrl = route('admin.registrations.pass.preview', $registration);
        $this->get(route('admin.registrations.pass', $registration))->assertOk()->assertSee($previewUrl.'#view=Fit')->assertSeeText('Send Email');
        $preview = $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="VISION-X-2026-pass-'.$registration->reference.'.pdf"')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $this->assertStringStartsWith('%PDF-', $preview->getContent());

        $this->post(route('admin.registrations.pass.send', $registration))->assertSessionHasNoErrors();
        $this->assertSame($registration->pass_id, $registration->fresh()->pass_id);
        Mail::assertSent(DelegatePass::class, fn ($mail) => $mail->hasTo($registration->email));
    }

    public function test_inline_preview_for_an_unprepared_registration_does_not_create_a_pass(): void
    {
        $registration = Registration::factory()->create();
        $this->signInAsAdmin();

        $this->get(route('admin.registrations.pass.preview', $registration))->assertNotFound();

        $this->assertNull($registration->fresh()->pass_id);
        Storage::disk('passes')->assertDirectoryEmpty('/');
        Mail::assertNothingSent();
    }

    #[TestWith([1, 1])]
    #[TestWith([2, 1])]
    #[TestWith([4, 2])]
    #[TestWith([5, 3])]
    public function test_print_download_issues_qr_passes_without_emailing_delegates(int $count, int $pages): void
    {
        $delegates = Registration::factory()->count($count)->create();
        $this->signInAsAdmin();

        $response = $this->post(route('admin.registrations.passes.print'), ['registration_ids' => json_encode($delegates->modelKeys(), JSON_THROW_ON_ERROR)]);

        $response->assertOk()->assertDownload('VISION-X-2026-print-passes.pdf')->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+595\.28(?:0+)?\s+841\.89(?:0+)?\s*\]/', $response->getContent());
        $this->assertMatchesRegularExpression('/\/Count\s+'.$pages.'\b/', $response->getContent());
        foreach ($delegates as $registration) {
            $registration->refresh();
            $this->assertSame(PassQrCode::VERSION, $registration->pass_qr_version);
            $this->assertNull($registration->pass_sent_at);
            Storage::disk('passes')->assertExists($registration->passPath());
        }
        Mail::assertNothingSent();
    }

    public function test_printing_an_already_prepared_pass_uses_the_existing_qr_credential(): void
    {
        $registration = $this->issued();
        $registration->pass_qr_version = PassQrCode::VERSION;
        $registration->forceFill(['pass_sent_at' => now(), 'pass_sent_to' => $registration->email])->save();
        $this->signInAsAdmin();

        $this->post(route('admin.registrations.passes.print'), ['registration_ids' => [$registration->id]])->assertOk();

        $current = $registration->fresh();
        $this->assertSame($registration->pass_id, $current->pass_id);
        $this->assertSame($registration->email, $current->pass_sent_to);
        Mail::assertNothingSent();
    }

    #[TestWith([[], 'registration_ids'])]
    #[TestWith([[0, 0], 'registration_ids.0'])]
    #[TestWith([[3], 'registration_ids.0'])]
    public function test_print_rejects_invalid_selections_without_creating_passes(array $indexes, string $field): void
    {
        $delegates = Registration::factory()->count(3)->create();
        $registrationIds = array_map(fn (int $index) => $delegates->get($index)?->id ?? 999999, $indexes);
        $this->signInAsAdmin();

        $this->from(route('admin.dashboard'))->post(route('admin.registrations.passes.print'), ['registration_ids' => $registrationIds])
            ->assertRedirectToRoute('admin.dashboard')->assertSessionHasErrors($field);

        $this->assertSame(0, Registration::whereNotNull('pass_id')->count());
        Storage::disk('passes')->assertDirectoryEmpty('/');
        Mail::assertNothingSent();
    }

    public function test_a_print_selection_with_a_cancelled_delegate_issues_neither_pass(): void
    {
        $active = Registration::factory()->create();
        $cancelled = Registration::factory()->create(['status' => 'cancelled']);
        $this->signInAsAdmin();

        $this->from(route('admin.dashboard'))->post(route('admin.registrations.passes.print'), ['registration_ids' => [$active->id, $cancelled->id]])
            ->assertRedirectToRoute('admin.dashboard')->assertSessionHasErrors('registration');

        $this->assertSame(0, Registration::whereNotNull('pass_id')->count());
        Storage::disk('passes')->assertDirectoryEmpty('/');
        Mail::assertNothingSent();
    }

    private function issued(): Registration
    {
        $registration = Registration::factory()->create(['status' => 'new']);
        $registration->pass_id = (string) Str::uuid();
        $registration->pass_issued_at = now();
        $registration->save();
        Storage::disk('passes')->put($registration->passPath(), '%PDF-1.4 test');

        return $registration;
    }
}
