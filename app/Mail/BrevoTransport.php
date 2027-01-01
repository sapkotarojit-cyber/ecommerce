<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        if (! $from) {
            throw new RuntimeException('Missing From address for Brevo mail.');
        }

        $mapRecipients = fn (array $addresses): array => array_map(
            fn (Address $addr) => array_filter([
                'email' => $addr->getAddress(),
                'name' => $addr->getName() ?: null,
            ]),
            $addresses
        );

        $payload = array_filter([
            'sender' => array_filter([
                'email' => $from->getAddress(),
                'name' => $from->getName() ?: null,
            ]),
            'to' => $mapRecipients($email->getTo()),
            'cc' => $email->getCc() ? $mapRecipients($email->getCc()) : null,
            'bcc' => $email->getBcc() ? $mapRecipients($email->getBcc()) : null,
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody() ?: ('<p>' . e((string) $email->getTextBody()) . '</p>'),
            'textContent' => $email->getTextBody(),
        ], fn ($v) => $v !== null && $v !== []);

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Brevo API error: ' . $response->body());
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}