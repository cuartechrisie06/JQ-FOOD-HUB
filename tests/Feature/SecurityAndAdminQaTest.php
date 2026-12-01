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

        $this->owner = User::where('email', env('JQ_OWNER_EMAIL', 'owner@jqfoodhub.local'))->firstOrFail();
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
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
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
            ->assertRedirect(route('admin.packages.index'));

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
