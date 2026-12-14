<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\CateringBooking;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'catering' ? 'catering' : 'orders';

        $pendingBookingsCount = CateringBooking::where('status', 'Pending')
            ->whereNull('order_id')
            ->count();

        $totalOrdersCount = Order::count();
        $totalBookingsCount = CateringBooking::count();

        if ($tab === 'catering') {
            $validated = $request->validate([
                'booking_status' => ['nullable', 'in:Pending,Confirmed,Rejected,Cancelled'],
                'date' => ['nullable', 'date'],
                'search' => ['nullable', 'string', 'max:100'],
            ]);

            $bookings = CateringBooking::with(['user', 'foodPackage', 'calendar', 'order'])
                ->when($request->filled('booking_status'), fn ($query) => $query->where('status', $validated['booking_status']))
                ->when($request->filled('date'), fn ($query) => $query->whereHas(
                    'calendar',
                    fn ($calendar) => $calendar->whereDate('slot_date', $validated['date'])
                ))
                ->when($request->filled('search'), function ($query) use ($validated) {
                    $search = addcslashes(trim($validated['search']), '%_\\');
                    $query->where(function ($sub) use ($search) {
                        $sub->where('event_type', 'like', "%{$search}%")
                            ->orWhere('event_location', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($u) => $u->where('full_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                            ->orWhereHas('foodPackage', fn ($p) => $p->where('package_name', 'like', "%{$search}%"));
                    });
                })
                ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->paginate(20)
                ->withQueryString();

            return view('admin.orders.index', [
                'tab' => $tab,
                'orders' => null,
                'bookings' => $bookings,
                'transitions' => app(OrderStatusService::class),
                'pendingBookingsCount' => $pendingBookingsCount,
                'totalOrdersCount' => $totalOrdersCount,
                'totalBookingsCount' => $totalBookingsCount,
            ]);
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'type' => ['nullable', 'in:Regular,Bulk,Packed Lunch,Catering'],
            'status' => ['nullable', 'in:Pending,Confirmed,Preparing,Ready,Out for Delivery,Completed,Cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
            'payment' => ['nullable', 'in:Pending,Verified,Rejected,BalanceDue'],
            'method' => ['nullable', 'in:Pickup,Delivery'],
        ]);

        $orders = Order::with(['user', 'calendar', 'items.product', 'items.foodPackage', 'payments'])
            ->when($request->filled('date'), fn ($query) => $query->whereHas(
                'calendar',
                fn ($calendar) => $calendar->whereDate('slot_date', $validated['date'])
            ))
            ->when($request->filled('type'), fn ($query) => $query->where('order_type', $validated['type']))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $validated['status']))
            ->when($request->filled('payment'), function ($query) use ($validated) {
                if ($validated['payment'] === 'BalanceDue') {
                    $query->where('status', '!=', 'Cancelled')
                        ->whereHas('payments', fn ($payments) => $payments->where('status', 'Verified'))
                        ->whereRaw(
                            '(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payments.order_id = orders.order_id AND payments.status = ?) < orders.total_amount',
                            ['Verified']
                        );

                    return;
                }

                $query->whereHas(
                    'payments',
                    fn ($payments) => $payments->where('status', $validated['payment'])
                );
            })
            ->when($request->filled('method'), fn ($query) => $query->where('fulfillment_method', $validated['method']))
            ->when($request->filled('search'), function ($query) use ($validated) {
                $raw = trim($validated['search']);
                $search = addcslashes($raw, '%_\\');
                $orderNumber = strtoupper(preg_replace('/^JQ[- ]?/i', '', $raw));

                $query->where(function ($searchQuery) use ($search, $orderNumber) {
                    if (ctype_digit($orderNumber)) {
                        $searchQuery->where('order_id', (int) $orderNumber);
                    }

                    $searchQuery->orWhereHas('user', fn ($user) => $user
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'tab' => $tab,
            'orders' => $orders,
            'bookings' => null,
            'transitions' => app(OrderStatusService::class),
            'pendingBookingsCount' => $pendingBookingsCount,
            'totalOrdersCount' => $totalOrdersCount,
            'totalBookingsCount' => $totalBookingsCount,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'calendar', 'items.product', 'items.foodPackage', 'payments.verifier', 'booking.foodPackage']);
        $verifiedPaid = (float) $order->payments->where('status', 'Verified')->sum('amount');
        $remainingBalance = max(0.0, round((float) $order->total_amount - $verifiedPaid, 2));
        $lastBalanceReminder = $order->notifications()
            ->where('type', 'Balance Reminder')
            ->latest('created_at')
            ->first();

        return view('admin.orders.show', [
            'order' => $order,
            'transitions' => app(OrderStatusService::class),
            'verifiedPaid' => $verifiedPaid,
            'remainingBalance' => $remainingBalance,
            'lastBalanceReminder' => $lastBalanceReminder,
        ]);
    }

    public function printSlip(Order $order): View
    {
        $order->load(['user', 'calendar', 'items.product', 'items.foodPackage', 'payments', 'booking.foodPackage']);
        $verifiedPaid = (float) $order->payments->where('status', 'Verified')->sum('amount');
        $remainingBalance = max(0.0, round((float) $order->total_amount - $verifiedPaid, 2));

        return view('admin.orders.print', compact('order', 'verifiedPaid', 'remainingBalance'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        app(OrderStatusService::class)->transition($order, $request->validated('status'));

        return back()->with('status', 'Order status updated.');
    }
}
