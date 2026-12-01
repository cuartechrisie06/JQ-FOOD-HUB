<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $coreNames = ['Food Packages', 'Budget Meals', 'Snacks', 'Buffet Meals', 'Lumpia'];
        $lumpiaId = DB::table('categories')->where('category_name', 'Lumpia')->value('category_id');
        $budgetId = DB::table('categories')->where('category_name', 'Budget Meals')->value('category_id');
        $snacksId = DB::table('categories')->where('category_name', 'Snacks')->value('category_id');

        if (! $lumpiaId) {
            return;
        }

        $legacyCategories = DB::table('categories')
            ->whereNotIn('category_name', $coreNames)
            ->get();

        foreach ($legacyCategories as $legacy) {
            $lower = strtolower($legacy->category_name);
            $targetId = match (true) {
                str_contains($lower, 'snack') && $snacksId => $snacksId,
                (str_contains($lower, 'lunch') || str_contains($lower, 'meal') || str_contains($lower, 'budget')) && $budgetId => $budgetId,
                default => $lumpiaId,
            };

            DB::table('products')
                ->where('category_id', $legacy->category_id)
                ->update(['category_id' => $targetId]);

            DB::table('categories')
                ->where('category_id', $legacy->category_id)
                ->delete();
        }
    }

    public function down(): void
    {
        // Keep consolidated categories intact on rollback.
    }
};
