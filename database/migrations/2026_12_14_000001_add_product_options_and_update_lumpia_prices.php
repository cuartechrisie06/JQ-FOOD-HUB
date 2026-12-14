<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('price_options')->nullable()->after('unit_price');
            $table->json('variant_options')->nullable()->after('price_options');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('selected_options', 120)->nullable()->after('package_id');
        });

        // Update existing live Lumpia catalog records in-place (preserving IDs, uploaded photos, and order history).
        DB::table('products')
            ->whereRaw('LOWER(product_name) = ?', ['fresh lumpia'])
            ->update([
                'unit' => '10 pcs',
                'unit_price' => 275.00,
                'price_options' => json_encode([
                    ['label' => '10 pcs', 'price' => 275],
                    ['label' => '20 pcs', 'price' => 550],
                ]),
                'variant_options' => null,
            ]);

        DB::table('products')
            ->whereIn(DB::raw('LOWER(product_name)'), ['lumpia ubod', 'ubod lumpia'])
            ->update([
                'unit' => '12 pcs',
                'unit_price' => 50.00,
                'price_options' => null,
                'variant_options' => null,
            ]);

        DB::table('products')
            ->whereIn(DB::raw('LOWER(product_name)'), ['lumpia shanghai', 'shanghai lumpia', 'shanghai'])
            ->update([
                'unit' => '12 pcs',
                'unit_price' => 30.00,
                'price_options' => json_encode([
                    ['label' => '12 pcs', 'price' => 30],
                    ['label' => '24 pcs', 'price' => 60],
                ]),
                'variant_options' => json_encode(['Chicken', 'Pork']),
            ]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('selected_options');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_options', 'variant_options']);
        });
    }
};
