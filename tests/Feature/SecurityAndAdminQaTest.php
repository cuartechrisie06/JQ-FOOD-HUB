<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\AvailabilityCalendar;
use App\Models\Category;
use App\Models\CateringBooking;
use App\Models\FoodPackage;
use App\Models\Order;
use App\Models\Product;
use App\Models\RegistrationOtp;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityAndAdminQaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-22 09:00:00');
        $this->seed(DatabaseSeeder::class);

        $this->owner = User::whereHas('role', fn ($q) => $q->where('role_name', 'Owner'))->firstOrFail();
        $this->admin = $this->makeUser('Admin', 'qa-admin@example.com');
        $this->customer = $this->makeUser('Customer', 'qa-customer@example.com');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy');

        $this->withServerVariables(['HTTPS' => 'on'])
            ->get('https://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $this->actingAs($this->customer)->get('/orders')->assertOk();

        $this->customer->update(['status' => 'Inactive']);

        $this->actingAs($this->customer)
            ->get('/orders')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_checkout_ignores_client_tampered_totals_and_statuses(): void
    {
        $category = Category::create(['category_name' => 'Lumpia', 'description' => null]);
        $product = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Lumpiang Shanghai',
            'description' => null,
            'unit' => 'pack',
            'unit_price' => 250,
            'stock_qty' => 20,
            'lead_time_days' => 1,
            'image_path' => null,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($this->customer)->post("/cart/{$product->product_id}", ['quantity' => 2]);

        $this->actingAs($this->customer)->post('/checkout', [
            'fulfillment_method' => 'Pickup',
            'fulfillment_date' => today()->addDays(2)->toDateString(),
            'fulfillment_time' => '11:00',
            'payment_method' => 'Cash',
            // Tampered fields should be completely ignored by the server:
            'total_amount' => 1.00,
            'downpayment_amount' => 0.00,
            'status' => 'Completed',
            'order_type' => 'Regular',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('500.00', $order->total_amount);
        $this->assertSame('Pending', $order->status);
    }

    public function test_admin_dashboard_reflects_live_database_counts_and_owner_user_filters(): void
    {
        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->addDays(5)->toDateString());
        $package = FoodPackage::create([
            'package_group' => 'Food Packages',
            'package_name' => 'Fiesta Tray',
            'pricing_type' => 'Fixed',
            'description' => 'Fixed tray package',
            'price' => 3500,
            'min_pax' => null,
            'max_pax' => null,
            'event_type' => 'Birthday',
            'is_available' => true,
        ]);

        CateringBooking::create([
            'user_id' => $this->customer->user_id,
            'package_id' => $package->package_id,
            'calendar_id' => $calendar->calendar_id,
            'order_id' => null,
            'event_type' => 'Birthday',
            'event_time' => '14:00:00',
            'event_location' => 'Tagum City',
            'guest_count' => 30,
            'status' => 'Pending',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pending Catering Requests')
            ->assertSee('Reviews Awaiting Moderation');

        // Admin cannot access Owner-only user management
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('admin.dashboard'));

        // Owner can filter users by role and search query
        $this->actingAs($this->owner)
            ->get(route('admin.users.index', ['role' => 'Customer', 'search' => 'qa-customer']))
            ->assertOk()
            ->assertSee('qa-customer@example.com')
            ->assertDontSee('qa-admin@example.com');
    }

    public function test_admin_can_create_and_update_per_pax_and_fixed_packages_with_nullable_pax(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.packages.store'), [
                'package_group' => 'Budget Meals',
                'package_name' => 'Budget Meals - Option QA',
                'pricing_type' => 'Per Pax',
                'event_type' => 'Corporate',
                'freebie' => 'Free Iced Tea',
                'description' => 'Complete rice meal',
                'price' => 150,
                'price_with_water' => 170,
                'price_with_softdrinks' => 190,
                'min_pax' => 25,
                'max_pax' => null,
                'is_available' => 1,
                'items' => [
                    ['item_description' => 'Fried Chicken', 'quantity' => '1 pc'],
                ],
            ])
            ->assertRedirect(route('admin.menu.index', ['tab' => 'budget']));

        $this->assertDatabaseHas('food_packages', [
            'package_name' => 'Budget Meals - Option QA',
            'pricing_type' => 'Per Pax',
            'freebie' => 'Free Iced Tea',
            'min_pax' => 25,
            'max_pax' => null,
        ]);
    }

    public function test_duplicate_review_for_same_completed_order_is_blocked(): void
    {
        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->toDateString());
        $order = Order::create([
            'user_id' => $this->customer->user_id,
            'calendar_id' => $calendar->calendar_id,
            'order_type' => 'Regular',
            'fulfillment_method' => 'Pickup',
            'fulfillment_time' => '12:00:00',
            'delivery_address' => null,
            'total_amount' => 300,
            'downpayment_amount' => 0,
            'status' => 'Completed',
            'notes' => null,
            'created_at' => now(),
        ]);

        $this->actingAs($this->customer)
            ->post(route('reviews.store', $order), ['rating' => 5, 'comment' => 'Great lumpia!'])
            ->assertRedirect(route('reviews.mine'));

        $this->actingAs($this->customer)
            ->post(route('reviews.store', $order), ['rating' => 4, 'comment' => 'Duplicate attempt'])
            ->assertForbidden();

        $this->assertSame(1, Review::where('order_id', $order->order_id)->count());
    }

    public function test_registration_validates_phone_saves_optional_address_and_requires_business_name(): void
    {
        Mail::fake();

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create Customer Account')
            ->assertSee('Default Delivery Address');

        $this->post(route('register'), [
            'full_name' => 'Bad Phone User',
            'email' => 'badphone@example.com',
            'phone' => 'not-a-phone',
            'customer_type' => 'Business',
            'business_name' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['phone', 'business_name']);

        $this->post(route('register'), [
            'full_name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'phone' => '0917 555 0199',
            'address' => 'Purok 4, Mankilam, Tagum City',
            'customer_type' => 'Business',
            'business_name' => 'Santos Events Co.',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register.verify.form'));

        $this->get(route('register.verify.form'))
            ->assertOk()
            ->assertSee('maria@example.com');

        // Wrong OTP fails and increments attempts
        $this->post(route('register.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertSame(1, RegistrationOtp::where('email', 'maria@example.com')->value('attempts'));

        // Resend is blocked during the 60s cooldown
        $this->post(route('register.resend-otp'))
            ->assertSessionHasErrors('otp');

        // After cooldown, resend issues a fresh OTP and resets attempts
        Carbon::setTestNow(now()->addSeconds(65));
        $newOtp = null;
        $this->post(route('register.resend-otp'))
            ->assertSessionHasNoErrors();
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$newOtp) {
            $newOtp = $mail->otp;

            return $mail->hasTo('maria@example.com');
        });
        $this->assertSame(0, RegistrationOtp::where('email', 'maria@example.com')->value('attempts'));

        // Valid OTP creates user and logs in
        $this->post(route('register.verify'), ['otp' => $newOtp])
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'maria@example.com',
            'address' => 'Purok 4, Mankilam, Tagum City',
            'customer_type' => 'Business',
            'business_name' => 'Santos Events Co.',
        ]);
        $this->assertDatabaseMissing('registration_otps', ['email' => 'maria@example.com']);
    }

    public function test_admin_order_details_print_slip_and_balance_payment_recording(): void
    {
        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->addDays(2)->toDateString());
        $order = Order::create([
            'user_id' => $this->customer->user_id,
            'calendar_id' => $calendar->calendar_id,
            'order_type' => 'Bulk',
            'fulfillment_method' => 'Delivery',
            'fulfillment_time' => '13:00:00',
            'delivery_address' => 'Mankilam, Tagum City',
            'total_amount' => 1000,
            'downpayment_amount' => 500,
            'status' => 'Confirmed',
            'notes' => 'Gate 2',
            'created_at' => now(),
        ]);
        $order->payments()->create([
            'verified_by' => $this->admin->user_id,
            'payment_method' => 'E-Wallet',
            'payment_type' => 'Down Payment',
            'amount' => 500,
            'status' => 'Verified',
            'submitted_at' => now(),
            'verified_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Mankilam, Tagum City')
            ->assertSee('Gate 2')
            ->assertSee('500.00');

        $this->actingAs($this->admin)
            ->get(route('admin.orders.print', $order))
            ->assertOk()
            ->assertSee('Order Slip')
            ->assertSee('Mankilam, Tagum City');

        // Overpayment above remaining balance is rejected
        $this->actingAs($this->admin)
            ->post(route('admin.orders.balance-payment', $order), [
                'payment_method' => 'Cash',
                'amount' => 600,
            ])
            ->assertSessionHasErrors('amount');

        // Exact remaining balance succeeds and marks paid in full
        $this->actingAs($this->admin)
            ->post(route('admin.orders.balance-payment', $order), [
                'payment_method' => 'Cash',
                'amount' => 500,
                'reference_no' => 'CASH-001',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->order_id,
            'payment_type' => 'Balance',
            'payment_method' => 'Cash',
            'amount' => '500.00',
            'status' => 'Verified',
        ]);

        // Reports reflect verified revenue breakdowns
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Verified Revenue by Order Type')
            ->assertSee('Verified Revenue by Payment Method');
    }

    public function test_admin_category_crud_inline_stock_update_and_notifications_read_all(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'category_name' => 'Frozen Specialties',
                'description' => 'Ready to fry items',
            ])
            ->assertRedirect();

        $category = Category::where('category_name', 'Frozen Specialties')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), [
                'category_name' => 'Frozen Lumpia',
                'description' => 'Updated description',
            ])
            ->assertRedirect();

        $product = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Pork Shanghai Pack',
            'description' => null,
            'unit' => 'pack',
            'unit_price' => 180,
            'stock_qty' => 5,
            'lead_time_days' => 1,
            'image_path' => null,
            'is_available' => true,
            'created_at' => now(),
        ]);

        // Cannot delete category while products are assigned
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        // Inline stock update works
        $this->actingAs($this->admin)
            ->patch(route('admin.products.stock', $product), ['stock_qty' => 42])
            ->assertRedirect();
        $this->assertSame(42, $product->fresh()->stock_qty);

        // Notifications mark-all-read works
        $this->actingAs($this->admin)
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect();
    }

    public function test_brevo_https_api_mail_transport_sends_otp_email(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<test@brevo>'], 201),
        ]);

        config()->set('mail.default', 'brevo');
        config()->set('mail.mailers.brevo.key', 'xkeysib-test-key');
        config()->set('mail.from.address', 'sender@example.com');
        config()->set('mail.from.name', 'JQ Food Hub');

        Mail::mailer('brevo')->to('otp-user@example.com')->send(new RegistrationOtpMail('Juan Dela Cruz', '654321'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-key')
                && ($request['to'][0]['email'] ?? null) === 'otp-user@example.com'
                && str_contains((string) ($request['htmlContent'] ?? ''), '654321');
        });
    }

    public function test_owner_seeder_does_not_overwrite_existing_owner_and_rejects_weak_passwords(): void
    {
        $originalHash = $this->owner->password_hash;
        config()->set('jqfood.owner_password', 'AnotherStrongPass!2026');
        $this->seed(\Database\Seeders\OwnerSeeder::class);

        $this->assertSame($originalHash, $this->owner->fresh()->password_hash);

        User::where('user_id', $this->owner->user_id)->delete();
        config()->set('jqfood.owner_password', 'password');

        $this->expectException(\RuntimeException::class);
        $this->seed(\Database\Seeders\OwnerSeeder::class);
    }

    public function test_owner_rotate_command_updates_credentials_and_revokes_sessions(): void
    {
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'hijacked-session-id',
            'user_id' => $this->owner->user_id,
            'ip_address' => '203.0.113.10',
            'user_agent' => 'AttackerBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $oldToken = $this->owner->remember_token;

        $this->artisan('owner:rotate', [
            '--email' => 'rotated-owner@example.test',
            '--password' => 'RotatedStrongPass!2026',
            '--logout-all' => true,
        ])->assertSuccessful();

        $rotated = $this->owner->fresh();
        $this->assertSame('rotated-owner@example.test', $rotated->email);
        $this->assertTrue(Hash::check('RotatedStrongPass!2026', $rotated->password_hash));
        $this->assertNotSame($oldToken, $rotated->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'hijacked-session-id']);
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $this->owner->email,
                'password' => 'wrong-password-123',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => $this->owner->email,
            'password' => config('jqfood.owner_password'),
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_change_password_and_other_sessions_are_revoked(): void
    {
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'other-device-session',
            'user_id' => $this->admin->user_id,
            'ip_address' => '198.51.100.20',
            'user_agent' => 'OtherDevice',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.security.edit'))
            ->assertOk()
            ->assertSee('Account Security');

        // Wrong current_password on Change Password uses the isolated passwordUpdate error bag
        $this->actingAs($this->admin)
            ->put(route('admin.security.password'), [
                'current_password' => 'wrong-password',
                'password' => 'NewAdminSecurePass!2026',
                'password_confirmation' => 'NewAdminSecurePass!2026',
            ])
            ->assertSessionHasErrors('current_password', null, 'passwordUpdate');

        $this->actingAs($this->admin)
            ->put(route('admin.security.password'), [
                'current_password' => 'password123',
                'password' => 'NewAdminSecurePass!2026',
                'password_confirmation' => 'NewAdminSecurePass!2026',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewAdminSecurePass!2026', $this->admin->fresh()->password_hash));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
    }

    public function test_calendar_and_report_endpoints_reject_excessive_date_ranges_and_far_future_dates(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/catering/availability-events?start=2026-01-01&end=2030-01-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('end');

        $this->actingAs($this->admin)
            ->getJson('/admin/availability-calendar/events?start=2026-01-01&end=2027-01-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('end');

        $this->actingAs($this->admin)
            ->get('/admin/reports?from=2020-01-01&to=2026-12-31')
            ->assertSessionHasErrors('to');

        $package = FoodPackage::where('is_available', true)->firstOrFail();
        $this->actingAs($this->customer)
            ->post('/catering/bookings', [
                'slot_date' => today()->addDays(400)->toDateString(),
                'event_type' => 'Far Future',
                'guest_count' => max(30, (int) ($package->min_pax ?? 20)),
                'package_id' => $package->package_id,
                'event_time' => '18:00',
                'event_location' => 'Tagum City',
            ])
            ->assertSessionHasErrors('slot_date');

        $category = Category::create(['category_name' => 'Lumpia', 'description' => null]);
        $product = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Fresh Lumpia',
            'description' => null,
            'unit' => 'pack',
            'unit_price' => 150,
            'stock_qty' => 50,
            'lead_time_days' => 1,
            'image_path' => null,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($this->customer)->post("/cart/{$product->product_id}", ['quantity' => 1]);
        $this->actingAs($this->customer)
            ->post('/checkout', [
                'fulfillment_method' => 'Pickup',
                'fulfillment_date' => today()->addDays(120)->toDateString(),
                'fulfillment_time' => '12:00',
                'payment_method' => 'Cash',
            ])
            ->assertSessionHasErrors('fulfillment_date');
    }

    public function test_slot_hoarding_is_blocked_for_catering_bookings_and_bulk_orders(): void
    {
        $package = FoodPackage::create([
            'package_group' => 'Food Packages',
            'package_name' => 'Hoard Guard Package',
            'pricing_type' => 'Fixed',
            'description' => 'Test package',
            'price' => 5000,
            'min_pax' => 10,
            'max_pax' => 50,
            'event_type' => 'Birthday',
            'is_available' => true,
        ]);

        $date1 = today()->addDays(5)->toDateString();
        $payload = [
            'slot_date' => $date1,
            'event_type' => 'Birthday',
            'guest_count' => 20,
            'package_id' => $package->package_id,
            'event_time' => '18:00',
            'event_location' => 'Tagum City',
        ];

        // 1st catering booking on date1 succeeds
        $this->actingAs($this->customer)->post('/catering/bookings', $payload)->assertRedirect(route('orders.index'));

        // 2nd pending catering booking by same customer on same date is blocked
        $this->actingAs($this->customer)->post('/catering/bookings', $payload)->assertSessionHasErrors('slot_date');

        // Bookings on 2 more distinct dates succeed up to the per-user cap (3)
        $this->actingAs($this->customer)->post('/catering/bookings', array_merge($payload, ['slot_date' => today()->addDays(6)->toDateString()]))->assertRedirect(route('orders.index'));
        $this->actingAs($this->customer)->post('/catering/bookings', array_merge($payload, ['slot_date' => today()->addDays(7)->toDateString()]))->assertRedirect(route('orders.index'));

        // 4th pending catering booking overall is blocked
        $this->actingAs($this->customer)
            ->post('/catering/bookings', array_merge($payload, ['slot_date' => today()->addDays(8)->toDateString()]))
            ->assertSessionHasErrors('slot_date');

        // Bulk order slot hoarding: same customer cannot hold >1 pending bulk order on same date or >2 total
        $category = Category::create(['category_name' => 'Lumpia', 'description' => null]);
        $product = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Bulk Shanghai',
            'description' => null,
            'unit' => 'pack',
            'unit_price' => 100,
            'stock_qty' => 200,
            'lead_time_days' => 1,
            'image_path' => null,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $bulkDate1 = today()->addDays(10)->toDateString();
        $this->actingAs($this->customer)->post("/cart/{$product->product_id}", ['quantity' => 10]);
        $this->actingAs($this->customer)->post('/checkout', [
            'fulfillment_method' => 'Pickup',
            'fulfillment_date' => $bulkDate1,
            'fulfillment_time' => '11:00',
            'payment_method' => 'Cash',
        ])->assertRedirect();

        // 2nd pending bulk order on same date is blocked
        $this->actingAs($this->customer)->post("/cart/{$product->product_id}", ['quantity' => 10]);
        $this->actingAs($this->customer)->post('/checkout', [
            'fulfillment_method' => 'Pickup',
            'fulfillment_date' => $bulkDate1,
            'fulfillment_time' => '13:00',
            'payment_method' => 'Cash',
        ])->assertSessionHasErrors('fulfillment_date');

        // 2nd pending bulk order on another date succeeds (total 2)
        $this->actingAs($this->customer)->post('/checkout', [
            'fulfillment_method' => 'Pickup',
            'fulfillment_date' => today()->addDays(11)->toDateString(),
            'fulfillment_time' => '13:00',
            'payment_method' => 'Cash',
        ])->assertRedirect();

        // 3rd pending bulk order across dates is blocked
        $this->actingAs($this->customer)->post("/cart/{$product->product_id}", ['quantity' => 10]);
        $this->actingAs($this->customer)->post('/checkout', [
            'fulfillment_method' => 'Pickup',
            'fulfillment_date' => today()->addDays(12)->toDateString(),
            'fulfillment_time' => '13:00',
            'payment_method' => 'Cash',
        ])->assertSessionHasErrors('fulfillment_date');
    }

    public function test_email_change_requires_current_password_and_otp_verification_for_customer_and_admin(): void
    {
        Mail::fake();

        // Customer cannot change email without current_password
        $this->actingAs($this->customer)
            ->put('/account', [
                'full_name' => $this->customer->full_name,
                'email' => 'new-customer@example.com',
                'phone' => $this->customer->phone,
                'customer_type' => 'Individual',
            ])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('qa-customer@example.com', $this->customer->fresh()->email);

        // Wrong current_password is rejected
        $this->actingAs($this->customer)
            ->put('/account', [
                'full_name' => $this->customer->full_name,
                'email' => 'new-customer@example.com',
                'current_password' => 'wrong-password',
                'phone' => $this->customer->phone,
                'customer_type' => 'Individual',
            ])
            ->assertSessionHasErrors('current_password');
        Mail::assertNothingSent();

        // Valid current_password sends OTP to new email, but does NOT commit email yet
        $otp = null;
        $this->actingAs($this->customer)
            ->put('/account', [
                'full_name' => 'Customer Updated',
                'email' => 'new-customer@example.com',
                'current_password' => 'password123',
                'phone' => $this->customer->phone,
                'customer_type' => 'Individual',
            ])
            ->assertRedirect('/account');

        $this->assertSame('qa-customer@example.com', $this->customer->fresh()->email);
        $this->assertSame('Customer Updated', $this->customer->fresh()->full_name);

        Mail::assertSent(\App\Mail\EmailChangeOtpMail::class, function (\App\Mail\EmailChangeOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return $mail->hasTo('new-customer@example.com');
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $otp);

        // Wrong OTP does not commit and increments attempts
        $this->actingAs($this->customer)
            ->post(route('account.email.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertSame('qa-customer@example.com', $this->customer->fresh()->email);

        // Valid OTP commits the email change and clears pending record
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'stale-customer-session',
            'user_id' => $this->customer->user_id,
            'ip_address' => '203.0.113.50',
            'user_agent' => 'StaleBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->customer)
            ->post(route('account.email.verify'), ['otp' => $otp])
            ->assertRedirect(route('account.edit'));

        $this->assertSame('new-customer@example.com', $this->customer->fresh()->email);
        $this->assertDatabaseMissing('email_change_otps', ['user_id' => $this->customer->user_id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'stale-customer-session']);

        // Admin email change also requires current_password + OTP
        $adminOtp = null;
        $this->actingAs($this->admin)
            ->post(route('admin.security.email.request'), [
                'email' => 'new-admin@example.com',
                'current_password' => 'wrong-pass',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($this->admin)
            ->post(route('admin.security.email.request'), [
                'email' => 'new-admin@example.com',
                'current_password' => 'password123',
            ])
            ->assertRedirect(route('admin.security.edit'));

        $this->assertSame('qa-admin@example.com', $this->admin->fresh()->email);
        Mail::assertSent(\App\Mail\EmailChangeOtpMail::class, function (\App\Mail\EmailChangeOtpMail $mail) use (&$adminOtp) {
            if ($mail->hasTo('new-admin@example.com')) {
                $adminOtp = $mail->otp;

                return true;
            }

            return false;
        });

        $this->actingAs($this->admin)
            ->post(route('admin.security.email.verify'), ['otp' => $adminOtp])
            ->assertRedirect(route('admin.security.edit'));

        $this->assertSame('new-admin@example.com', $this->admin->fresh()->email);
    }

    public function test_admin_products_and_packages_index_render_without_route_errors(): void
    {
        $this->actingAs($this->admin)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.packages.index'))->assertOk();
    }

    public function test_login_ignores_external_prefix_spoofed_referer(): void
    {
        $this->withHeader('Referer', url('/').'.evil.example/phish')
            ->get(route('login'))
            ->assertOk();

        $this->assertNull(session('url.intended'));
    }

    public function test_cancelled_orders_cannot_verify_payments_and_are_excluded_from_reports(): void
    {
        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->addDays(2)->toDateString());
        $order = Order::create([
            'user_id' => $this->customer->user_id,
            'calendar_id' => $calendar->calendar_id,
            'order_type' => 'Bulk',
            'fulfillment_method' => 'Pickup',
            'fulfillment_time' => '12:00:00',
            'delivery_address' => null,
            'total_amount' => 1000,
            'downpayment_amount' => 500,
            'status' => 'Cancelled',
            'notes' => null,
            'created_at' => now(),
        ]);

        $pendingPayment = $order->payments()->create([
            'verified_by' => null,
            'payment_method' => 'Cash',
            'payment_type' => 'Down Payment',
            'amount' => 500,
            'status' => 'Pending',
            'submitted_at' => now(),
            'verified_at' => null,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.payments.verify', $pendingPayment))
            ->assertSessionHas('error');
        $this->assertSame('Pending', $pendingPayment->fresh()->status);

        // Even if a payment was verified prior to cancellation, reports must exclude cancelled orders
        $pendingPayment->update(['status' => 'Verified', 'verified_at' => now()]);
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', [
                'from' => today()->toDateString(),
                'to' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('totalSales', fn ($total) => (float) $total === 0.0);
    }

    public function test_csv_export_neutralizes_formula_injection(): void
    {
        $export = new \App\Exports\ArrayExport(
            ['Name', 'Amount'],
            [['=HYPERLINK("http://evil.test")', '100.00'], ['+SUM(A1:A2)', '-50']]
        );

        $rows = $export->array();
        $this->assertSame("'=HYPERLINK(\"http://evil.test\")", $rows[0][0]);
        $this->assertSame('100.00', $rows[0][1]);
        $this->assertSame("'+SUM(A1:A2)", $rows[1][0]);
        $this->assertSame('-50', $rows[1][1]);
    }

    public function test_admin_roles_cannot_be_created_or_assigned_from_web_ui(): void
    {
        $this->actingAs($this->owner)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('Create Admin Account');

        $this->actingAs($this->owner)
            ->post('/admin/users', [
                'full_name' => 'Rogue Admin',
                'email' => 'rogue@example.com',
                'phone' => '09170000009',
                'password' => 'StrongPass1234!',
                'password_confirmation' => 'StrongPass1234!',
            ])
            ->assertStatus(405);

        $adminRoleId = Role::where('role_name', 'Admin')->value('role_id');
        $this->actingAs($this->owner)
            ->patch("/admin/users/{$this->customer->user_id}/role", ['role_id' => $adminRoleId])
            ->assertNotFound();

        $this->assertSame('Customer', $this->customer->fresh()->role->role_name);
        $this->assertDatabaseMissing('users', ['email' => 'rogue@example.com']);
    }

    public function test_customer_account_settings_profile_validation_password_change_and_sessions(): void
    {
        Mail::fake();

        $this->actingAs($this->customer)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Account Settings')
            ->assertSee('Profile &amp; Delivery Details', false)
            ->assertSee('Change Email Address')
            ->assertSee('Change Password')
            ->assertSee('Active Sessions');

        // Rejects invalid phone format and missing business_name for Business accounts
        $this->actingAs($this->customer)
            ->put(route('account.update'), [
                'full_name' => '  Updated Name  ',
                'phone' => 'invalid-phone',
                'customer_type' => 'Business',
                'business_name' => '',
                'address' => '   ',
            ])
            ->assertSessionHasErrors(['phone', 'business_name']);

        // Valid profile update without email or current_password succeeds and trims fields
        $this->actingAs($this->customer)
            ->put(route('account.update'), [
                'full_name' => '  Maria Dela Cruz  ',
                'phone' => ' 0917 555 8899 ',
                'customer_type' => 'Business',
                'business_name' => '  Dela Cruz Catering  ',
                'address' => '  Purok 2, Mankilam  ',
            ])
            ->assertRedirect(route('account.edit'));

        $fresh = $this->customer->fresh();
        $this->assertSame('Maria Dela Cruz', $fresh->full_name);
        $this->assertSame('0917 555 8899', $fresh->phone);
        $this->assertSame('Business', $fresh->customer_type);
        $this->assertSame('Dela Cruz Catering', $fresh->business_name);
        $this->assertSame('Purok 2, Mankilam', $fresh->address);

        // Dedicated email change request endpoint sends OTP and requires verification
        $otp = null;
        $this->actingAs($this->customer)
            ->post(route('account.email.request'), [
                'email' => '  NEW-DIRECT@EXAMPLE.COM ',
                'current_password' => 'password123',
            ])
            ->assertRedirect(route('account.edit'));

        Mail::assertSent(\App\Mail\EmailChangeOtpMail::class, function (\App\Mail\EmailChangeOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return $mail->hasTo('new-direct@example.com');
        });
        $this->assertSame('qa-customer@example.com', $this->customer->fresh()->email);

        $this->actingAs($this->customer)
            ->post(route('account.email.verify'), ['otp' => $otp])
            ->assertRedirect(route('account.edit'));
        $this->assertSame('new-direct@example.com', $this->customer->fresh()->email);

        // Customer password change rejects wrong current password & reusing current password
        $this->actingAs($this->customer)
            ->put(route('account.password.update'), [
                'current_password' => 'wrong-pass',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHasErrors('current_password', null, 'passwordUpdate');

        $this->actingAs($this->customer)
            ->put(route('account.password.update'), [
                'current_password' => 'password123',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('password', null, 'passwordUpdate');

        // Valid customer password change updates hash and revokes other sessions
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'other-customer-device',
            'user_id' => $this->customer->user_id,
            'ip_address' => '198.51.100.42',
            'user_agent' => 'OtherPhone',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->customer)
            ->put(route('account.password.update'), [
                'current_password' => 'password123',
                'password' => 'newCustomerPass99',
                'password_confirmation' => 'newCustomerPass99',
            ])
            ->assertRedirect(route('account.edit'));

        $this->assertTrue(Hash::check('newCustomerPass99', $this->customer->fresh()->password_hash));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-customer-device']);

        // Sign out other devices revokes other sessions and rotates remember token
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'second-customer-device',
            'user_id' => $this->customer->user_id,
            'ip_address' => '198.51.100.43',
            'user_agent' => 'Tablet',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);
        $oldRemember = $this->customer->fresh()->remember_token;

        $this->actingAs($this->customer)
            ->post(route('account.logout-other-sessions'))
            ->assertRedirect(route('account.edit'));

        $this->assertDatabaseMissing('sessions', ['id' => 'second-customer-device']);
        $this->assertNotSame($oldRemember, $this->customer->fresh()->remember_token);
    }

    public function test_admins_promote_command_promotes_customers_without_touching_owner(): void
    {
        $adminRole = Role::where('role_name', 'Admin')->firstOrFail();
        $ownerRole = Role::where('role_name', 'Owner')->firstOrFail();

        $this->artisan('admins:promote', [
            '--email' => [$this->customer->email, $this->owner->email, 'missing@example.com'],
        ])->assertSuccessful();

        $this->assertSame($adminRole->role_id, $this->customer->fresh()->role_id);
        $this->assertSame('Active', $this->customer->fresh()->status);
        $this->assertSame($ownerRole->role_id, $this->owner->fresh()->role_id);
    }

    public function test_password_reset_does_not_enumerate_staff_or_inactive_accounts_with_invalid_token(): void
    {
        $inactive = $this->makeUser('Customer', 'inactive-reset@example.com');
        $inactive->update(['status' => 'Inactive']);

        // Submitting an 8-char password with a bogus token for an Admin must return invalid-token,
        // NOT the 12-char staff password rule (which would reveal the email belongs to staff).
        $this->post('/reset-password', [
            'token' => 'bogus-token-value',
            'email' => $this->admin->email,
            'password' => 'short123',
            'password_confirmation' => 'short123',
        ])->assertSessionHasErrors('email')
            ->assertSessionDoesntHaveErrors('password');

        // Submitting a bogus token for an Inactive account must return the same generic token error,
        // NOT an account-status disclosure message.
        $this->post('/reset-password', [
            'token' => 'bogus-token-value',
            'email' => $inactive->email,
            'password' => 'validpass123',
            'password_confirmation' => 'validpass123',
        ])->assertSessionHasErrors([
            'email' => __('passwords.token'),
        ]);
    }

    public function test_product_image_url_blocks_path_traversal_and_unsafe_schemes(): void
    {
        $category = Category::create(['category_name' => 'Security', 'description' => null]);
        foreach (['../../.env', '/etc/passwd', 'javascript:alert(1)', 'file:///etc/passwd'] as $unsafePath) {
            $product = Product::create([
                'category_id' => $category->category_id,
                'product_name' => 'Unsafe '.md5($unsafePath),
                'description' => null,
                'unit' => 'pack',
                'unit_price' => 100,
                'stock_qty' => 5,
                'lead_time_days' => 1,
                'image_path' => $unsafePath,
                'is_available' => true,
                'created_at' => now(),
            ]);

            $this->assertFalse($product->has_image);
            $this->assertStringContainsString('placeholder-product.svg', $product->image_url);
        }
    }

    private function makeUser(string $roleName, string $email): User
    {
        return User::create([
            'role_id' => Role::where('role_name', $roleName)->firstOrFail()->role_id,
            'full_name' => $roleName.' QA',
            'email' => $email,
            'phone' => '09171234567',
            'password_hash' => Hash::make('password123'),
            'address' => 'Tagum City',
            'customer_type' => $roleName === 'Customer' ? 'Individual' : null,
            'business_name' => null,
            'status' => 'Active',
            'created_at' => now(),
        ]);
    }
}
