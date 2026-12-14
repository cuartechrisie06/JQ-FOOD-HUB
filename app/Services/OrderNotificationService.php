<?php

namespace App\Services;

use App\Mail\BalanceReminderMail;
use App\Mail\CateringBookingRejectedMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusChangedMail;
use App\Mail\PaymentReviewedMail;
use App\Models\CateringBooking;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OrderNotificationService
{
    public function notifyAdminsOfNewOrder(Order $order): void
    {
        $this->notifyAdmins(
            $order,
            'New Order',
            'New order JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT).' is pending.'
        );
    }

    public function notifyAdminsOfPendingPayment(Order $order): void
    {
        $this->notifyAdmins(
            $order,
            'Pending Payment',
            'A pending payment was submitted for order JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT).'.'
        );
    }

    public function notifyAdminsOfPaymentProofUploaded(Order $order, ?Payment $payment = null): void
    {
        $ref = 'JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT);
        $paymentLabel = $payment?->payment_type ? strtolower($payment->payment_type) : 'payment';
        $message = $payment?->proof_image
            ? "Payment proof ({$paymentLabel}) was uploaded for order {$ref}."
            : "Payment details ({$paymentLabel}) were updated for order {$ref}.";

        $this->notifyAdmins($order, 'Pending Payment', Str::limit($message, 250));
    }

    public function notifyAdminsOfCustomerOrderCancelled(Order $order): void
    {
        $ref = 'JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT);
        $this->notifyAdmins(
            $order,
            'Order Cancelled',
            "Customer cancelled pending order {$ref}."
        );
    }

    public function notifyCustomerOrderPlaced(Order $order): void
    {
        $order->loadMissing(['user', 'calendar', 'items.product', 'items.foodPackage', 'payments']);
        if ($order->user?->email) {
            Mail::to($order->user->email)->queue(new OrderPlacedMail($order));
        }
    }

    public function sendBalanceReminder(Order $order): bool
    {
        $order->loadMissing(['user', 'calendar', 'payments']);
        if ($order->status === 'Cancelled') {
            return false;
        }

        $verifiedPaid = (float) $order->payments()->where('status', 'Verified')->sum('amount');
        $remaining = max(0.0, round((float) $order->total_amount - $verifiedPaid, 2));
        if ($remaining <= 0) {
            return false;
        }

        $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
        $dateLabel = $order->calendar?->slot_date?->format('M j, Y') ?? 'your scheduled date';
        $message = "Reminder: remaining balance of ₱".number_format($remaining, 2)." for order {$ref} is due on {$dateLabel}.";

        $notification = Notification::create([
            'user_id' => $order->user_id,
            'order_id' => $order->order_id,
            'type' => 'Balance Reminder',
            'message' => Str::limit($message, 250),
            'is_read' => false,
            'email_sent' => false,
            'created_at' => now(),
        ]);

        if ($order->user?->email) {
            Mail::to($order->user->email)->queue(new BalanceReminderMail($order, $verifiedPaid, $remaining));
            $notification->update(['email_sent' => true]);
        }

        return true;
    }

    public function notifyAdminsOfCateringBooking(CateringBooking $booking): void
    {
        $booking->loadMissing(['foodPackage', 'calendar']);
        $date = $booking->calendar?->slot_date?->format('M j, Y') ?? 'scheduled date';
        $package = $booking->foodPackage?->package_name ?? 'catering package';

        $this->notifyAdmins(
            null,
            'Catering Request',
            Str::limit("New catering request #{$booking->booking_id} for {$package} on {$date}.", 250)
        );
    }

    public function notifyCateringBookingRejected(CateringBooking $booking): void
    {
        $booking->loadMissing(['user', 'foodPackage', 'calendar']);
        $date = $booking->calendar?->slot_date?->format('M j, Y') ?? 'your requested date';
        $reasonSuffix = $booking->rejection_reason ? " Reason: {$booking->rejection_reason}" : '';

        $notification = Notification::create([
            'user_id' => $booking->user_id,
            'order_id' => null,
            'type' => 'Booking Rejected',
            'message' => Str::limit("Your catering request for {$date} was declined.{$reasonSuffix}", 250),
            'is_read' => false,
            'email_sent' => false,
            'created_at' => now(),
        ]);

        if ($booking->user?->email) {
            Mail::to($booking->user->email)->queue(new CateringBookingRejectedMail($booking));
            $notification->update(['email_sent' => true]);
        }
    }

    public function notifyPaymentReviewed(Payment $payment): void
    {
        $payment->loadMissing(['order.user', 'order.calendar']);
        $order = $payment->order;
        if (! $order) {
            return;
        }

        $ref = 'JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT);
        if ($payment->status === 'Verified') {
            $message = "Your {$payment->payment_type} for order {$ref} has been verified.";
        } else {
            $reasonSuffix = $payment->rejection_reason ? " Reason: {$payment->rejection_reason}" : '';
            $message = "Your {$payment->payment_type} for order {$ref} was rejected.{$reasonSuffix}";
        }

        $notification = Notification::create([
            'user_id' => $order->user_id,
            'order_id' => $order->order_id,
            'type' => 'Payment '.$payment->status,
            'message' => Str::limit($message, 250),
            'is_read' => false,
            'email_sent' => false,
            'created_at' => now(),
        ]);

        if ($order->user?->email) {
            Mail::to($order->user->email)->queue(new PaymentReviewedMail($payment));
            $notification->update(['email_sent' => true]);
        }
    }

    public function notifyStatusChanged(Order $order, string $previousStatus, string $newStatus): void
    {
        $notification = Notification::create([
            'user_id' => $order->user_id,
            'order_id' => $order->order_id,
            'type' => 'Status Change',
            'message' => "Order status changed from {$previousStatus} to {$newStatus}.",
            'is_read' => false,
            'email_sent' => false,
            'created_at' => now(),
        ]);

        $order->loadMissing(['user', 'calendar', 'booking', 'items.product', 'items.foodPackage']);
        if ($newStatus === 'Confirmed') {
            Mail::to($order->user->email)->queue(new OrderConfirmationMail($order));
        } else {
            Mail::to($order->user->email)->queue(new OrderStatusChangedMail($order, $previousStatus, $newStatus));
        }

        $notification->update(['email_sent' => true]);
    }

    private function notifyAdmins(?Order $order, string $type, string $message): void
    {
        $adminRoleIds = Role::whereIn('role_name', ['Admin', 'Owner'])->pluck('role_id');
        $admins = User::whereIn('role_id', $adminRoleIds)
            ->where('status', 'Active')
            ->get();

        foreach ($admins as $admin) {
            $alreadyExists = Notification::where('user_id', $admin->user_id)
                ->where('order_id', $order?->order_id)
                ->where('type', $type)
                ->where('message', $message)
                ->where('is_read', false)
                ->where('created_at', '>=', now()->subMinutes(2))
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            Notification::create([
                'user_id' => $admin->user_id,
                'order_id' => $order?->order_id,
                'type' => $type,
                'message' => $message,
                'is_read' => false,
                'email_sent' => false,
                'created_at' => now(),
            ]);
        }
    }
}
