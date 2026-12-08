<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartQuantityRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::with('category')
            ->whereIn('product_id', array_keys($cart))
            ->orderBy('product_name')
            ->get();

        // Prune any orphaned product IDs deleted from the catalog.
        $validIds = $products->pluck('product_id')->all();
        if (count($validIds) !== count($cart)) {
            $cart = array_intersect_key($cart, array_flip($validIds));
            $request->session()->put('cart', $cart);
        }

        $items = $products->map(function (Product $product) use ($cart) {
            $quantity = (int) $cart[$product->product_id];

            return [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $quantity * (float) $product->unit_price,
            ];
        });

        return view('orders.cart', [
            'items' => $items,
            'total' => $items->sum('subtotal'),
        ]);
    }

    public function store(CartQuantityRequest $request, Product $product): RedirectResponse
    {
        if (! $product->is_available || $product->stock_qty <= 0) {
            return back()->withErrors(['cart' => 'This product is currently unavailable.']);
        }

        $cart = $request->session()->get('cart', []);
        $requestedTotal = (int) ($cart[$product->product_id] ?? 0) + (int) $request->validated('quantity');
        if ($requestedTotal > $product->stock_qty) {
            return back()->withErrors([
                'cart' => "Only {$product->stock_qty} {$product->unit}(s) available in stock for {$product->product_name}.",
            ]);
        }

        $cart[$product->product_id] = min(999, $requestedTotal);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Product added to cart.');
    }

    public function update(CartQuantityRequest $request, Product $product): RedirectResponse
    {
        if (! $product->is_available || $product->stock_qty <= 0) {
            return back()->withErrors(['cart' => 'Unavailable products cannot remain in the cart. Remove this item to continue.']);
        }

        $cart = $request->session()->get('cart', []);
        if (! array_key_exists($product->product_id, $cart)) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'This product is not in your cart.']);
        }

        $quantity = (int) $request->validated('quantity');
        if ($quantity > $product->stock_qty) {
            return back()->withErrors([
                'cart' => "Only {$product->stock_qty} {$product->unit}(s) available in stock for {$product->product_name}.",
            ]);
        }

        $cart[$product->product_id] = $quantity;
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Cart quantity updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->product_id]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Product removed from cart.');
    }
}
