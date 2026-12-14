<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\AvailabilityCalendar;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderNotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $cart = CartService::normalize(request()->session()->get('cart', []));
        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        }

        $productIds = array_values(array_unique(array_column($cart, 'product_id')));
        $products = Product::with('category')
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        if ($products->count() !== count($productIds)) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'A product in your cart no longer exists. Remove it before checkout.']);
        }

        if ($products->contains(fn (Product $product) => ! $product->is_available || $product->stock_qty <= 0)) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Unavailable products must be removed before checkout.']);
        }

        $optionError = $this->validateCartOptionsAndStock($products, $cart);
        if ($optionError !== null) {
            return redirect()->route('cart.index')->withErrors(['cart' => $optionError]);
        }

        $summary = $this->summarizeCart($products, $cart, auth()->user());
        $checkoutToken = Str::random(32);
        request()->session()->put('checkout_token', $checkoutToken);

        $minDate = today()->addDays($summary['max_lead_time'])->toDateString();
        $maxDate = today()->addDays((int) config('jqfood.max_order_advance_days', 90))->toDateString();
        $requiresCapacity = in_array($summary['order_type'], AvailabilityCalendar::CAPACITY_ORDER_TYPES, true);
        $unavailableDates = AvailabilityCalendar::whereDate('slot_date', '>=', $minDate)
            ->whereDate('slot_date', '<=', $maxDate)
            ->get()
            ->reduce(function (array $carry, AvailabilityCalendar $slot) use ($requiresCapacity): array {
                $dateKey = $slot->slot_date->toDateString();
                if ($slot->is_blocked) {
                    $carry[$dateKey] = 'This date is closed/blocked and unavailable for orders.';
                } elseif ($requiresCapacity && $slot->bookedCount() >= $slot->max_bookings) {
                    $carry[$dateKey] = 'This date is fully booked for bulk and packed-lunch orders.';
                }

                return $carry;
            }, []);

        return view('orders.checkout', [
            'items' => collect($summary['lines']),
            'total' => $summary['total'],
            'orderType' => $summary['order_type'],
            'downpayment' => $summary['downpayment'],
            'remainingBalance' => $summary['remaining_balance'],
            'amountDueNow' => $summary['amount_due_now'],
            'defaultAddress' => auth()->user()->address,
            'minimumDate' => $minDate,
            'maximumDate' => $maxDate,
            'unavailableDates' => $unavailableDates,
            'timeSlots' => $this->storeHourTimeSlots(),
            'checkoutToken' => $checkoutToken,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $submittedToken = $request->input('checkout_token');
        $sessionToken = $request->session()->get('checkout_token');
        if ($sessionToken !== null && ($submittedToken === null || ! hash_equals((string) $sessionToken, (string) $submittedToken))) {
            return redirect()->route('orders.index')
                ->with('status', 'This checkout form was already submitted. Please check your orders below.');
        }

        $cart = CartService::normalize($request->session()->get('cart', []));
        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        }

        $lock = Cache::lock('checkout:user:'.$request->user()->user_id, 15);
        if (! $lock->get()) {
            return redirect()->route('orders.index')
                ->with('status', 'Your order is already being processed. Please check your orders below.');
        }

        try {
            if ($sessionToken !== null && ! Cache::add('checkout:token:'.sha1((string) $sessionToken), 1, 300)) {
                return redirect()->route('orders.index')
                    ->with('status', 'This checkout form was already submitted. Please check your orders below.');
            }

            $order = DB::transaction(function () use ($request, $cart) {
            $user = User::where('user_id', $request->user()->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $productIds = array_values(array_unique(array_column($cart, 'product_id')));
            $products = Product::with('category')
                ->whereIn('product_id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'cart' => 'A product in your cart no longer exists. Remove it before checkout.',
                ]);
            }

            if ($products->contains(fn (Product $product) => ! $product->is_available || $product->stock_qty <= 0)) {
                throw ValidationException::withMessages([
                    'cart' => 'Unavailable products must be removed before checkout.',
                ]);
            }

            $optionError = $this->validateCartOptionsAndStock($products, $cart);
            if ($optionError !== null) {
                throw ValidationException::withMessages([
                    'cart' => $optionError,
                ]);
            }

            $summary = $this->summarizeCart($products, $cart, $request->user());
            $maxLeadTime = $summary['max_lead_time'];
            $fulfillmentDate = Carbon::parse($request->validated('fulfillment_date'))->startOfDay();
            $earliestDate = today()->addDays($maxLeadTime)->startOfDay();

            if ($fulfillmentDate->lt($earliestDate)) {
                throw ValidationException::withMessages([
                    'fulfillment_date' => "The requested date must be at least {$maxLeadTime} day(s) from today.",
                ]);
            }

            if ($fulfillmentDate->isToday()) {
                $requestedDateTime = Carbon::parse($fulfillmentDate->toDateString().' '.$request->validated('fulfillment_time'));
                if ($requestedDateTime->lt(now())) {
                    throw ValidationException::withMessages([
                        'fulfillment_time' => 'Please select a future time for same-day orders.',
                    ]);
                }
            }

            $calendar = AvailabilityCalendar::getOrCreateForDate($fulfillmentDate->toDateString());
            $calendar = AvailabilityCalendar::where('calendar_id', $calendar->calendar_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($calendar->is_blocked) {
                throw ValidationException::withMessages([
                    'fulfillment_date' => 'This date is blocked and unavailable for orders.',
                ]);
            }

            $orderType = $summary['order_type'];
            if (in_array($orderType, AvailabilityCalendar::CAPACITY_ORDER_TYPES, true)) {
                $maxPendingCapacity = (int) config('jqfood.max_pending_capacity_orders_per_user', 2);
                $userPendingCapacityTotal = Order::where('user_id', $user->user_id)
                    ->whereIn('order_type', AvailabilityCalendar::CAPACITY_ORDER_TYPES)
                    ->where('status', 'Pending')
                    ->count();

                if ($userPendingCapacityTotal >= $maxPendingCapacity) {
                    throw ValidationException::withMessages([
                        'fulfillment_date' => "You already have {$maxPendingCapacity} pending bulk/event orders awaiting confirmation. Please settle or cancel an existing order before reserving another date.",
                    ]);
                }

                $maxPendingPerDay = (int) config('jqfood.max_pending_capacity_orders_per_user_per_day', 1);
                $userPendingOnDate = Order::where('user_id', $user->user_id)
                    ->where('calendar_id', $calendar->calendar_id)
                    ->whereIn('order_type', AvailabilityCalendar::CAPACITY_ORDER_TYPES)
                    ->where('status', 'Pending')
                    ->count();

                if ($userPendingOnDate >= $maxPendingPerDay) {
                    throw ValidationException::withMessages([
                        'fulfillment_date' => 'You already have a pending bulk or packed-lunch order reserved for this date.',
                    ]);
                }

                if ($calendar->bookedCount() >= $calendar->max_bookings) {
                    throw ValidationException::withMessages([
                        'fulfillment_date' => 'This date is fully booked for bulk orders and packed lunches. Please choose another date.',
                    ]);
                }
            }

            $total = $summary['total'];
            $downpayment = $summary['downpayment'];
            $amountDueNow = $summary['amount_due_now'];
            $deliveryAddress = $request->validated('fulfillment_method') === 'Delivery'
                ? ($request->validated('delivery_address') ?: $request->user()->address)
                : null;

            if ($request->validated('fulfillment_method') === 'Delivery' && ! $deliveryAddress) {
                throw ValidationException::withMessages([
                    'delivery_address' => 'A delivery address is required.',
                ]);
            }

            $order = Order::create([
                'user_id' => $request->user()->user_id,
                'calendar_id' => $calendar->calendar_id,
                'order_type' => $orderType,
                'fulfillment_method' => $request->validated('fulfillment_method'),
                'fulfillment_time' => $request->validated('fulfillment_time'),
                'delivery_address' => $deliveryAddress,
                'total_amount' => $total,
                'downpayment_amount' => $downpayment,
                'status' => 'Pending',
                'notes' => $request->validated('notes'),
                'created_at' => now(),
            ]);

            foreach ($summary['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->product_id,
                    'package_id' => null,
                    'selected_options' => $line['selected_options'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            Payment::create([
                'order_id' => $order->order_id,
                'verified_by' => null,
                'payment_method' => $request->validated('payment_method'),
                'payment_type' => $downpayment > 0 ? 'Down Payment' : 'Full Payment',
                'amount' => $amountDueNow,
                'reference_no' => null,
                'proof_image' => null,
                'status' => 'Pending',
                'submitted_at' => now(),
                'verified_at' => null,
            ]);

                return $order;
            });

            $request->session()->forget(['cart', 'checkout_token']);
            app(OrderNotificationService::class)->notifyCustomerOrderPlaced($order);

            return redirect()->route('orders.confirmation', $order);
        } catch (ValidationException $exception) {
            if ($sessionToken !== null) {
                Cache::forget('checkout:token:'.sha1((string) $sessionToken));
            }
            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * Validate product options and combined stock quantities across cart lines.
     *
     * @param  Collection<int, Product>  $products
     * @param  array<string, array{key: string, product_id: int, quantity: int, price_option: ?string, variant_option: ?string}>  $cart
     */
    private function validateCartOptionsAndStock(Collection $products, array $cart): ?string
    {
        $totalsByProduct = [];

        foreach ($cart as $line) {
            /** @var Product $product */
            $product = $products->get($line['product_id']);

            if ($product->hasPriceOptions() && $product->findPriceOption($line['price_option']) === null) {
                return "Please re-select a valid pack size for {$product->product_name}.";
            }

            if ($product->hasVariantOptions() && ! in_array($line['variant_option'], $product->normalizedVariantOptions(), true)) {
                $choices = implode(' or ', $product->normalizedVariantOptions());

                return "Please choose {$choices} for {$product->product_name} before checkout.";
            }

            $totalsByProduct[$product->product_id] = ($totalsByProduct[$product->product_id] ?? 0) + $line['quantity'];
        }

        foreach ($totalsByProduct as $productId => $totalQty) {
            /** @var Product $product */
            $product = $products->get($productId);
            if ($totalQty > $product->stock_qty) {
                return "Only {$product->stock_qty} {$product->unit}(s) available in stock for {$product->product_name}.";
            }
        }

        return null;
    }

    /**
     * Compute cart line items, order type, down payment, and remaining balance.
     *
     * @param  Collection<int, Product>  $products
     * @param  array<string, array{key: string, product_id: int, quantity: int, price_option: ?string, variant_option: ?string}>  $cart
     */
    private function summarizeCart(Collection $products, array $cart, User $user): array
    {
        $totalCents = 0;
        $containsPackedLunch = false;
        $totalsByProduct = [];
        $totalQuantity = 0;
        $lines = [];

        foreach ($cart as $line) {
            /** @var Product $product */
            $product = $products->get($line['product_id']);
            $quantity = (int) $line['quantity'];
            $unitPrice = $product->resolveUnitPrice($line['price_option']);
            $unitCents = (int) round($unitPrice * 100);
            $subtotalCents = $unitCents * $quantity;
            $totalCents += $subtotalCents;
            $totalQuantity += $quantity;
            $totalsByProduct[$product->product_id] = ($totalsByProduct[$product->product_id] ?? 0) + $quantity;

            $categoryName = $product->category?->category_name;
            if (in_array($categoryName, ['Packed Lunch', 'Packed Meals'], true)) {
                $containsPackedLunch = true;
            }

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'price_option' => $line['price_option'],
                'variant_option' => $line['variant_option'],
                'selected_options' => $product->formatSelectedOptions($line['variant_option'], $line['price_option']),
                'unit_label' => $product->resolveUnitLabel($line['price_option']),
                'unit_price' => $unitCents / 100,
                'subtotal' => $subtotalCents / 100,
            ];
        }

        $bulkQuantity = collect($totalsByProduct)->contains(fn (int $qty) => $qty >= 10);
        $customerIsBusiness = $user->customer_type === 'Business';
        $orderType = $containsPackedLunch
            ? 'Packed Lunch'
            : (($bulkQuantity || ($customerIsBusiness && $totalQuantity >= 10)) ? 'Bulk' : 'Regular');

        $total = $totalCents / 100;
        $downpayment = in_array($orderType, ['Bulk', 'Packed Lunch'], true)
            ? round($total * 0.5, 2)
            : 0.0;
        $amountDueNow = $downpayment > 0 ? $downpayment : $total;
        $remainingBalance = max(0.0, round($total - $amountDueNow, 2));

        return [
            'lines' => $lines,
            'total' => $total,
            'order_type' => $orderType,
            'downpayment' => $downpayment,
            'amount_due_now' => $amountDueNow,
            'remaining_balance' => $remainingBalance,
            'max_lead_time' => (int) $products->max('lead_time_days'),
        ];
    }

    /**
     * Build 30-minute fulfillment time options strictly within store hours.
     *
     * @return array<string, string>
     */
    private function storeHourTimeSlots(): array
    {
        $open = Carbon::createFromFormat('H:i', (string) config('jqfood.store_open_time', '08:00'));
        $close = Carbon::createFromFormat('H:i', (string) config('jqfood.store_close_time', '18:00'));
        $slots = [];

        for ($cursor = $open->copy(); $cursor->lte($close); $cursor->addMinutes(30)) {
            $slots[$cursor->format('H:i')] = $cursor->format('g:i A');
        }

        return $slots;
    }
}
