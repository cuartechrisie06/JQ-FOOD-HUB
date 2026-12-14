<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderPlacedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing(['user', 'calendar', 'items.product', 'items.foodPackage', 'payments']);
    }

    public function build(): self
    {
        $ref = 'JQ-'.str_pad((string) $this->order->order_id, 4, '0', STR_PAD_LEFT);

        return $this->subject("Order received - {$ref}")
            ->view('emails.order-placed');
    }
}
