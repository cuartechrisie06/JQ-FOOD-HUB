<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::with('category')->orderBy('product_name')->paginate(20),
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->prepareProductPayload($request);
        $data['created_at'] = now();

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        unset($data['image']);
        Product::create($data);

        return redirect()->route('admin.menu.index', ['tab' => 'lumpia'])->with('status', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->prepareProductPayload($request);

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        unset($data['image']);
        $product->update($data);

        return redirect()->route('admin.menu.index', ['tab' => 'lumpia'])->with('status', 'Product updated.');
    }

    private function prepareProductPayload(ProductRequest $request): array
    {
        $data = $request->validated();
        $data['is_available'] = $request->boolean('is_available');

        $rawPriceOptions = $data['price_options'] ?? [];
        $priceOptions = [];
        foreach ($rawPriceOptions as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $label = trim((string) ($entry['label'] ?? ''));
            $price = $entry['price'] ?? null;
            if ($label !== '' && is_numeric($price)) {
                $priceOptions[] = [
                    'label' => $label,
                    'price' => round((float) $price, 2),
                ];
            }
        }
        $data['price_options'] = $priceOptions !== [] ? $priceOptions : null;

        if ($priceOptions !== []) {
            $data['unit'] = substr($priceOptions[0]['label'], 0, 20);
            $data['unit_price'] = $priceOptions[0]['price'];
        }

        $variantsText = trim((string) ($data['variant_options_text'] ?? ''));
        $variants = [];
        if ($variantsText !== '') {
            foreach (explode(',', $variantsText) as $part) {
                $choice = trim($part);
                if ($choice !== '' && ! in_array($choice, $variants, true)) {
                    $variants[] = substr($choice, 0, 50);
                }
            }
        }
        $data['variant_options'] = $variants !== [] ? $variants : null;

        unset($data['variant_options_text']);

        return $data;
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->with(
                'error',
                "Cannot delete \"{$product->product_name}\" because it is linked to existing orders. Deactivate it instead to hide it from customers."
            );
        }

        $name = $product->product_name;
        $imagePath = $product->image_path;

        try {
            $product->delete();
        } catch (QueryException) {
            return back()->with(
                'error',
                "Cannot delete \"{$name}\" because it is linked to existing orders. Deactivate it instead to hide it from customers."
            );
        }

        if ($imagePath && ! str_starts_with($imagePath, 'http://') && ! str_starts_with($imagePath, 'https://')) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('status', "Product \"{$name}\" deleted.");
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_available' => ! $product->is_available]);

        return back()->with('status', 'Product availability updated.');
    }

    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'stock_qty' => ['required', 'integer', 'min:0', 'max:99999'],
        ]);

        $product->update(['stock_qty' => (int) $validated['stock_qty']]);

        return back()->with('status', "Stock updated for {$product->product_name}.");
    }
}
