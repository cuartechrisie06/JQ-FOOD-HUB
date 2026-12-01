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
     * Unified 5-tab catalog matching the storefront menu sections.
     */
    public const MENU_TABS = [
        'budget' => ['label' => 'Budget Meals', 'icon' => 'bi-cash-coin', 'kind' => 'packages', 'group' => 'Budget Meals'],
        'packages' => ['label' => 'Food Packages', 'icon' => 'bi-box-seam', 'kind' => 'packages', 'group' => null],
        'snacks' => ['label' => 'Snacks', 'icon' => 'bi-cup-hot', 'kind' => 'packages', 'group' => 'Snacks'],
        'buffet' => ['label' => 'Buffet Meals', 'icon' => 'bi-egg-fried', 'kind' => 'packages', 'group' => 'Buffet Meals'],
        'lumpia' => ['label' => 'Lumpia', 'icon' => 'bi-bag-heart', 'kind' => 'products', 'group' => null],
    ];

    public function index(Request $request): View
    {
        $productCount = Product::count();
        $packageCount = FoodPackage::count();

        $requestedTab = (string) $request->input('tab', '');
        if (! array_key_exists($requestedTab, self::MENU_TABS)) {
            $legacyType = (string) $request->input('type', '');
            $requestedTab = match ($legacyType) {
                'products' => 'lumpia',
                'packages' => 'packages',
                default => ($productCount === 0 && $packageCount > 0) ? 'packages' : 'packages',
            };
        }

        $tab = $requestedTab;
        $type = self::MENU_TABS[$tab]['kind'];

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

        $tabGroup = self::MENU_TABS[$tab]['group'];
        $packagesQuery = FoodPackage::withCount('items');
        if ($tab === 'packages') {
            if (! in_array($pricingType, ['Fixed', 'Per Pax'], true) && $packageGroup === '') {
                $packagesQuery->where('pricing_type', 'Fixed');
            }
        } elseif ($tabGroup !== null) {
            $packagesQuery->where('package_group', $tabGroup);
        }

        $packages = $packagesQuery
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

        $tabCounts = [
            'budget' => FoodPackage::where('package_group', 'Budget Meals')->count(),
            'packages' => FoodPackage::where('pricing_type', 'Fixed')->count(),
            'snacks' => FoodPackage::where('package_group', 'Snacks')->count(),
            'buffet' => FoodPackage::where('package_group', 'Buffet Meals')->count(),
            'lumpia' => $productCount,
        ];

        return view('admin.menu.index', [
            'tab' => $tab,
            'tabs' => self::MENU_TABS,
            'tabCounts' => $tabCounts,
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
