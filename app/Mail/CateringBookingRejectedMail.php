<?php

namespace App\Mail;

use App\Models\CateringBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CateringBookingRejectedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public CateringBooking $booking)
    {
        $this->booking->loadMissing(['user', 'foodPackage', 'calendar']);
    }

    public function build(): self
    {
        $date = $this->booking->calendar?->slot_date?->format('M j, Y') ?? 'your requested date';

        return $this->subject("Catering request update for {$date} - JQ Food Hub")
            ->view('emails.catering-booking-rejected');
    }
}
