<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromAddresses = $email->getFrom();
        $sender = $fromAddresses[0] ?? null;

        $payload = [
            'sender' => array_filter([
                'email' => $sender?->getAddress() ?: config('mail.from.address'),
                'name' => $sender?->getName() ?: config('mail.from.name'),
            ]),
            'to' => $this->formatAddresses($email->getTo()),
            'subject' => (string) $email->getSubject(),
        ];

        if ($cc = $this->formatAddresses($email->getCc())) {
            $payload['cc'] = $cc;
        }

        if ($bcc = $this->formatAddresses($email->getBcc())) {
            $payload['bcc'] = $bcc;
        }

        if ($replyTo = $email->getReplyTo()) {
            $payload['replyTo'] = array_filter([
                'email' => $replyTo[0]->getAddress(),
                'name' => $replyTo[0]->getName() ?: null,
            ]);
        }

        if ($html = $email->getHtmlBody()) {
            $payload['htmlContent'] = is_resource($html) ? stream_get_contents($html) : (string) $html;
        }

        if ($text = $email->getTextBody()) {
            $payload['textContent'] = is_resource($text) ? stream_get_contents($text) : (string) $text;
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'name' => $attachment->getFilename() ?: 'attachment',
                'content' => base64_encode($attachment->getBody()),
            ];
        }
        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new TransportException(
                sprintf('Brevo API request failed (%d): %s', $response->status(), $response->body())
            );
        }
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, array<string, string>>
     */
    private function formatAddresses(array $addresses): array
    {
        return array_map(fn (Address $address) => array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName() ?: null,
        ]), $addresses);
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
