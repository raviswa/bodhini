<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Send mail through Resend's HTTPS API.
 *
 * Hosts such as Railway's Hobby plan block outbound SMTP. This transport
 * needs no extra package and talks to Resend over port 443.
 */
class ResendApiTransport extends AbstractTransport
{
    public const ENDPOINT = 'https://api.resend.com/emails';

    private const ATTEMPTS = 3;

    public function __construct(private string $apiKey, private int $timeoutSeconds = 10)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'resend';
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiKey === '') {
            throw new TransportException('RESEND_API_KEY is not set, so mail cannot be sent through Resend.');
        }

        $original = $message->getOriginalMessage();

        if (!$original instanceof Message) {
            throw new TransportException('The Resend transport cannot send a raw message.');
        }

        $response = $this->post($this->payload(MessageConverter::toEmail($original)));

        if ($response->failed()) {
            $reason = $response->json('message');

            throw new TransportException(sprintf(
                'Resend refused the email (HTTP %d): %s',
                $response->status(),
                Str::limit(is_string($reason) ? $reason : $response->body(), 200),
            ), $response->status());
        }

        $id = $response->json('id');

        if (is_string($id) && $id !== '') {
            $message->setMessageId($id);
        }
    }

    /**
     * Post the email, waiting and trying again while Resend says it is rate limited.
     *
     * @param  array<string, mixed>  $payload
     */
    private function post(array $payload): Response
    {
        $idempotencyKey = (string) Str::uuid();
        $attempt = 1;

        while (true) {
            try {
                $response = Http::withToken($this->apiKey)
                    ->withHeaders(['Idempotency-Key' => $idempotencyKey])
                    ->acceptJson()
                    ->asJson()
                    ->timeout($this->timeoutSeconds)
                    ->post(self::ENDPOINT, $payload);
            } catch (ConnectionException $exception) {
                throw new TransportException('Resend could not be reached: '.$exception->getMessage(), 0, $exception);
            }

            $isRateLimited = $response->status() === 429 && $response->json('name') === 'rate_limit_exceeded';

            if (!$isRateLimited || $attempt >= self::ATTEMPTS) {
                return $response;
            }

            Sleep::usleep(1_000_000);
            $attempt++;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Email $email): array
    {
        $from = $email->getFrom()[0] ?? null;

        if ($from === null) {
            throw new TransportException('The email has no sender address.');
        }

        $payload = [
            'from' => $this->address($from),
            'to' => $this->addresses($email->getTo()),
            'subject' => (string) $email->getSubject(),
        ];

        $optional = [
            'cc' => $this->addresses($email->getCc()),
            'bcc' => $this->addresses($email->getBcc()),
            'reply_to' => $this->addresses($email->getReplyTo()),
            'html' => $this->body($email->getHtmlBody()),
            'text' => $this->body($email->getTextBody()),
            'attachments' => array_values(array_map(fn (DataPart $part): array => $this->attachment($part), $email->getAttachments())),
        ];

        return $payload + array_filter($optional, fn (array|string $value): bool => $value !== [] && $value !== '');
    }

    /**
     * @return array<string, string>
     */
    private function attachment(DataPart $part): array
    {
        $attachment = [
            'filename' => $part->getFilename() ?? 'attachment',
            'content' => base64_encode($part->getBody()),
            'content_type' => $part->getContentType(),
        ];

        if ($part->getPreparedHeaders()->getHeaderBody('Content-Disposition') === 'inline' && $part->hasContentId()) {
            $attachment['content_id'] = $part->getContentId();
        }

        return $attachment;
    }

    private function body(mixed $body): string
    {
        return is_resource($body) ? (string) stream_get_contents($body) : (string) $body;
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return list<string>
     */
    private function addresses(array $addresses): array
    {
        return array_values(array_map(fn (Address $address): string => $this->address($address), $addresses));
    }

    private function address(Address $address): string
    {
        return $address->toString();
    }
}
