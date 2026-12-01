<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RegistrationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $fullName,
        public string $otp,
        public int $expiresMinutes = 10,
    ) {}

    public function build(): self
    {
        return $this->subject('Your JQ Food Hub Verification Code: '.$this->otp)
            ->view('emails.registration-otp');
    }
}
