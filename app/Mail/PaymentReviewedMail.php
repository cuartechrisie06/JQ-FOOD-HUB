<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentReviewedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment)
    {
        $this->payment->loadMissing(['order.user', 'order.calendar']);
    }

    public function build(): self
    {
        $ref = 'JQ-'.str_pad((string) $this->payment->order_id, 4, '0', STR_PAD_LEFT);
        $subject = $this->payment->status === 'Verified'
            ? "Payment verified - {$ref}"
            : "Action required: payment could not be verified - {$ref}";

        return $this->subject($subject)
            ->view('emails.payment-reviewed');
    }
}
