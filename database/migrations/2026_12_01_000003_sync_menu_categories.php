<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $nowCategories = [
            'Food Packages' => 'Fixed-price catering trays with fruits included for events and gatherings.',
            'Budget Meals' => 'Affordable per-pax and packed rice meal options for groups and offices.',
            'Snacks' => 'Savory snack boxes, cheesesticks, and light merienda selections.',
            'Buffet Meals' => 'Full buffet meal spreads with viands, rice, and drink options.',
            'Lumpia' => 'Signature fresh, fried, and ready-to-cook handmade lumpia selections.',
        ];

        $legacyLumpias = DB::table('categories')->where('category_name', 'Lumpias')->first();
        $lumpia = DB::table('categories')->where('category_name', 'Lumpia')->first();

        if ($legacyLumpias && ! $lumpia) {
            DB::table('categories')
                ->where('category_id', $legacyLumpias->category_id)
                ->update([
                    'category_name' => 'Lumpia',
                    'description' => $nowCategories['Lumpia'],
                ]);
        } elseif ($legacyLumpias && $lumpia) {
            DB::table('products')
                ->where('category_id', $legacyLumpias->category_id)
                ->update(['category_id' => $lumpia->category_id]);
            DB::table('categories')
                ->where('category_id', $legacyLumpias->category_id)
                ->delete();
        }

        foreach ($nowCategories as $name => $description) {
            $exists = DB::table('categories')->where('category_name', $name)->exists();
            if (! $exists) {
                DB::table('categories')->insert([
                    'category_name' => $name,
                    'description' => $description,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep data intact on rollback.
    }
};
