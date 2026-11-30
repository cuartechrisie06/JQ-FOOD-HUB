<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'category_name' => 'Food Packages',
                'description' => 'Fixed-price catering trays with fruits included for events and gatherings.',
            ],
            [
                'category_name' => 'Budget Meals',
                'description' => 'Affordable per-pax and packed rice meal options for groups and offices.',
            ],
            [
                'category_name' => 'Snacks',
                'description' => 'Savory snack boxes, cheesesticks, and light merienda selections.',
            ],
            [
                'category_name' => 'Buffet Meals',
                'description' => 'Full buffet meal spreads with viands, rice, and drink options.',
            ],
            [
                'category_name' => 'Lumpias',
                'description' => 'Signature fresh, fried, and ready-to-cook handmade lumpia selections.',
            ],
        ];

        foreach ($categories as $data) {
            Category::updateOrCreate(
                ['category_name' => $data['category_name']],
                ['description' => $data['description']]
            );
        }

        Category::whereNotIn('category_name', array_column($categories, 'category_name'))
            ->whereDoesntHave('products')
            ->delete();
    }
}
