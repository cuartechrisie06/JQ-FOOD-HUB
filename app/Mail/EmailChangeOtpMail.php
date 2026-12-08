<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmailChangeOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $fullName,
        public string $newEmail,
        public string $otp,
        public int $expiresMinutes = 10,
    ) {}

    public function build(): self
    {
        return $this->subject('Confirm Your JQ Food Hub Email Change: '.$this->otp)
            ->view('emails.email-change-otp');
    }
}
