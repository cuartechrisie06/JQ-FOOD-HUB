<?php

namespace Tests\Feature;

use App\Models\AvailabilityCalendar;
use App\Models\Category;
use App\Models\CateringBooking;
use App\Models\FoodPackage;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $adminRole = Role::where('role_name', 'Admin')->firstOrFail();
        $this->admin = User::factory()->create([
            'role_id' => $adminRole->role_id,
            'status' => 'Active',
            'customer_type' => null,
        ]);
    }

    public function test_product_crud(): void
    {
        Storage::fake('public');
        $category = Category::create(['category_name' => 'Lumpia', 'description' => null]);

        $this->actingAs($this->admin)->get('/admin/products/create')->assertOk();

        $this->actingAs($this->admin)
            ->post('/admin/products', [
                'category_id' => $category->category_id,
                'product_name' => 'Fresh Lumpia',
                'description' => 'Freshly made',
                'unit' => 'pack',
                'unit_price' => '250.00',
                'stock_qty' => 20,
                'lead_time_days' => 2,
                'is_available' => '1',
            ])
            ->assertRedirect(route('admin.menu.index', ['tab' => 'lumpia']));

        $product = $category->products()->where('product_name', 'Fresh Lumpia')->firstOrFail();

        $this->actingAs($this->admin)->get("/admin/products/{$product->product_id}/edit")->assertOk();

        $this->actingAs($this->admin)
            ->put("/admin/products/{$product->product_id}", [
                'category_id' => $category->category_id,
                'product_name' => 'Fresh Lumpia Large',
                'description' => 'Updated',
                'unit' => 'box',
                'unit_price' => '300.00',
                'stock_qty' => 15,
                'lead_time_days' => 3,
                'is_available' => '1',
            ])
            ->assertRedirect(route('admin.menu.index', ['tab' => 'lumpia']));

        $this->assertDatabaseHas('products', ['product_name' => 'Fresh Lumpia Large', 'stock_qty' => 15]);

        $this->actingAs($this->admin)
            ->patch("/admin/products/{$product->product_id}/toggle")
            ->assertRedirect();
        $this->assertFalse((bool) $product->fresh()->is_available);
    }

    public function test_food_package_crud_with_items(): void
    {
        $this->actingAs($this->admin)->get('/admin/packages/create')->assertOk();

        $this->actingAs($this->admin)
            ->post('/admin/packages', [
                'package_name' => 'Birthday Package',
                'description' => 'Catering package',
                'price' => '8000.00',
                'min_pax' => 20,
                'max_pax' => 50,
                'event_type' => 'Birthday',
                'is_available' => '1',
                'items' => [
                    ['item_description' => 'Fresh Lumpia', 'quantity' => '50 pieces'],
                    ['item_description' => 'Rice', 'quantity' => '50 cups'],
                ],
            ])
            ->assertRedirect(route('admin.menu.index', ['tab' => 'packages']));

        $package = FoodPackage::where('package_name', 'Birthday Package')->firstOrFail();
        $this->assertSame(2, $package->items()->count());

        $this->actingAs($this->admin)
            ->get("/admin/packages/{$package->package_id}/edit")
            ->assertOk()
            ->assertSee('Birthday Package');

        $this->actingAs($this->admin)
            ->put("/admin/packages/{$package->package_id}", [
                'package_name' => 'Birthday Package Deluxe',
                'description' => 'Updated',
                'price' => '9000.00',
                'min_pax' => 20,
                'max_pax' => 60,
                'event_type' => 'Birthday',
                'is_available' => '1',
                'items' => [
                    ['item_description' => 'Shanghai Lumpia', 'quantity' => '60 pieces'],
                ],
            ])
            ->assertRedirect(route('admin.menu.index', ['tab' => 'packages']));

        $this->assertDatabaseHas('food_packages', ['package_name' => 'Birthday Package Deluxe']);
        $this->assertSame(1, $package->items()->count());
    }

    public function test_csv_import_handles_valid_duplicate_and_invalid_rows(): void
    {
        Storage::fake('public');
        $category = Category::create(['category_name' => 'Frozen', 'description' => null]);
        $category->products()->create([
            'product_name' => 'Cheesesticks',
            'description' => 'Existing',
            'unit' => 'pack',
            'unit_price' => 200,
            'stock_qty' => 5,
            'lead_time_days' => 1,
            'image_path' => null,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $csv = implode("\n", [
            'category_name,product_name,description,unit,unit_price,lead_time_days,is_available,image_filename',
            'Lumpia,Fresh Lumpia,Fresh lumpia,pack,250.00,2,1,fresh.jpg',
            'Frozen,Cheesesticks,Existing,pack,200.00,1,1,cheese.jpg',
            'Lumpia,,Missing name,pack,100.00,1,1,missing.jpg',
            'Lumpia,Bad Price,Bad row,pack,-5,1,1,bad.jpg',
        ]);

        $file = UploadedFile::fake()->createWithContent('products.csv', $csv);

        $response = $this->actingAs($this->admin)
            ->post('/admin/products/import', ['csv_file' => $file])
            ->assertRedirect('/admin/products');

        $response->assertSessionHas('import_report');

        $report = $response->getSession()->get('import_report');
        $this->assertContains('imported', array_column($report, 'status'));
        $this->assertContains('duplicate', array_column($report, 'status'));
        $this->assertGreaterThanOrEqual(2, count(array_filter($report, fn ($item) => $item['status'] === 'rejected')));

        $this->assertDatabaseHas('products', [
            'product_name' => 'Fresh Lumpia',
            'unit_price' => 250,
        ]);
        $this->assertDatabaseMissing('products', ['product_name' => 'Bad Price']);
    }

    public function test_customer_cannot_open_catalog_management(): void
    {
        $customerRole = Role::where('role_name', 'Customer')->firstOrFail();
        $customer = User::factory()->create([
            'role_id' => $customerRole->role_id,
            'status' => 'Active',
        ]);

        $this->actingAs($customer)->get('/admin/products')->assertRedirect('/');
        $this->actingAs($customer)->get('/admin/packages')->assertRedirect('/');
    }

    public function test_admin_menu_defaults_to_packages_when_no_products_exist_and_supports_filters(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/menu')
            ->assertOk()
            ->assertViewHas('type', 'packages')
            ->assertSee('Food Package 4,000');

        $this->actingAs($this->admin)
            ->get('/admin/menu?type=packages&pricing_type=Per+Pax&search=Beef+Broccoli')
            ->assertOk()
            ->assertViewHas('type', 'packages');

        $category = Category::firstOrFail();
        $otherCategory = Category::where('category_id', '!=', $category->category_id)->firstOrFail();

        $category->products()->create([
            'product_name' => 'Low Stock Lumpia',
            'unit' => 'pack',
            'unit_price' => 150,
            'stock_qty' => 5,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $otherCategory->products()->create([
            'product_name' => 'Healthy Stock Lunch',
            'unit' => 'box',
            'unit_price' => 180,
            'stock_qty' => 50,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/menu?type=products&stock=low&category_id='.$category->category_id)
            ->assertOk()
            ->assertSee('Low Stock Lumpia')
            ->assertDontSee('Healthy Stock Lunch');
    }

    public function test_admin_can_delete_unused_products_and_packages_but_referenced_items_are_protected(): void
    {
        Storage::fake('public');

        $category = Category::firstOrFail();
        Storage::disk('public')->put('products/unused.png', 'fake-image');
        $unusedProduct = $category->products()->create([
            'product_name' => 'Deletable Lumpia',
            'unit' => 'pack',
            'unit_price' => 150,
            'stock_qty' => 10,
            'lead_time_days' => 1,
            'image_path' => 'products/unused.png',
            'is_available' => true,
            'created_at' => now(),
        ]);

        // Menu view renders Delete action for products
        $this->actingAs($this->admin)
            ->get('/admin/menu?tab=lumpia')
            ->assertOk()
            ->assertSee('Deletable Lumpia')
            ->assertSee(route('admin.products.destroy', $unusedProduct), false);

        // Deleting an unused product removes both the DB row and its uploaded photo
        $this->actingAs($this->admin)
            ->from('/admin/menu?tab=lumpia')
            ->delete(route('admin.products.destroy', $unusedProduct))
            ->assertRedirect('/admin/menu?tab=lumpia')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('products', ['product_id' => $unusedProduct->product_id]);
        Storage::disk('public')->assertMissing('products/unused.png');

        // Product linked to an existing order cannot be permanently deleted
        $orderedProduct = $category->products()->create([
            'product_name' => 'Ordered Lumpia',
            'unit' => 'pack',
            'unit_price' => 200,
            'stock_qty' => 10,
            'lead_time_days' => 1,
            'is_available' => true,
            'created_at' => now(),
        ]);

        $customerRole = Role::where('role_name', 'Customer')->firstOrFail();
        $customer = User::factory()->create([
            'role_id' => $customerRole->role_id,
            'status' => 'Active',
        ]);
        $calendar = AvailabilityCalendar::getOrCreateForDate(today()->addDays(5)->toDateString());
        $order = Order::create([
            'user_id' => $customer->user_id,
            'calendar_id' => $calendar->calendar_id,
            'order_type' => 'Regular',
            'fulfillment_method' => 'Pickup',
            'fulfillment_time' => '11:00:00',
            'delivery_address' => null,
            'total_amount' => 200,
            'downpayment_amount' => 0,
            'status' => 'Pending',
            'notes' => null,
            'created_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $orderedProduct->product_id,
            'package_id' => null,
            'quantity' => 1,
            'unit_price' => 200,
            'subtotal' => 200,
        ]);

        $this->actingAs($this->admin)
            ->from('/admin/menu?tab=lumpia')
            ->delete(route('admin.products.destroy', $orderedProduct))
            ->assertRedirect('/admin/menu?tab=lumpia')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['product_id' => $orderedProduct->product_id]);

        // Deleting an unused food package removes the package, its items, and its uploaded photo
        Storage::disk('public')->put('packages/unused-pkg.png', 'fake-pkg-image');
        $unusedPackage = FoodPackage::create([
            'package_group' => 'Food Packages',
            'package_name' => 'Deletable Package',
            'pricing_type' => 'Fixed',
            'description' => 'Temporary package',
            'price' => 2500,
            'event_type' => 'Birthday',
            'image_path' => 'packages/unused-pkg.png',
            'is_available' => true,
        ]);
        $unusedPackage->items()->create([
            'item_description' => 'Pancit Canton',
            'quantity' => '1 tray',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/menu?tab=packages&search=Deletable+Package')
            ->assertOk()
            ->assertSee(route('admin.packages.destroy', $unusedPackage), false);

        $this->actingAs($this->admin)
            ->from('/admin/menu?tab=packages')
            ->delete(route('admin.packages.destroy', $unusedPackage))
            ->assertRedirect('/admin/menu?tab=packages')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('food_packages', ['package_id' => $unusedPackage->package_id]);
        $this->assertDatabaseMissing('package_items', ['package_id' => $unusedPackage->package_id]);
        Storage::disk('public')->assertMissing('packages/unused-pkg.png');

        // Food package linked to a catering booking cannot be permanently deleted
        $bookedPackage = FoodPackage::create([
            'package_group' => 'Food Packages',
            'package_name' => 'Booked Package',
            'pricing_type' => 'Fixed',
            'description' => 'Has booking',
            'price' => 4500,
            'event_type' => 'Wedding',
            'is_available' => true,
        ]);
        CateringBooking::create([
            'user_id' => $customer->user_id,
            'package_id' => $bookedPackage->package_id,
            'calendar_id' => $calendar->calendar_id,
            'order_id' => null,
            'event_type' => 'Wedding',
            'event_time' => '14:00:00',
            'event_location' => 'Tagum City',
            'guest_count' => 50,
            'status' => 'Pending',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->from('/admin/menu?tab=packages')
            ->delete(route('admin.packages.destroy', $bookedPackage))
            ->assertRedirect('/admin/menu?tab=packages')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('food_packages', ['package_id' => $bookedPackage->package_id]);
    }
}
