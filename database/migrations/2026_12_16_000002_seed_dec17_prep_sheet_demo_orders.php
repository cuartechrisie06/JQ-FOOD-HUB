<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! filter_var(env('SEED_DEC17_PREP_DEMO', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        foreach (['availability_calendar', 'orders', 'order_items', 'payments', 'catering_bookings', 'users', 'roles', 'products', 'food_packages'] as $table) {
            if (! Schema::hasTable($table)) {
                return;
            }
        }

        $targetDate = '2026-12-17';

        $calendar = DB::table('availability_calendar')->whereDate('slot_date', $targetDate)->first();
        if (! $calendar) {
            $calendarId = DB::table('availability_calendar')->insertGetId([
                'slot_date' => $targetDate,
                'max_bookings' => 3,
                'is_blocked' => false,
                'remarks' => null,
            ]);
        } else {
            $calendarId = $calendar->calendar_id;
            if ((int) $calendar->max_bookings < 3 || $calendar->is_blocked) {
                DB::table('availability_calendar')
                    ->where('calendar_id', $calendarId)
                    ->update([
                        'max_bookings' => max(3, (int) $calendar->max_bookings),
                        'is_blocked' => false,
                    ]);
            }
        }

        $customers = DB::table('users')
            ->join('roles', 'roles.role_id', '=', 'users.role_id')
            ->where('roles.role_name', 'Customer')
            ->where('users.status', 'Active')
            ->orderBy('users.user_id')
            ->select('users.user_id', 'users.full_name')
            ->limit(6)
            ->get();

        if ($customers->isEmpty()) {
            return;
        }

        $ownerId = DB::table('users')
            ->join('roles', 'roles.role_id', '=', 'users.role_id')
            ->whereIn('roles.role_name', ['Owner', 'Admin'])
            ->where('users.status', 'Active')
            ->orderBy('users.user_id')
            ->value('users.user_id');

        $products = DB::table('products')->get();
        $freshLumpia = $products->first(fn ($p) => stripos($p->product_name, 'Fresh Lumpia') !== false) ?? $products->first();
        $shanghai = $products->first(fn ($p) => stripos($p->product_name, 'Shanghai') !== false) ?? $freshLumpia;
        $ubod = $products->first(fn ($p) => stripos($p->product_name, 'Ubod') !== false) ?? $freshLumpia;

        $package = DB::table('food_packages')
            ->where('is_available', true)
            ->where('pricing_type', 'Fixed')
            ->orderBy('package_id')
            ->first()
            ?? DB::table('food_packages')->where('is_available', true)->orderBy('package_id')->first();

        $pickCustomer = fn (int $idx) => $customers[$idx % $customers->count()]->user_id;
        $now = now();

        // 1. Regular Pickup (Preparing) - 10:00 AM
        if ($freshLumpia && $shanghai) {
            $o1Total = (2 * 275.00) + (3 * 30.00);
            $o1Id = DB::table('orders')->insertGetId([
                'user_id' => $pickCustomer(0),
                'calendar_id' => $calendarId,
                'order_type' => 'Regular',
                'fulfillment_method' => 'Pickup',
                'fulfillment_time' => '10:00:00',
                'delivery_address' => null,
                'total_amount' => $o1Total,
                'downpayment_amount' => 0,
                'status' => 'Preparing',
                'notes' => 'Extra sweet chili sauce please.',
                'created_at' => $now->copy()->subHours(18),
            ]);

            DB::table('order_items')->insert([
                [
                    'order_id' => $o1Id,
                    'product_id' => $freshLumpia->product_id,
                    'package_id' => null,
                    'selected_options' => '10 pcs',
                    'quantity' => 2,
                    'unit_price' => 275.00,
                    'subtotal' => 550.00,
                ],
                [
                    'order_id' => $o1Id,
                    'product_id' => $shanghai->product_id,
                    'package_id' => null,
                    'selected_options' => '12 pcs · Chicken',
                    'quantity' => 3,
                    'unit_price' => 30.00,
                    'subtotal' => 90.00,
                ],
            ]);

            DB::table('payments')->insert([
                'order_id' => $o1Id,
                'verified_by' => $ownerId,
                'payment_method' => 'E-Wallet',
                'payment_type' => 'Full Payment',
                'amount' => $o1Total,
                'reference_no' => 'GCASH-DEC17-001',
                'proof_image' => null,
                'status' => 'Verified',
                'submitted_at' => $now->copy()->subHours(17),
                'verified_at' => $now->copy()->subHours(16),
            ]);
        }

        // 2. Regular Delivery (Confirmed) - 11:30 AM
        if ($freshLumpia && $ubod && $shanghai) {
            $o2Total = (1 * 550.00) + (4 * 50.00) + (2 * 60.00);
            $o2Id = DB::table('orders')->insertGetId([
                'user_id' => $pickCustomer(1),
                'calendar_id' => $calendarId,
                'order_type' => 'Regular',
                'fulfillment_method' => 'Delivery',
                'fulfillment_time' => '11:30:00',
                'delivery_address' => 'Purok 3, Magugpo North, Tagum City',
                'total_amount' => $o2Total,
                'downpayment_amount' => 0,
                'status' => 'Confirmed',
                'notes' => 'Call upon arrival at gate.',
                'created_at' => $now->copy()->subHours(14),
            ]);

            DB::table('order_items')->insert([
                [
                    'order_id' => $o2Id,
                    'product_id' => $freshLumpia->product_id,
                    'package_id' => null,
                    'selected_options' => '20 pcs',
                    'quantity' => 1,
                    'unit_price' => 550.00,
                    'subtotal' => 550.00,
                ],
                [
                    'order_id' => $o2Id,
                    'product_id' => $ubod->product_id,
                    'package_id' => null,
                    'selected_options' => '12 pcs',
                    'quantity' => 4,
                    'unit_price' => 50.00,
                    'subtotal' => 200.00,
                ],
                [
                    'order_id' => $o2Id,
                    'product_id' => $shanghai->product_id,
                    'package_id' => null,
                    'selected_options' => '24 pcs · Pork',
                    'quantity' => 2,
                    'unit_price' => 60.00,
                    'subtotal' => 120.00,
                ],
            ]);

            DB::table('payments')->insert([
                'order_id' => $o2Id,
                'verified_by' => $ownerId,
                'payment_method' => 'E-Wallet',
                'payment_type' => 'Full Payment',
                'amount' => $o2Total,
                'reference_no' => 'GCASH-DEC17-002',
                'proof_image' => null,
                'status' => 'Verified',
                'submitted_at' => $now->copy()->subHours(13),
                'verified_at' => $now->copy()->subHours(12),
            ]);
        }

        // 3. Bulk Delivery (Confirmed, 50% DP verified) - 2:00 PM
        if ($freshLumpia && $shanghai) {
            $o3Total = (5 * 550.00) + (10 * 60.00) + (6 * 60.00);
            $o3Dp = round($o3Total * 0.5, 2);
            $o3Id = DB::table('orders')->insertGetId([
                'user_id' => $pickCustomer(2),
                'calendar_id' => $calendarId,
                'order_type' => 'Bulk',
                'fulfillment_method' => 'Delivery',
                'fulfillment_time' => '14:00:00',
                'delivery_address' => 'Apokon Road, Tagum City (Office Party)',
                'total_amount' => $o3Total,
                'downpayment_amount' => $o3Dp,
                'status' => 'Confirmed',
                'notes' => 'Office year-end merienda, separate chicken and pork trays.',
                'created_at' => $now->copy()->subHours(10),
            ]);

            DB::table('order_items')->insert([
                [
                    'order_id' => $o3Id,
                    'product_id' => $freshLumpia->product_id,
                    'package_id' => null,
                    'selected_options' => '20 pcs',
                    'quantity' => 5,
                    'unit_price' => 550.00,
                    'subtotal' => 2750.00,
                ],
                [
                    'order_id' => $o3Id,
                    'product_id' => $shanghai->product_id,
                    'package_id' => null,
                    'selected_options' => '24 pcs · Chicken',
                    'quantity' => 10,
                    'unit_price' => 60.00,
                    'subtotal' => 600.00,
                ],
                [
                    'order_id' => $o3Id,
                    'product_id' => $shanghai->product_id,
                    'package_id' => null,
                    'selected_options' => '24 pcs · Pork',
                    'quantity' => 6,
                    'unit_price' => 60.00,
                    'subtotal' => 360.00,
                ],
            ]);

            DB::table('payments')->insert([
                'order_id' => $o3Id,
                'verified_by' => $ownerId,
                'payment_method' => 'E-Wallet',
                'payment_type' => 'Down Payment',
                'amount' => $o3Dp,
                'reference_no' => 'GCASH-DEC17-003',
                'proof_image' => null,
                'status' => 'Verified',
                'submitted_at' => $now->copy()->subHours(9),
                'verified_at' => $now->copy()->subHours(8),
            ]);
        }

        // 4. Catering Event + Food Package (Confirmed, 50% DP verified) - 5:00 PM
        if ($package) {
            $pkgPrice = (float) $package->price;
            $isPerPax = ($package->pricing_type ?? 'Fixed') === 'Per Pax';
            $guestCount = 30;
            $o4Total = $isPerPax ? round($pkgPrice * $guestCount, 2) : $pkgPrice;
            $o4Dp = round($o4Total * 0.5, 2);
            $cateringUserId = $pickCustomer(3);

            $o4Id = DB::table('orders')->insertGetId([
                'user_id' => $cateringUserId,
                'calendar_id' => $calendarId,
                'order_type' => 'Catering',
                'fulfillment_method' => 'Delivery',
                'fulfillment_time' => '17:00:00',
                'delivery_address' => 'Villa Patricia Clubhouse, Mankilam, Tagum City',
                'total_amount' => $o4Total,
                'downpayment_amount' => $o4Dp,
                'status' => 'Confirmed',
                'notes' => 'Setup buffet trays by 4:45 PM.',
                'created_at' => $now->copy()->subDays(2),
            ]);

            DB::table('order_items')->insert([
                'order_id' => $o4Id,
                'product_id' => null,
                'package_id' => $package->package_id,
                'selected_options' => null,
                'quantity' => $isPerPax ? $guestCount : 1,
                'unit_price' => $pkgPrice,
                'subtotal' => $o4Total,
            ]);

            $bookingPayload = [
                'user_id' => $cateringUserId,
                'package_id' => $package->package_id,
                'calendar_id' => $calendarId,
                'order_id' => $o4Id,
                'event_type' => 'Year-End Gathering',
                'event_time' => '17:00:00',
                'event_location' => 'Villa Patricia Clubhouse, Mankilam, Tagum City',
                'guest_count' => $guestCount,
                'special_requests' => 'Setup buffet trays by 4:45 PM.',
                'status' => 'Confirmed',
                'created_at' => $now->copy()->subDays(2),
            ];
            if (Schema::hasColumn('catering_bookings', 'drink_option')) {
                $bookingPayload['drink_option'] = $isPerPax ? 'Solo' : null;
            }
            DB::table('catering_bookings')->insert($bookingPayload);

            DB::table('payments')->insert([
                'order_id' => $o4Id,
                'verified_by' => $ownerId,
                'payment_method' => 'E-Wallet',
                'payment_type' => 'Down Payment',
                'amount' => $o4Dp,
                'reference_no' => 'GCASH-DEC17-004',
                'proof_image' => null,
                'status' => 'Verified',
                'submitted_at' => $now->copy()->subDays(2)->addHours(1),
                'verified_at' => $now->copy()->subDays(2)->addHours(2),
            ]);
        }
    }

    public function down(): void
    {
        // Demo prep sheet seeding is opt-in and not auto-reverted.
    }
};
