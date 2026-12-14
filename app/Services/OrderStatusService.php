<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function transition(Order $order, string $targetStatus): Order
    {
        $previousStatus = $order->status;

        DB::transaction(function () use ($order, $previousStatus, $targetStatus) {
            $lockedOrder = Order::where('order_id', $order->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== $previousStatus) {
                throw ValidationException::withMessages([
                    'status' => 'This order status has changed. Refresh and try again.',
                ]);
            }

            if (! $this->isAllowedTransition($lockedOrder, $targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => "The order cannot transition from {$lockedOrder->status} to {$targetStatus}.",
                ]);
            }

            if ($targetStatus === 'Confirmed' && ! $this->hasRequiredPaymentVerified($lockedOrder)) {
                $message = in_array($lockedOrder->order_type, ['Bulk', 'Packed Lunch', 'Catering'], true)
                    ? 'A verified down payment is required before confirming this order.'
                    : 'Online payment must be verified before confirming this order.';

                throw ValidationException::withMessages([
                    'status' => $message,
                ]);
            }

            if ($targetStatus === 'Confirmed') {
                $this->changeProductStock($lockedOrder, -1);
            } elseif ($targetStatus === 'Cancelled' && $lockedOrder->status !== 'Pending') {
                $this->changeProductStock($lockedOrder, 1);
            }

            $lockedOrder->update(['status' => $targetStatus]);

            if ($targetStatus === 'Cancelled') {
                $lockedOrder->booking()->update(['status' => 'Cancelled']);
            }
        });

        $order->refresh();
        app(OrderNotificationService::class)->notifyStatusChanged($order, $previousStatus, $targetStatus);

        return $order;
    }

    public function allowedTransitions(Order $order): array
    {
        if ($order->status === 'Pending') {
            $transitions = ['Confirmed', 'Cancelled'];

            if (! $this->hasRequiredPaymentVerified($order)) {
                return ['Cancelled'];
            }

            return $transitions;
        }

        if ($order->status === 'Confirmed') {
            return ['Preparing', 'Cancelled'];
        }

        if ($order->status === 'Preparing') {
            return [
                $order->fulfillment_method === 'Delivery' ? 'Out for Delivery' : 'Ready',
                'Cancelled',
            ];
        }

        if (in_array($order->status, ['Ready', 'Out for Delivery'], true)) {
            return ['Completed', 'Cancelled'];
        }

        return [];
    }

    private function hasRequiredPaymentVerified(Order $order): bool
    {
        if (! in_array($order->order_type, ['Bulk', 'Packed Lunch', 'Catering'], true)) {
            $hasUnverifiedOnlinePayment = $order->payments()
                ->whereIn('payment_method', ['E-Wallet', 'Bank Transfer'])
                ->whereIn('status', ['Pending', 'Rejected'])
                ->exists();

            if (! $hasUnverifiedOnlinePayment) {
                return true;
            }

            return $order->payments()->where('status', 'Verified')->exists();
        }

        if ($order->payments()->where('payment_type', 'Down Payment')->where('status', 'Verified')->exists()) {
            return true;
        }

        $required = round((float) $order->downpayment_amount, 2);
        $verified = round((float) $order->payments()->where('status', 'Verified')->sum('amount'), 2);

        return $required > 0 ? $verified >= $required : $verified > 0;
    }

    private function isAllowedTransition(Order $order, string $targetStatus): bool
    {
        return in_array($targetStatus, $this->allowedTransitions($order), true);
    }

    private function changeProductStock(Order $order, int $direction): void
    {
        $items = OrderItem::where('order_id', $order->order_id)
            ->whereNotNull('product_id')
            ->get();

        foreach ($items as $item) {
            $product = Product::where('product_id', $item->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($direction < 0 && $product->stock_qty < $item->quantity) {
                throw ValidationException::withMessages([
                    'status' => "Insufficient stock for {$product->product_name}.",
                ]);
            }

            if ($direction < 0) {
                $product->decrement('stock_qty', $item->quantity);
            } else {
                $product->increment('stock_qty', $item->quantity);
            }
        }
    }
}
