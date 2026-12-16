<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! filter_var(env('SEED_DEMO_REVIEWS', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        if (! Schema::hasTable('orders') || ! Schema::hasTable('reviews') || ! Schema::hasTable('users')) {
            return;
        }

        $reviewedUserIds = DB::table('reviews')->pluck('user_id')->all();

        $candidateOrders = DB::table('orders')
            ->join('users', 'users.user_id', '=', 'orders.user_id')
            ->join('roles', 'roles.role_id', '=', 'users.role_id')
            ->leftJoin('reviews', 'reviews.order_id', '=', 'orders.order_id')
            ->whereNull('reviews.review_id')
            ->where('orders.status', '!=', 'Cancelled')
            ->where('users.status', 'Active')
            ->where('roles.role_name', 'Customer')
            ->when($reviewedUserIds !== [], fn ($query) => $query->whereNotIn('orders.user_id', $reviewedUserIds))
            ->select('orders.order_id', 'orders.user_id', 'orders.order_type', 'orders.status', 'orders.fulfillment_method')
            ->orderByRaw("CASE orders.status
                WHEN 'Completed' THEN 0
                WHEN 'Ready' THEN 1
                WHEN 'Out for Delivery' THEN 2
                WHEN 'Preparing' THEN 3
                WHEN 'Confirmed' THEN 4
                ELSE 5
            END")
            ->orderByDesc('orders.order_id')
            ->get();

        // Pick up to 5 orders from 5 distinct customers so reviews look authentic and varied.
        $selected = [];
        $seenUsers = [];
        foreach ($candidateOrders as $order) {
            if (isset($seenUsers[$order->user_id])) {
                continue;
            }
            $seenUsers[$order->user_id] = true;
            $selected[] = $order;
            if (count($selected) >= 5) {
                break;
            }
        }

        if ($selected === []) {
            return;
        }

        $cateringComments = [
            [5, 'Super sulit and delicious! All our guests loved the food package and the delivery arrived right on time for our event.'],
            [5, 'Very accommodating team and generous portions. Everything was freshly cooked and neatly presented—will definitely book again!'],
            [4, 'Great taste and smooth coordination from booking to delivery. Everyone at the party asked where we ordered from.'],
        ];

        $lumpiaComments = [
            [5, 'So crispy and flavorful! The lumpia was freshly rolled and packed neatly. Ordering online and paying via GCash was super easy.'],
            [5, 'Always our go-to for family merienda in Tagum! Generous filling and arrived warm right on schedule.'],
            [4, 'Very tasty lumpia and fast, friendly pickup service. Worth every peso—already planning our next bulk order!'],
            [5, 'Loved how fresh everything tasted! Smooth order tracking from confirmation until pickup. Highly recommended!'],
        ];

        $cateringIdx = 0;
        $lumpiaIdx = 0;

        foreach ($selected as $index => $order) {
            // Silently mark order Completed directly in DB (no customer emails triggered).
            if ($order->status !== 'Completed') {
                DB::table('orders')
                    ->where('order_id', $order->order_id)
                    ->update(['status' => 'Completed']);
            }

            $isCatering = $order->order_type === 'Catering';
            if ($isCatering) {
                [$rating, $comment] = $cateringComments[$cateringIdx % count($cateringComments)];
                $cateringIdx++;
            } else {
                [$rating, $comment] = $lumpiaComments[$lumpiaIdx % count($lumpiaComments)];
                $lumpiaIdx++;
            }

            // First 4 reviews are Approved (public on Home & /reviews); 5th stays Pending for Admin moderation demo.
            $reviewStatus = $index < 4 ? 'Approved' : 'Pending';

            DB::table('reviews')->insert([
                'user_id' => $order->user_id,
                'order_id' => $order->order_id,
                'rating' => $rating,
                'comment' => $comment,
                'status' => $reviewStatus,
                'created_at' => now()->subDays(max(1, 5 - $index))->subHours($index + 1),
            ]);
        }
    }

    public function down(): void
    {
        // Demo review seeding is opt-in and not auto-reverted.
    }
};
