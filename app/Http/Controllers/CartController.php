<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartQuantityRequest;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = CartService::normalize($request->session()->get('cart', []));
        $productIds = array_values(array_unique(array_column($cart, 'product_id')));

        $products = Product::with('category')
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        // Prune any orphaned product IDs deleted from the catalog.
        $prunedCart = [];
        foreach ($cart as $key => $line) {
            if ($products->has($line['product_id'])) {
                $prunedCart[$key] = $line;
            }
        }
        if (count($prunedCart) !== count($cart)) {
            $cart = $prunedCart;
            $request->session()->put('cart', CartService::toSession($cart));
        }

        $productTotals = [];
        foreach ($cart as $line) {
            $productTotals[$line['product_id']] = ($productTotals[$line['product_id']] ?? 0) + $line['quantity'];
        }

        $items = collect($cart)
            ->map(function (array $line) use ($products, $productTotals) {
                /** @var Product $product */
                $product = $products->get($line['product_id']);
                $unitPrice = $product->resolveUnitPrice($line['price_option']);
                $unitLabel = $product->resolveUnitLabel($line['price_option']);
                $selectedOptions = $product->formatSelectedOptions($line['variant_option'], $line['price_option']);
                $optionsValid = (! $product->hasPriceOptions() || $product->findPriceOption($line['price_option']) !== null)
                    && (! $product->hasVariantOptions() || in_array($line['variant_option'], $product->normalizedVariantOptions(), true));

                return [
                    'key' => $line['key'],
                    'product' => $product,
                    'quantity' => $line['quantity'],
                    'price_option' => $line['price_option'],
                    'variant_option' => $line['variant_option'],
                    'selected_options' => $selectedOptions,
                    'unit_price' => $unitPrice,
                    'unit_label' => $unitLabel,
                    'subtotal' => $line['quantity'] * $unitPrice,
                    'product_total_qty' => $productTotals[$line['product_id']] ?? $line['quantity'],
                    'options_valid' => $optionsValid,
                ];
            })
            ->sortBy(fn (array $item) => strtolower($item['product']->product_name.'|'.($item['selected_options'] ?? '')))
            ->values();

        $total = $items->sum('subtotal');
        $containsPackedLunch = $items->contains(fn (array $item) => in_array(
            $item['product']->category?->category_name,
            ['Packed Lunch', 'Packed Meals'],
            true
        ));
        $bulkQuantity = collect($productTotals)->contains(fn (int $qty) => $qty >= 10);
        $totalQuantity = array_sum($productTotals);
        $isBusiness = $request->user()?->customer_type === 'Business';
        $estimatedOrderType = $containsPackedLunch
            ? 'Packed Lunch'
            : (($bulkQuantity || ($isBusiness && $totalQuantity >= 10)) ? 'Bulk' : 'Regular');
        $estimatedDownpayment = in_array($estimatedOrderType, ['Bulk', 'Packed Lunch'], true)
            ? round((float) $total * 0.5, 2)
            : 0.0;

        return view('orders.cart', [
            'items' => $items,
            'total' => $total,
            'estimatedOrderType' => $estimatedOrderType,
            'estimatedDownpayment' => $estimatedDownpayment,
        ]);
    }

    public function store(CartQuantityRequest $request, Product $product): RedirectResponse
    {
        if (! $product->is_available || $product->stock_qty <= 0) {
            return back()->withErrors(['cart' => 'This product is currently unavailable.']);
        }

        $priceOption = null;
        if ($product->hasPriceOptions()) {
            $submittedPriceOption = trim((string) ($request->validated('price_option') ?? ''));
            if ($product->findPriceOption($submittedPriceOption) === null) {
                return back()->withInput()->withErrors([
                    'cart' => "Please select a valid pack size for {$product->product_name}.",
                    'price_option' => 'Please select a valid pack size.',
                ]);
            }
            $priceOption = $submittedPriceOption;
        }

        $variantOption = null;
        if ($product->hasVariantOptions()) {
            $validVariants = $product->normalizedVariantOptions();
            $submittedVariant = trim((string) ($request->validated('variant_option') ?? ''));
            if (! in_array($submittedVariant, $validVariants, true)) {
                $choices = implode(' or ', $validVariants);

                return back()->withInput()->withErrors([
                    'cart' => "Please choose {$choices} for {$product->product_name}.",
                    'variant_option' => "Please choose {$choices}.",
                ]);
            }
            $variantOption = $submittedVariant;
        }

        $cart = CartService::normalize($request->session()->get('cart', []));
        $lineKey = CartService::makeKey($product->product_id, $priceOption, $variantOption);
        $currentLineQty = $cart[$lineKey]['quantity'] ?? 0;
        $otherLinesQty = CartService::productTotalQuantity($cart, $product->product_id, $lineKey);
        $newLineQty = $currentLineQty + (int) $request->validated('quantity');
        $requestedProductTotal = $otherLinesQty + $newLineQty;

        if ($requestedProductTotal > $product->stock_qty) {
            return back()->withInput()->withErrors([
                'cart' => "Only {$product->stock_qty} {$product->unit}(s) available in stock for {$product->product_name}.",
            ]);
        }

        $cart[$lineKey] = [
            'key' => $lineKey,
            'product_id' => $product->product_id,
            'quantity' => min(999, $newLineQty),
            'price_option' => $priceOption,
            'variant_option' => $variantOption,
        ];
        $request->session()->put('cart', CartService::toSession($cart));

        return redirect()->route('cart.index')->with('status', 'Product added to cart.');
    }

    public function update(CartQuantityRequest $request, Product $product): RedirectResponse
    {
        if (! $product->is_available || $product->stock_qty <= 0) {
            return back()->withErrors(['cart' => 'Unavailable products cannot remain in the cart. Remove this item to continue.']);
        }

        $cart = CartService::normalize($request->session()->get('cart', []));
        $lineKey = trim((string) ($request->validated('cart_key') ?? ''));
        if ($lineKey === '') {
            $lineKey = (string) $product->product_id;
        }

        if (! isset($cart[$lineKey]) || $cart[$lineKey]['product_id'] !== $product->product_id) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'This product is not in your cart.']);
        }

        $quantity = (int) $request->validated('quantity');
        $otherLinesQty = CartService::productTotalQuantity($cart, $product->product_id, $lineKey);
        if ($otherLinesQty + $quantity > $product->stock_qty) {
            return back()->withErrors([
                'cart' => "Only {$product->stock_qty} {$product->unit}(s) available in stock for {$product->product_name}.",
            ]);
        }

        $cart[$lineKey]['quantity'] = $quantity;
        $request->session()->put('cart', CartService::toSession($cart));

        return redirect()->route('cart.index')->with('status', 'Cart quantity updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = CartService::normalize($request->session()->get('cart', []));
        $lineKey = trim((string) $request->input('cart_key', ''));
        if ($lineKey === '') {
            $lineKey = (string) $product->product_id;
        }

        if (isset($cart[$lineKey]) && $cart[$lineKey]['product_id'] === $product->product_id) {
            unset($cart[$lineKey]);
            $request->session()->put('cart', CartService::toSession($cart));
        }

        return redirect()->route('cart.index')->with('status', 'Product removed from cart.');
    }
}
