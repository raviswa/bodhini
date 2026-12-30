<?php

namespace Tests\Feature;

use App\Notifications\OfficialDocumentNotification;
use App\Support\ResendApiTransport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ResendApiTransportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'resend',
            'mail.mailers.resend.key' => 're_test_key',
            'mail.from' => ['address' => 'hello@school.example.com', 'name' => 'Bodhini'],
            'mail.reply_to' => ['address' => null, 'name' => null],
        ]);
        Mail::purge('resend');
        Http::preventStrayRequests();
        Sleep::fake();
    }

    public function test_a_plain_email_is_posted_to_resend(): void
    {
        Http::fake([ResendApiTransport::ENDPOINT => Http::response(['id' => 'email-1'])]);

        $this->sendPlainEmail();

        Http::assertSent(fn (Request $request): bool => $request->url() === ResendApiTransport::ENDPOINT
            && $request->hasHeader('Authorization', 'Bearer re_test_key')
            && $request->hasHeader('Idempotency-Key')
            && $request->data() === [
                'from' => '"Bodhini" <hello@school.example.com>',
                'to' => ['asha@example.com'],
                'subject' => 'Holiday notice',
                'text' => 'The school is closed on Friday.',
            ]);
    }

    public function test_a_notification_keeps_its_attachment_and_reply_address(): void
    {
        Http::fake([ResendApiTransport::ENDPOINT => Http::response(['id' => 'email-2'])]);

        Notification::route('mail', 'asha@example.com')->notify(new OfficialDocumentNotification(
            schoolName: 'Little Stars',
            replyTo: 'office@stars.example.com',
            recipientName: 'Asha',
            subject: 'Your certificate',
            message: 'Please find it attached.',
            fileName: 'certificate.pdf',
            encodedPdf: base64_encode('%PDF-test'),
        ));

        Http::assertSent(fn (Request $request): bool => $request['to'] === ['asha@example.com']
            && $request['reply_to'] === ['"Little Stars" <office@stars.example.com>']
            && str_contains($request['html'], 'Please find it attached.')
            && $request['attachments'] === [[
                'filename' => 'certificate.pdf',
                'content' => base64_encode('%PDF-test'),
                'content_type' => 'application/pdf',
            ]]);
    }

    public function test_a_rate_limited_email_is_tried_again(): void
    {
        Http::fake([ResendApiTransport::ENDPOINT => Http::sequence()
            ->push(['name' => 'rate_limit_exceeded', 'message' => 'Too many requests.'], 429)
            ->push(['id' => 'email-3'])]);

        $this->sendPlainEmail();

        Http::assertSentCount(2);
        Sleep::assertSleptTimes(1);
    }

    public function test_a_refusal_is_reported_without_another_try(): void
    {
        Http::fake([ResendApiTransport::ENDPOINT => Http::response(['name' => 'validation_error', 'message' => 'The domain is not verified.'], 403)]);

        try {
            $this->sendPlainEmail();
            $this->fail('A refused email must throw.');
        } catch (TransportException $exception) {
            $this->assertSame('Resend refused the email (HTTP 403): The domain is not verified.', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_an_unreachable_service_is_reported(): void
    {
        Http::fake([ResendApiTransport::ENDPOINT => Http::failedConnection()]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Resend could not be reached');

        $this->sendPlainEmail();
    }

    public function test_a_missing_key_is_reported_before_any_request(): void
    {
        Http::fake();
        config(['mail.mailers.resend.key' => null]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('RESEND_API_KEY is not set');

        $this->sendPlainEmail();
    }

    private function sendPlainEmail(): void
    {
        Mail::raw('The school is closed on Friday.', function (Message $message): void {
            $message->to('asha@example.com')->subject('Holiday notice');
        });
    }
}
