<?php

namespace Tests\Feature;

use App\Mail\BalanceReminderMail;
use App\Mail\CateringBookingRejectedMail;
use App\Mail\OrderPlacedMail;
use App\Mail\PaymentReviewedMail;
use App\Models\AvailabilityCalendar;
use App\Models\Category;
use App\Models\CateringBooking;
use App\Models\FoodPackage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderProcessImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    private Product $shanghai;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 09:00:00');
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $customerRole = Role::where('role_name', 'Customer')->firstOrFail();
        $adminRole = Role::where('role_name', 'Admin')->firstOrFail();

        $this->customer = User::create([
            'role_id' => $customerRole->role_id,
            'full_name' => 'Order Flow Customer',
            'email' => 'order-flow@example.com',
            'phone' => '09171234567',
            'password_hash' => Hash::make('password123'),
            'address' => 'Mankilam, Tagum City',
            'customer_type' => 'Individual',
            'business_name' => null,
            'status' => 'Active',
            'created_at' => now(),
        ]);

        $this->admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'status' => 'Active',
            'customer_type' => null,
        ]);

        $category = Category::firstOrCreate(['category_name' => 'Lumpia'], ['description' => null]);
        $this->shanghai = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Lumpia Shanghai',
            'unit' => '12 pcs',
            'unit_price' => 30,
            'price_options' => [
                ['label' => '12 pcs', 'price' => 30],
                ['label' => '24 pcs', 'price' => 60],
            ],
            'variant_options' => ['Chicken', 'Pork'],
            'stock_qty' => 50,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_order_placed_email_confirmation_summary_and_customer_cancel_pending_order(): void
    {
        Mail::fake();

        $this->actingAs($this->customer)->post("/cart/{$this->shanghai->product_id}", [
            'quantity' => 2,
            'price_option' => '12 pcs',
            'variant_option' => 'Chicken',
        ]);

        $this->actingAs($this->customer)->post('/checkout', [
            'fulfillment_method' => 'Delivery',
            'fulfillment_date' => today()->addDay()->toDateString(),
            'fulfillment_time' => '12:00',
            'delivery_address' => 'Mankilam, Tagum City',
            'payment_method' => 'E-Wallet',
        ])->assertRedirect();

        $order = Order::with('payments')->firstOrFail();

        // Queues OrderPlacedMail on checkout
        Mail::assertQueued(OrderPlacedMail::class, fn ($mail) => $mail->order->order_id === $order->order_id);

        // Confirmation page displays order summary with items, options, and Cancel button
        $this->actingAs($this->customer)
            ->get(route('orders.confirmation', $order))
            ->assertOk()
            ->assertSee('Order Summary')
            ->assertSee('Lumpia Shanghai (Chicken · 12 pcs)')
            ->assertSee('Mankilam, Tagum City')
            ->assertSee('Cancel Order');

        // Unpaid Regular GCash order cannot be confirmed by staff yet
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'Confirmed'])
            ->assertSessionHasErrors('status');
        $this->assertSame('Pending', $order->fresh()->status);

        // Customer can cancel their own Pending unpaid order
        $this->actingAs($this->customer)
            ->patch(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame('Cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'order_id' => $order->order_id,
            'type' => 'Order Cancelled',
        ]);
    }

    public function test_payment_reviewed_emails_customer_and_shows_alert_in_my_orders_and_blocks_cancel_after_verified(): void
    {
        Mail::fake();

        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->addDays(2)->toDateString());
        $order = Order::create([
            'user_id' => $this->customer->user_id,
            'calendar_id' => $calendar->calendar_id,
            'order_type' => 'Regular',
            'fulfillment_method' => 'Pickup',
            'fulfillment_time' => '10:00:00',
            'delivery_address' => null,
            'total_amount' => 60,
            'downpayment_amount' => 0,
            'status' => 'Pending',
            'notes' => null,
            'created_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $this->shanghai->product_id,
            'selected_options' => 'Pork · 24 pcs',
            'quantity' => 1,
            'unit_price' => 60,
            'subtotal' => 60,
        ]);
        $payment = Payment::create([
            'order_id' => $order->order_id,
            'payment_method' => 'E-Wallet',
            'payment_type' => 'Full Payment',
            'amount' => 60,
            'reference_no' => 'GC-9999',
            'proof_image' => 'payment-proofs/sample.png',
            'status' => 'Pending',
            'submitted_at' => now(),
        ]);

        // Reject payment -> queues PaymentReviewedMail and creates unread alert shown in My Orders
        $this->actingAs($this->admin)
            ->patch(route('admin.payments.reject', $payment), ['rejection_reason' => 'Blurry screenshot'])
            ->assertRedirect();

        Mail::assertQueued(PaymentReviewedMail::class, fn ($mail) => $mail->payment->payment_id === $payment->payment_id
            && $mail->payment->status === 'Rejected');

        $this->actingAs($this->customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Payment Rejected:')
            ->assertSee('Blurry screenshot');

        // Re-upload proof & verify -> unlocks confirmation and prevents self-cancel
        $png = UploadedFile::fake()->createWithContent(
            'clear.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );
        $this->actingAs($this->customer)
            ->post(route('payments.proof', [$order, $payment]), [
                'payment_method' => 'E-Wallet',
                'reference_no' => 'GC-1000',
                'proof_image' => $png,
            ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.payments.verify', $payment))
            ->assertRedirect();

        // Customer cannot cancel once payment is verified
        $this->actingAs($this->customer)
            ->patch(route('orders.cancel', $order))
            ->assertSessionHas('error');
        $this->assertSame('Pending', $order->fresh()->status);

        // Admin can now confirm the Regular GCash order & print slip includes payment method
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'Confirmed'])
            ->assertRedirect();
        $this->assertSame('Confirmed', $order->fresh()->status);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.print', $order))
            ->assertOk()
            ->assertSee('E-Wallet')
            ->assertSee('GC-1000');
    }

    public function test_catering_rejection_queues_email_to_customer(): void
    {
        Mail::fake();

        $package = FoodPackage::firstOrFail();
        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->addDays(10)->toDateString());
        $booking = CateringBooking::create([
            'user_id' => $this->customer->user_id,
            'package_id' => $package->package_id,
            'calendar_id' => $calendar->calendar_id,
            'order_id' => null,
            'event_type' => 'Birthday',
            'event_time' => '15:00:00',
            'event_location' => 'Tagum City',
            'guest_count' => 30,
            'status' => 'Pending',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.catering-bookings.reject', $booking), [
                'rejection_reason' => 'Kitchen fully booked for private event.',
            ])
            ->assertRedirect();

        Mail::assertQueued(CateringBookingRejectedMail::class, fn ($mail) => $mail->booking->booking_id === $booking->booking_id);
    }

    public function test_cart_previews_bulk_downpayment_and_guest_login_redirect_returns_to_product(): void
    {
        // Guest login with safe internal redirect returns customer to the product page
        $productUrl = route('products.show', $this->shanghai);
        $this->get(route('login', ['redirect' => $productUrl]))->assertOk();
        $this->post('/login', [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect($productUrl);

        // Adding 10 packs shows Bulk 50% down payment preview right in Cart
        $this->actingAs($this->customer)->post("/cart/{$this->shanghai->product_id}", [
            'quantity' => 10,
            'price_option' => '12 pcs',
            'variant_option' => 'Pork',
        ]);

        $this->actingAs($this->customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Bulk order:')
            ->assertSee('₱150.00');

        // Checkout defaults to GCash/E-Wallet for down payment orders and clarifies Cash
        $this->actingAs($this->customer)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Pay 50% down payment in person at our Mankilam kitchen')
            ->assertSee('Sundays are by advance reservation only');
    }

    public function test_balance_payment_reminder_manual_scheduled_and_customer_balance_proof_flow(): void
    {
        Mail::fake();

        $tomorrowCalendar = AvailabilityCalendar::getOrCreateForDate(today()->addDay()->toDateString());
        $order = Order::create([
            'user_id' => $this->customer->user_id,
            'calendar_id' => $tomorrowCalendar->calendar_id,
            'order_type' => 'Bulk',
            'fulfillment_method' => 'Delivery',
            'fulfillment_time' => '12:00:00',
            'delivery_address' => 'Mankilam, Tagum City',
            'total_amount' => 1000,
            'downpayment_amount' => 500,
            'status' => 'Confirmed',
            'notes' => null,
            'created_at' => now(),
        ]);

        Payment::create([
            'order_id' => $order->order_id,
            'payment_method' => 'E-Wallet',
            'payment_type' => 'Down Payment',
            'amount' => 500,
            'status' => 'Verified',
            'submitted_at' => now(),
            'verified_by' => $this->admin->user_id,
            'verified_at' => now(),
        ]);

        // Scheduled command sends exactly one balance reminder for upcoming unpaid order
        $this->artisan('orders:send-balance-reminders')->assertExitCode(0);
        Mail::assertQueued(BalanceReminderMail::class, 1);

        // Re-running scheduled command does not duplicate reminder
        $this->artisan('orders:send-balance-reminders')->assertExitCode(0);
        Mail::assertQueued(BalanceReminderMail::class, 1);

        // Customer sees Balance Reminder alert and Balance due badge on My Orders
        $this->actingAs($this->customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Balance Reminder:')
            ->assertSee('Balance due: ₱500.00');

        // Customer sees Remaining Balance Reminder card with GCash QR on Order Details
        $this->actingAs($this->customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Reminder: Remaining Balance Due')
            ->assertSee('images/gcash-qr.jpg')
            ->assertSee('Submit Balance Proof');

        // Admin can also trigger a manual balance reminder from Admin Order Details
        $this->actingAs($this->admin)
            ->post(route('admin.orders.balance-reminder', $order))
            ->assertRedirect()
            ->assertSessionHas('status');

        Mail::assertQueued(BalanceReminderMail::class, 2);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Send Balance Reminder Email')
            ->assertSee('Last sent');

        // Customer uploads balance proof online -> creates Pending Balance payment
        $png = UploadedFile::fake()->createWithContent(
            'balance-receipt.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );
        $this->actingAs($this->customer)
            ->post(route('payments.balance-proof', $order), [
                'payment_method' => 'E-Wallet',
                'reference_no' => 'GC-BAL-500',
                'proof_image' => $png,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->order_id,
            'payment_type' => 'Balance',
            'payment_method' => 'E-Wallet',
            'amount' => 500,
            'reference_no' => 'GC-BAL-500',
            'status' => 'Pending',
        ]);
    }
}
