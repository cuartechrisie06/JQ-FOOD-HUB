<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(): View
    {
        $alerts = auth()->user()->notifications()
            ->where('is_read', false)
            ->whereIn('type', ['Balance Reminder', 'Payment Rejected', 'Payment Verified', 'Booking Rejected'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        if ($alerts->isNotEmpty()) {
            auth()->user()->notifications()
                ->whereIn('notification_id', $alerts->pluck('notification_id'))
                ->update(['is_read' => true]);
        }

        return view('orders.index', [
            'orders' => auth()->user()->orders()->with(['calendar', 'payments'])->latest('created_at')->paginate(10),
            'bookings' => auth()->user()->cateringBookings()
                ->with(['foodPackage', 'calendar'])
                ->whereNull('order_id')
                ->latest('created_at')
                ->limit(20)
                ->get(),
            'alerts' => $alerts,
        ]);
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 404);
        $order->load(['items.product', 'items.foodPackage', 'calendar', 'payments', 'booking.foodPackage', 'review']);
        $statusNotifications = $order->notifications()
            ->where('type', 'Status Change')
            ->orderBy('created_at')
            ->get();
        $hasUnverifiedPayment = $order->payments->contains(fn ($p) => $p->status !== 'Verified');
        $canCancel = $order->status === 'Pending'
            && ! $order->payments->contains('status', 'Verified');
        $timeline = collect([[
            'status' => $order->status === 'Pending' && $hasUnverifiedPayment ? 'Payment Pending' : 'Pending',
            'message' => $hasUnverifiedPayment ? 'Order submitted — awaiting payment verification.' : 'Order submitted.',
            'created_at' => $order->created_at,
        ]])->concat($statusNotifications->map(function ($notification) {
            preg_match('/changed from .+ to (.+)\.$/', $notification->message, $matches);

            return [
                'status' => $matches[1] ?? $notification->type,
                'message' => $notification->message,
                'created_at' => $notification->created_at,
            ];
        }));

        return view('orders.show', compact('order', 'timeline', 'canCancel'));
    }

    public function confirmation(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 404);
        $order->load(['items.product', 'items.foodPackage', 'calendar', 'payments']);
        $amountDueNow = $order->payments->where('status', 'Pending')->sum('amount');
        $canCancel = $order->status === 'Pending'
            && ! $order->payments->contains('status', 'Verified');

        return view('orders.confirmation', compact('order', 'amountDueNow', 'canCancel'));
    }

    public function cancel(Order $order): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 404);

        try {
            DB::transaction(function () use ($order) {
                $lockedOrder = Order::where('order_id', $order->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedOrder->status !== 'Pending') {
                    throw ValidationException::withMessages([
                        'order' => 'Only pending orders can be cancelled online. Please contact us for assistance.',
                    ]);
                }

                if ($lockedOrder->payments()->where('status', 'Verified')->exists()) {
                    throw ValidationException::withMessages([
                        'order' => 'Orders with verified payments cannot be cancelled online. Please message us on Messenger.',
                    ]);
                }

                $lockedOrder->update(['status' => 'Cancelled']);
                $lockedOrder->booking()->update(['status' => 'Cancelled']);
            });
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['order'][0]);
        }

        app(OrderNotificationService::class)->notifyAdminsOfCustomerOrderCancelled($order->fresh());

        return redirect()->route('orders.show', $order)
            ->with('status', 'Your order has been cancelled.');
    }
}
