<?php

namespace Tests\Feature;

use App\Mail\ParticipationCertificate;
use App\Models\Registration;
use App\Services\ParticipationCertificatePdf;
use App\Services\RegistrationCertificateService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class RegistrationCertificateTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp']);
        Mail::fake();
        Storage::fake('certificates');
    }

    #[TestWith(['GET', '/admin/registrations/1/certificate'])]
    #[TestWith(['POST', '/admin/registrations/1/certificate'])]
    #[TestWith(['POST', '/admin/registrations/1/certificate/generate'])]
    #[TestWith(['POST', '/admin/registrations/certificates/print'])]
    #[TestWith(['GET', '/admin/registrations/1/certificate/download'])]
    #[TestWith(['GET', '/admin/registrations/1/certificate/preview'])]
    public function test_certificate_endpoints_require_admin_authentication(string $method, string $path): void
    {
        $this->call($method, $path)->assertRedirectToRoute('admin.login');

        Mail::assertNothingSent();
        $this->assertSame([], Storage::disk('certificates')->allFiles('/'));
    }

    public function test_admin_cannot_generate_or_email_certificates_for_cancelled_delegates(): void
    {
        $registration = $this->attended(['status' => 'cancelled']);
        $this->signInAsAdmin();

        $this->get(route('admin.registrations.certificate', $registration))->assertOk()
            ->assertDontSeeText(['Generate certificate', 'Generate & email certificate']);
        $this->post(route('admin.registrations.certificate.generate', $registration))
            ->assertSessionHasErrors(['certificate' => 'Certificates can be issued only to delegates with an active registration.']);
        $this->post(route('admin.registrations.certificate.send', $registration), ['checked_in_at' => now()->toDateTimeString()])
            ->assertSessionHasErrors(['certificate' => 'Certificates can be issued only to delegates with an active registration.']);
        $this->assertNull($registration->fresh()->certificate_id);
        Mail::assertNothingSent();
        $this->assertSame([], Storage::disk('certificates')->allFiles('/'));
    }

    public function test_a_cancelled_registration_cannot_view_or_download_a_previously_issued_certificate(): void
    {
        $registration = $this->issued();
        Registration::whereKey($registration->id)->update(['status' => 'cancelled']);
        $this->signInAsAdmin();

        $this->get(route('admin.registrations.certificate', $registration))->assertOk()->assertSeeText('Certificate unavailable')
            ->assertDontSeeText('Download certificate PDF');
        $this->get(route('admin.registrations.certificate.preview', $registration))->assertForbidden();
        $this->get(route('admin.registrations.certificate.download', $registration))->assertForbidden();
    }

    public function test_public_verification_displays_issued_certificate_and_event_details(): void
    {
        $registration = $this->issued();
        $registration->forceFill([
            'full_name' => 'Dr Meera Nair <script>demo</script>',
            'organisation' => 'Meera Eye Clinic',
            'admin_notes' => 'Private certificate note',
        ])->save();

        $this->get(route('certificates.verify', $registration->certificate_id))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeText([
                'Certificate verified',
                'Dr Meera Nair <script>demo</script>',
                'Meera Eye Clinic',
                'Doctor',
                $registration->certificate_number,
                'VISION X 2026 Optometry CME Programme',
                'Gemini Heights Auditorium',
            ])
            ->assertDontSee(['<script>demo</script>', $registration->email, $registration->phone, $registration->admin_notes], false);
    }

    public function test_preview_qr_opens_an_explanation_without_disclosing_delegate_details(): void
    {
        $registration = $this->issued();

        $this->get(route('certificates.verify', ['reference' => $registration->reference]))->assertOk()
            ->assertSeeText(['Certificate preview', 'Scan the QR code on an issued certificate'])
            ->assertDontSeeText(['Certificate verified', $registration->full_name, $registration->certificate_number]);
    }

    #[TestWith(['status', 'cancelled'])]
    #[TestWith(['certificate_issued_at', null])]
    public function test_unverifiable_certificates_are_hidden_from_the_public(string $field, ?string $value): void
    {
        $registration = $this->issued();
        $registration->forceFill([$field => $value])->save();

        $this->get(route('certificates.verify', $registration->certificate_id))->assertNotFound();
    }

    #[TestWith(['doctor'])]
    #[TestWith(['optometrist'])]
    #[TestWith(['optician'])]
    public function test_checked_in_delegates_receive_a_private_certificate_only_at_the_registered_email(string $profession): void
    {
        $this->freezeTime();
        $registration = $this->attended(['profession' => $profession]);
        $this->signInAsAdmin();
        $this->mock(ParticipationCertificatePdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 certificate');

        $this->post(route('admin.registrations.certificate.send', $registration), ['email' => 'other@example.test', 'certificate_number' => 'FORGED'])
            ->assertRedirectToRoute('admin.registrations.certificate', $registration)->assertSessionHas('status')->assertSessionHasNoErrors();

        $registration->refresh();
        $this->assertTrue(Str::isUuid($registration->certificate_id));
        $this->assertSame('VX26-PC-'.$registration->reference, $registration->certificate_number);
        $this->assertSame('event-admin', $registration->certificate_issued_by);
        $this->assertSame(now()->toDateTimeString(), $registration->certificate_issued_at->toDateTimeString());
        $this->assertNotNull($registration->certificate_sent_at);
        $this->assertSame($registration->email, $registration->certificate_sent_to);
        $this->assertTrue(Storage::disk('certificates')->exists($registration->certificatePath()));
        Mail::assertSent(ParticipationCertificate::class, fn (ParticipationCertificate $mail): bool => $mail->hasTo($registration->email)
            && ! $mail->hasTo('other@example.test')
            && $mail->hasAttachment(Attachment::fromStorageDisk('certificates', $registration->certificatePath())
                ->as('VISION-X-2026-certificate-'.$registration->reference.'.pdf')->withMime('application/pdf')));
        Mail::assertSentCount(1);
        $this->get(route('admin.registrations.certificate.download', $registration))->assertOk()->assertDownload()
            ->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'max-age=0, no-store, private')->assertSee('%PDF-1.4 certificate');
        $this->get(route('admin.registrations.certificate.preview', $registration))->assertOk()->assertSee('%PDF-1.4 certificate');
    }

    public function test_admin_can_generate_a_printable_certificate_without_check_in_or_email(): void
    {
        $registration = Registration::factory()->create(['full_name' => 'Dr Meera Nair']);
        $this->signInAsAdmin();

        $generateUrl = route('admin.registrations.certificate.generate', $registration);
        $this->get(route('admin.registrations.certificate', $registration))->assertOk()
            ->assertSee($generateUrl)->assertSeeText('Generate certificate');
        $this->post($generateUrl)->assertRedirectToRoute('admin.registrations.certificate', $registration)
            ->assertSessionHas('status', 'The certificate is ready to download or print.');

        $registration->refresh();
        $this->assertNull($registration->checked_in_at);
        $this->assertTrue(Str::isUuid($registration->certificate_id));
        $this->assertNull($registration->certificate_sent_at);
        Storage::disk('certificates')->assertExists($registration->certificatePath());
        $verificationUrl = route('certificates.verify', $registration->certificate_id);
        $download = $this->get(route('admin.registrations.certificate.download', $registration))->assertOk()
            ->assertDownload('VISION-X-2026-certificate-'.$registration->reference.'.pdf')->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('/URI ('.$verificationUrl.')', $download->getContent());
        $this->get($verificationUrl)->assertOk()->assertSeeText(['Certificate verified', 'Dr Meera Nair']);

        Mail::assertNothingSent();
    }

    public function test_admin_can_preview_and_download_a_draft_without_check_in_or_issuance(): void
    {
        $registration = Registration::factory()->create(['full_name' => 'Dr Meera Nair']);
        $this->signInAsAdmin();

        $previewUrl = route('admin.registrations.certificate.preview', $registration);
        $previewVerificationUrl = rtrim((string) config('app.url'), '/').route('certificates.verify', absolute: false);
        $this->get(route('admin.registrations.certificate', $registration))->assertOk()
            ->assertSeeText('Download preview PDF')->assertSee($previewUrl.'#view=Fit')
            ->assertSeeText('Registered delegate');
        $preview = $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="VISION-X-2026-certificate-'.$registration->reference.'.pdf"')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Cache-Control', 'max-age=0, no-store, private');
        $this->assertStringStartsWith('%PDF-', $preview->getContent());
        $this->assertStringContainsString('/URI ('.$previewVerificationUrl.')', $preview->getContent());
        $download = $this->get(route('admin.registrations.certificate.download', $registration))->assertOk()
            ->assertDownload('VISION-X-2026-certificate-'.$registration->reference.'.pdf')->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $download->getContent());
        $this->assertStringContainsString('/URI ('.$previewVerificationUrl.')', $download->getContent());

        $registration->refresh();
        $this->assertNull($registration->checked_in_at);
        $this->assertNull($registration->certificate_id);
        Mail::assertNothingSent();
        $this->assertSame([], Storage::disk('certificates')->allFiles('/'));
    }

    public function test_service_rechecks_cancellation_on_the_current_record(): void
    {
        $registration = $this->attended();
        Registration::whereKey($registration->id)->update(['status' => 'cancelled']);

        $this->expectException(ValidationException::class);
        app(RegistrationCertificateService::class)->generateAndSend($registration, 'event-admin');
    }

    public function test_admin_can_print_selected_certificates_in_one_pdf_without_check_in_or_email(): void
    {
        $existing = $this->issued();
        $originalId = $existing->certificate_id;
        $delegate = Registration::factory()->create(['full_name' => 'Dr Meera Nair']);
        $unselected = Registration::factory()->create();
        $this->signInAsAdmin();
        $printUrl = route('admin.registrations.certificates.print');

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('formaction="'.$printUrl.'"', false)->assertSeeText('Print certificates');
        $response = $this->post($printUrl, ['registration_ids' => json_encode([$delegate->id, $existing->id], JSON_THROW_ON_ERROR)]);

        $response->assertOk()->assertDownload('VISION-X-2026-print-certificates.pdf')->assertHeader('Content-Type', 'application/pdf');
        $bytes = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertMatchesRegularExpression('/\/Count\s+2\b/', $bytes);
        $delegate->refresh();
        $this->assertTrue(Str::isUuid($delegate->certificate_id));
        $this->assertSame('event-admin', $delegate->certificate_issued_by);
        $this->assertNull($delegate->checked_in_at);
        $this->assertNull($delegate->certificate_sent_at);
        $this->assertSame($originalId, $existing->fresh()->certificate_id);
        $this->assertNull($unselected->fresh()->certificate_id);
        $this->assertStringContainsString('/URI ('.route('certificates.verify', $delegate->certificate_id).')', $bytes);
        $this->assertStringContainsString('/URI ('.route('certificates.verify', $originalId).')', $bytes);
        $download = $this->get(route('admin.registrations.certificate.download', $delegate))->assertOk()->assertDownload();
        $this->assertStringContainsString('/URI ('.route('certificates.verify', $delegate->certificate_id).')', $download->getContent());
        Mail::assertNothingSent();
    }

    public function test_bulk_print_rejects_a_cancelled_delegate_without_issuing_other_certificates(): void
    {
        $active = Registration::factory()->create();
        $cancelled = Registration::factory()->create(['status' => 'cancelled']);
        $this->signInAsAdmin();

        $this->from(route('admin.dashboard'))->post(route('admin.registrations.certificates.print'), ['registration_ids' => [$active->id, $cancelled->id]])
            ->assertRedirectToRoute('admin.dashboard')->assertSessionHasErrors('certificate');

        $this->assertNull($active->fresh()->certificate_id);
        $this->assertNull($cancelled->fresh()->certificate_id);
        Mail::assertNothingSent();
    }

    #[TestWith(['log'])]
    #[TestWith(['array'])]
    public function test_local_mail_transports_keep_the_certificate_pending(string $transport): void
    {
        $registration = $this->attended();
        $this->signInAsAdmin();
        config(['mail.default' => $transport]);
        $this->mock(ParticipationCertificatePdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 certificate');

        $this->post(route('admin.registrations.certificate.send', $registration))->assertSessionHas('warning');

        $registration->refresh();
        $this->assertTrue(Storage::disk('certificates')->exists($registration->certificatePath()));
        $this->assertNull($registration->certificate_sent_at);
        $this->assertNull($registration->certificate_sent_to);
        Mail::assertNothingSent();
    }

    public function test_smtp_failure_can_be_retried_without_regenerating_the_certificate(): void
    {
        $this->freezeTime();
        $registration = $this->attended();
        $this->signInAsAdmin();
        $this->mock(ParticipationCertificatePdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 certificate');
        Exceptions::fake();
        $mailFake = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->with($registration->email, $registration->full_name)->andThrow(new RuntimeException('SMTP unavailable'));

        $this->post(route('admin.registrations.certificate.send', $registration))->assertSessionHas('warning');

        $registration->refresh();
        $id = $registration->certificate_id;
        $number = $registration->certificate_number;
        $issuedAt = $registration->certificate_issued_at->toDateTimeString();
        $this->assertTrue(Storage::disk('certificates')->exists($registration->certificatePath()));
        $this->assertNull($registration->certificate_sent_at);
        Exceptions::assertReported(RuntimeException::class);

        Mail::swap($mailFake);
        $this->travel(1)->minutes();
        $this->post(route('admin.registrations.certificate.send', $registration))->assertSessionHas('status');
        $registration->refresh();
        $this->assertSame($id, $registration->certificate_id);
        $this->assertSame($number, $registration->certificate_number);
        $this->assertSame($issuedAt, $registration->certificate_issued_at->toDateTimeString());
        $this->assertNotNull($registration->certificate_sent_at);
        Mail::assertSent(ParticipationCertificate::class, 1);
    }

    public function test_resending_reuses_the_certificate_and_records_the_current_registered_recipient(): void
    {
        $registration = $this->issued();
        $id = $registration->certificate_id;
        Registration::whereKey($registration->id)->update(['email' => 'current@example.test']);

        $this->assertTrue(app(RegistrationCertificateService::class)->generateAndSend($registration, 'event-admin'));

        $registration->refresh();
        $this->assertSame($id, $registration->certificate_id);
        $this->assertSame('current@example.test', $registration->certificate_sent_to);
        Mail::assertSent(ParticipationCertificate::class, fn (ParticipationCertificate $mail): bool => $mail->hasTo('current@example.test'));
    }

    public function test_a_missing_private_file_is_regenerated_with_the_same_verification_link(): void
    {
        $registration = $this->issued();
        $oldId = $registration->certificate_id;
        $number = $registration->certificate_number;
        Storage::disk('certificates')->delete($registration->certificatePath());
        $this->mock(ParticipationCertificatePdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 replacement');

        $this->assertTrue(app(RegistrationCertificateService::class)->generateAndSend($registration, 'event-admin'));

        $registration->refresh();
        $this->assertSame($oldId, $registration->certificate_id);
        $this->assertSame($number, $registration->certificate_number);
        $this->assertTrue(Storage::disk('certificates')->exists($registration->certificatePath()));
        Mail::assertSent(ParticipationCertificate::class, 1);
    }

    #[TestWith(['.pdf'])]
    #[TestWith(['-v2.pdf'])]
    #[TestWith(['-v3.pdf'])]
    #[TestWith(['-v4.pdf'])]
    #[TestWith(['-v5.pdf'])]
    #[TestWith(['-v6.pdf'])]
    #[TestWith(['-v7.pdf'])]
    #[TestWith(['-v9.pdf'])]
    #[TestWith(['-v10.pdf'])]
    #[TestWith(['-v11.pdf'])]
    #[TestWith(['-v12.pdf'])]
    public function test_resending_an_older_pdf_uses_the_current_layout_without_reissuing_the_certificate(string $olderFileSuffix): void
    {
        $registration = $this->issued();
        Storage::disk('certificates')->move($registration->certificatePath(), $registration->certificate_id.$olderFileSuffix);
        $this->mock(ParticipationCertificatePdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 updated layout');

        $this->assertTrue(app(RegistrationCertificateService::class)->generateAndSend($registration, 'event-admin'));

        $updated = $registration->fresh();
        $this->assertSame($registration->certificate_id, $updated->certificate_id);
        $this->assertSame($registration->certificate_issued_at->toDateTimeString(), $updated->certificate_issued_at->toDateTimeString());
        $this->assertSame('%PDF-1.4 updated layout', Storage::disk('certificates')->get($updated->certificatePath()));
        Mail::assertSent(ParticipationCertificate::class, 1);
    }

    #[TestWith(['email', 'corrected@example.test'])]
    #[TestWith(['full_name', 'Corrected Delegate Name'])]
    #[TestWith(['profession', 'optician'])]
    #[TestWith(['organisation', 'Corrected Eye Clinic'])]
    #[TestWith(['status', 'cancelled'])]
    public function test_delegate_corrections_and_cancellation_revoke_the_old_certificate_without_resetting_attendance(string $field, string $value): void
    {
        $registration = $this->issued();
        $path = $registration->certificatePath();
        $verificationUrl = route('certificates.verify', $registration->certificate_id);
        $this->signInAsAdmin();

        $this->put(route('admin.registrations.update', $registration), $this->editPayload($registration, [$field => $value]))->assertSessionHasNoErrors();

        $registration->refresh();
        $this->assertNull($registration->certificate_id);
        $this->assertNull($registration->certificate_number);
        $this->assertNull($registration->certificate_sent_at);
        $this->assertNotNull($registration->checked_in_at);
        Storage::disk('certificates')->assertMissing($path);
        $this->get($verificationUrl)->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_editing_internal_notes_keeps_the_certificate(): void
    {
        $registration = $this->issued();
        $id = $registration->certificate_id;
        $this->signInAsAdmin();

        $this->put(route('admin.registrations.update', $registration), $this->editPayload($registration, ['admin_notes' => 'Certificate checked.']))->assertSessionHasNoErrors();

        $this->assertSame($id, $registration->fresh()->certificate_id);
        Storage::disk('certificates')->assertExists($registration->certificatePath());
        Mail::assertNothingSent();
    }

    public function test_deleting_a_registration_removes_its_private_certificate(): void
    {
        $registration = $this->issued();
        $path = $registration->certificatePath();
        $this->signInAsAdmin();

        $this->delete(route('admin.registrations.destroy', $registration), ['confirm_delete' => '1'])->assertRedirectToRoute('admin.dashboard');

        $this->assertModelMissing($registration);
        Storage::disk('certificates')->assertMissing($path);
        Mail::assertNothingSent();
    }

    public function test_public_registration_cannot_forge_certificate_or_attendance_metadata(): void
    {
        $this->travelTo('2026-11-27 12:00:00 UTC');
        $payload = array_merge(Registration::factory()->raw(['profession' => 'doctor']), [
            'consent' => '1',
            'certificate_id' => (string) Str::uuid(),
            'certificate_number' => 'FORGED',
            'certificate_issued_at' => now()->toDateTimeString(),
            'certificate_issued_by' => 'attacker',
            'certificate_sent_at' => now()->toDateTimeString(),
            'certificate_sent_to' => 'other@example.test',
            'checked_in_at' => now()->toDateTimeString(),
        ]);

        $this->post(route('registrations.store'), $payload)->assertRedirectToRoute('registrations.thanks');

        $registration = Registration::sole();
        foreach (['certificate_id', 'certificate_number', 'certificate_issued_at', 'certificate_issued_by', 'certificate_sent_at', 'certificate_sent_to', 'checked_in_at'] as $field) {
            $this->assertNull($registration->{$field});
        }
        Mail::assertNotSent(ParticipationCertificate::class);
        $this->assertSame([], Storage::disk('certificates')->allFiles('/'));
    }

    public function test_an_unchecked_delegate_with_a_legacy_refund_can_receive_a_certificate(): void
    {
        $registration = Registration::factory()->create(['payment_status' => 'refunded']);
        $this->signInAsAdmin();
        $this->mock(ParticipationCertificatePdf::class)->shouldReceive('render')->once()->andReturn('%PDF-1.4 certificate');

        $this->post(route('admin.registrations.certificate.send', $registration))->assertSessionHas('status');

        $this->assertNotNull($registration->fresh()->certificate_sent_at);
        Mail::assertSent(ParticipationCertificate::class, 1);
    }

    /** @param array<string, mixed> $overrides */
    private function attended(array $overrides = []): Registration
    {
        return Registration::factory()->create(array_merge([
            'profession' => 'doctor',
            'status' => 'confirmed',
            'checked_in_at' => now(),
            'checked_in_by' => 'event-admin',
        ], $overrides));
    }

    private function issued(): Registration
    {
        $registration = $this->attended();
        $registration->certificate_id = (string) Str::uuid();
        $registration->certificate_number = 'VX26-PC-'.$registration->reference;
        $registration->certificate_issued_at = now();
        $registration->certificate_issued_by = 'event-admin';
        $registration->save();
        Storage::disk('certificates')->put($registration->certificatePath(), '%PDF-1.4 existing certificate');

        return $registration;
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function editPayload(Registration $registration, array $overrides = []): array
    {
        return array_merge($registration->only(['full_name', 'email', 'phone', 'organisation', 'city', 'state', 'message']), [
            'profession' => $registration->profession->value,
            'status' => $registration->status->value,
            'admin_notes' => null,
        ], $overrides);
    }
}
