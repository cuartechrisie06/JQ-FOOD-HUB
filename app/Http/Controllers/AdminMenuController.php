<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\FoodPackage;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminMenuController extends Controller
{
    /**
     * Provide one catalog workspace while retaining the distinct rules for
     * individually sold products and catering packages.
     */
    public function index(Request $request): View
    {
        $productCount = Product::count();
        $packageCount = FoodPackage::count();

        $defaultType = ($productCount === 0 && $packageCount > 0) ? 'packages' : 'products';
        $type = $request->input('type', $defaultType);
        $type = in_array($type, ['products', 'packages', 'categories'], true) ? $type : $defaultType;

        $search = trim((string) $request->input('search'));
        $availability = $request->input('availability');
        $categoryId = $request->integer('category_id') ?: null;
        $stock = $request->input('stock');
        $packageGroup = trim((string) $request->input('package_group'));
        $pricingType = $request->input('pricing_type');

        $products = Product::with('category')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('product_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cat) => $cat->where('category_name', 'like', "%{$search}%"));
            }))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($stock === 'out', fn ($query) => $query->where('stock_qty', '<=', 0))
            ->when($stock === 'low', fn ($query) => $query->where('stock_qty', '>', 0)->where('stock_qty', '<=', 10))
            ->when(in_array($availability, ['active', 'inactive'], true), fn ($query) => $query->where('is_available', $availability === 'active'))
            ->orderBy('product_name')
            ->paginate(20, ['*'], 'products_page')
            ->withQueryString();

        $packages = FoodPackage::withCount('items')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('package_name', 'like', "%{$search}%")
                    ->orWhere('package_group', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($items) => $items->where('item_description', 'like', "%{$search}%"));
            }))
            ->when($packageGroup !== '', fn ($query) => $query->where('package_group', $packageGroup))
            ->when(in_array($pricingType, ['Fixed', 'Per Pax'], true), fn ($query) => $query->where('pricing_type', $pricingType))
            ->when(in_array($availability, ['active', 'inactive'], true), fn ($query) => $query->where('is_available', $availability === 'active'))
            ->orderBy('package_group')
            ->orderBy('price')
            ->orderBy('package_name')
            ->paginate(20, ['*'], 'packages_page')
            ->withQueryString();

        return view('admin.menu.index', [
            'type' => $type,
            'search' => $search,
            'availability' => $availability,
            'categoryId' => $categoryId,
            'stock' => $stock,
            'packageGroup' => $packageGroup,
            'pricingType' => $pricingType,
            'categories' => Category::withCount('products')->orderBy('category_name')->get(),
            'packageGroups' => FoodPackage::whereNotNull('package_group')
                ->where('package_group', '!=', '')
                ->distinct()
                ->orderBy('package_group')
                ->pluck('package_group'),
            'products' => $products,
            'packages' => $packages,
            'productCount' => $productCount,
            'activeProductCount' => Product::where('is_available', true)->count(),
            'lowStockCount' => Product::where('stock_qty', '<=', 10)->count(),
            'packageCount' => $packageCount,
            'activePackageCount' => FoodPackage::where('is_available', true)->count(),
        ]);
    }
}
