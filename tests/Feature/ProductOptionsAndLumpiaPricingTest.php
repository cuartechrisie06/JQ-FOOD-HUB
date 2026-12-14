<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductOptionsAndLumpiaPricingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    private Category $lumpiaCategory;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 09:00:00');
        $this->seed(DatabaseSeeder::class);

        $customerRole = Role::where('role_name', 'Customer')->firstOrFail();
        $adminRole = Role::where('role_name', 'Admin')->firstOrFail();

        $this->customer = User::create([
            'role_id' => $customerRole->role_id,
            'full_name' => 'Lumpia Customer',
            'email' => 'lumpia-customer@example.com',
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

        $this->lumpiaCategory = Category::firstOrCreate(
            ['category_name' => 'Lumpia'],
            ['description' => 'Signature lumpia']
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_migration_updates_existing_lumpia_prices_and_options_while_preserving_photos(): void
    {
        $fresh = Product::create([
            'category_id' => $this->lumpiaCategory->category_id,
            'product_name' => 'Fresh Lumpia',
            'description' => 'Fresh lumpia',
            'unit' => 'pc',
            'unit_price' => 25.00,
            'stock_qty' => 40,
            'lead_time_days' => 1,
            'image_path' => 'products/fresh-existing.jpg',
            'is_available' => true,
            'created_at' => now(),
        ]);

        $ubod = Product::create([
            'category_id' => $this->lumpiaCategory->category_id,
            'product_name' => 'Lumpia Ubod',
            'description' => 'Lumpia ubod',
            'unit' => 'pc',
            'unit_price' => 30.00,
            'stock_qty' => 40,
            'lead_time_days' => 1,
            'image_path' => 'products/ubod-existing.jpg',
            'is_available' => true,
            'created_at' => now(),
        ]);

        $shanghai = Product::create([
            'category_id' => $this->lumpiaCategory->category_id,
            'product_name' => 'Lumpia Shanghai',
            'description' => 'Lumpia shanghai',
            'unit' => 'pc',
            'unit_price' => 20.00,
            'stock_qty' => 40,
            'lead_time_days' => 1,
            'image_path' => 'products/shanghai-existing.jpg',
            'is_available' => true,
            'created_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_14_000001_add_product_options_and_update_lumpia_prices.php');
        $migration->down();
        $migration->up();

        $fresh->refresh();
        $ubod->refresh();
        $shanghai->refresh();

        $this->assertSame('10 pcs', $fresh->unit);
        $this->assertSame('275.00', $fresh->unit_price);
        $this->assertSame('products/fresh-existing.jpg', $fresh->image_path);
        $this->assertSame([
            ['label' => '10 pcs', 'price' => 275.0],
            ['label' => '20 pcs', 'price' => 550.0],
        ], $fresh->normalizedPriceOptions());
        $this->assertSame([], $fresh->normalizedVariantOptions());

        $this->assertSame('12 pcs', $ubod->unit);
        $this->assertSame('50.00', $ubod->unit_price);
        $this->assertSame('products/ubod-existing.jpg', $ubod->image_path);
        $this->assertSame([], $ubod->normalizedPriceOptions());

        $this->assertSame('12 pcs', $shanghai->unit);
        $this->assertSame('30.00', $shanghai->unit_price);
        $this->assertSame('products/shanghai-existing.jpg', $shanghai->image_path);
        $this->assertSame([
            ['label' => '12 pcs', 'price' => 30.0],
            ['label' => '24 pcs', 'price' => 60.0],
        ], $shanghai->normalizedPriceOptions());
        $this->assertSame(['Chicken', 'Pork'], $shanghai->normalizedVariantOptions());
    }

    public function test_shanghai_requires_chicken_or_pork_choice_and_supports_multiple_variants_in_cart_and_checkout(): void
    {
        $fresh = Product::create([
            'category_id' => $this->lumpiaCategory->category_id,
            'product_name' => 'Fresh Lumpia',
            'unit' => '10 pcs',
            'unit_price' => 275,
            'price_options' => [
                ['label' => '10 pcs', 'price' => 275],
                ['label' => '20 pcs', 'price' => 550],
            ],
            'stock_qty' => 20,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $ubod = Product::create([
            'category_id' => $this->lumpiaCategory->category_id,
            'product_name' => 'Lumpia Ubod',
            'unit' => '12 pcs',
            'unit_price' => 50,
            'stock_qty' => 20,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $shanghai = Product::create([
            'category_id' => $this->lumpiaCategory->category_id,
            'product_name' => 'Lumpia Shanghai',
            'unit' => '12 pcs',
            'unit_price' => 30,
            'price_options' => [
                ['label' => '12 pcs', 'price' => 30],
                ['label' => '24 pcs', 'price' => 60],
            ],
            'variant_options' => ['Chicken', 'Pork'],
            'stock_qty' => 5,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);

        // Storefront menu displays all new prices and Chicken/Pork options
        $this->get('/menu?tab=lumpias')
            ->assertOk()
            ->assertSee('10 pcs')
            ->assertSee('275')
            ->assertSee('20 pcs')
            ->assertSee('550')
            ->assertSee('50.00')
            ->assertSee('12 pcs')
            ->assertSee('24 pcs')
            ->assertSee('Chicken')
            ->assertSee('Pork');

        // Rejects Shanghai without Chicken/Pork selection
        $this->actingAs($this->customer)
            ->post("/cart/{$shanghai->product_id}", [
                'quantity' => 1,
                'price_option' => '12 pcs',
            ])
            ->assertSessionHasErrors(['cart', 'variant_option']);

        // Rejects invalid variant option
        $this->actingAs($this->customer)
            ->post("/cart/{$shanghai->product_id}", [
                'quantity' => 1,
                'price_option' => '12 pcs',
                'variant_option' => 'Beef',
            ])
            ->assertSessionHasErrors(['cart', 'variant_option']);

        // Rejects Fresh Lumpia without valid pack size
        $this->actingAs($this->customer)
            ->post("/cart/{$fresh->product_id}", [
                'quantity' => 1,
                'price_option' => '50 pcs',
            ])
            ->assertSessionHasErrors(['cart', 'price_option']);

        // Add Fresh Lumpia 20 pcs (₱550), Lumpia Ubod 12 pcs x2 (₱100),
        // Lumpia Shanghai Chicken 12 pcs x2 (₱60), and Lumpia Shanghai Pork 24 pcs x1 (₱60)
        $this->actingAs($this->customer)
            ->post("/cart/{$fresh->product_id}", ['quantity' => 1, 'price_option' => '20 pcs'])
            ->assertRedirect('/cart');

        $this->actingAs($this->customer)
            ->post("/cart/{$ubod->product_id}", ['quantity' => 2])
            ->assertRedirect('/cart');

        $this->actingAs($this->customer)
            ->post("/cart/{$shanghai->product_id}", [
                'quantity' => 2,
                'price_option' => '12 pcs',
                'variant_option' => 'Chicken',
            ])
            ->assertRedirect('/cart');

        $this->actingAs($this->customer)
            ->post("/cart/{$shanghai->product_id}", [
                'quantity' => 1,
                'price_option' => '24 pcs',
                'variant_option' => 'Pork',
            ])
            ->assertRedirect('/cart');

        // Combined stock across Chicken (2) + Pork (1) = 3; adding 3 more Pork exceeds stock (5)
        $this->actingAs($this->customer)
            ->post("/cart/{$shanghai->product_id}", [
                'quantity' => 3,
                'price_option' => '24 pcs',
                'variant_option' => 'Pork',
            ])
            ->assertSessionHasErrors('cart');

        // Total should be 550 + 100 + 60 + 60 = 770.00
        $this->actingAs($this->customer)
            ->get('/cart')
            ->assertOk()
            ->assertSee('Chicken · 12 pcs')
            ->assertSee('Pork · 24 pcs')
            ->assertSee('20 pcs')
            ->assertSee('₱770.00');

        // Update Chicken line quantity from 2 -> 3 independently using cart_key (new total: 800.00)
        $chickenKey = CartService::makeKey($shanghai->product_id, '12 pcs', 'Chicken');
        $this->actingAs($this->customer)
            ->patch("/cart/{$shanghai->product_id}", [
                'cart_key' => $chickenKey,
                'quantity' => 3,
            ])
            ->assertRedirect('/cart');

        $this->actingAs($this->customer)
            ->get('/cart')
            ->assertOk()
            ->assertSee('₱800.00');

        // Checkout and verify order items snapshot selected_options and prices
        $this->actingAs($this->customer)
            ->post('/checkout', [
                'fulfillment_method' => 'Pickup',
                'fulfillment_date' => today()->addDay()->toDateString(),
                'fulfillment_time' => '12:00',
                'payment_method' => 'Cash',
            ])
            ->assertRedirect();

        $order = Order::with('items.product')->firstOrFail();
        $this->assertSame('800.00', $order->total_amount);
        $this->assertCount(4, $order->items);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->order_id,
            'product_id' => $fresh->product_id,
            'selected_options' => '20 pcs',
            'quantity' => 1,
            'unit_price' => 550.00,
            'subtotal' => 550.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->order_id,
            'product_id' => $shanghai->product_id,
            'selected_options' => 'Chicken · 12 pcs',
            'quantity' => 3,
            'unit_price' => 30.00,
            'subtotal' => 90.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->order_id,
            'product_id' => $shanghai->product_id,
            'selected_options' => 'Pork · 24 pcs',
            'quantity' => 1,
            'unit_price' => 60.00,
            'subtotal' => 60.00,
        ]);

        // Customer order details show selected options
        $this->actingAs($this->customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Chicken · 12 pcs')
            ->assertSee('Pork · 24 pcs')
            ->assertSee('20 pcs');

        // Confirm order -> deducts 4 from Shanghai stock (3 Chicken + 1 Pork), leaving 1
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'Confirmed'])
            ->assertRedirect();

        $this->assertSame(1, $shanghai->fresh()->stock_qty);

        // Admin order details, print slip, and daily prep sheet separate Chicken vs Pork cleanly
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Chicken · 12 pcs')
            ->assertSee('Pork · 24 pcs');

        $this->actingAs($this->admin)
            ->get(route('admin.orders.print', $order))
            ->assertOk()
            ->assertSee('Lumpia Shanghai (Chicken · 12 pcs)')
            ->assertSee('Lumpia Shanghai (Pork · 24 pcs)');

        $this->actingAs($this->admin)
            ->get(route('admin.prep-sheet', ['date' => today()->addDay()->toDateString()]))
            ->assertOk()
            ->assertSee('Lumpia Shanghai (Chicken · 12 pcs)')
            ->assertSee('Lumpia Shanghai (Pork · 24 pcs)');
    }

    public function test_admin_can_create_and_update_product_with_price_and_variant_options(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/products', [
                'category_id' => $this->lumpiaCategory->category_id,
                'product_name' => 'Custom Shanghai',
                'description' => 'Crispy shanghai rolls',
                'unit' => '12 pcs',
                'unit_price' => '30.00',
                'price_options' => [
                    ['label' => '12 pcs', 'price' => '30.00'],
                    ['label' => '24 pcs', 'price' => '60.00'],
                ],
                'variant_options_text' => 'Chicken, Pork',
                'stock_qty' => 25,
                'lead_time_days' => 1,
                'is_available' => '1',
            ])
            ->assertRedirect(route('admin.menu.index', ['tab' => 'lumpia']));

        $product = Product::where('product_name', 'Custom Shanghai')->firstOrFail();
        $this->assertSame([
            ['label' => '12 pcs', 'price' => 30.0],
            ['label' => '24 pcs', 'price' => 60.0],
        ], $product->normalizedPriceOptions());
        $this->assertSame(['Chicken', 'Pork'], $product->normalizedVariantOptions());

        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Chicken, Pork')
            ->assertSee('24 pcs');
    }
}
