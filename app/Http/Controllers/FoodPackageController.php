<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoodPackageRequest;
use App\Models\FoodPackage;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FoodPackageController extends Controller
{
    public function index(): View
    {
        return view('admin.packages.index', [
            'packages' => FoodPackage::with('items')->orderBy('package_name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create');
    }

    public function store(FoodPackageRequest $request): RedirectResponse
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['is_available'] = $request->boolean('is_available');

            if ($request->hasFile('image')) {
                $data['image_path'] = $request->file('image')->store('packages', 'public');
            }

            unset($data['image'], $data['items']);
            $package = FoodPackage::create($data);
            $this->syncItems($package, $request->validated('items', []));

            return redirect()->route('admin.menu.index', ['tab' => $this->menuTabFor($package)])->with('status', 'Food package created.');
        });
    }

    public function edit(FoodPackage $package): View
    {
        $package->load('items');

        return view('admin.packages.edit', compact('package'));
    }

    public function update(FoodPackageRequest $request, FoodPackage $package): RedirectResponse
    {
        return DB::transaction(function () use ($request, $package) {
            $data = $request->validated();
            $data['is_available'] = $request->boolean('is_available');

            if ($request->hasFile('image')) {
                if ($package->image_path) {
                    Storage::disk('public')->delete($package->image_path);
                }
                $data['image_path'] = $request->file('image')->store('packages', 'public');
            }

            unset($data['image'], $data['items']);
            $package->update($data);
            $this->syncItems($package, $request->validated('items', []));

            return redirect()->route('admin.menu.index', ['tab' => $this->menuTabFor($package)])->with('status', 'Food package updated.');
        });
    }

    public function destroy(FoodPackage $package): RedirectResponse
    {
        if ($package->orderItems()->exists() || $package->bookings()->exists()) {
            return back()->with(
                'error',
                "Cannot delete \"{$package->package_name}\" because it is linked to existing orders or catering bookings. Deactivate it instead to hide it from customers."
            );
        }

        $name = $package->package_name;
        $imagePath = $package->image_path;

        try {
            $package->delete();
        } catch (QueryException) {
            return back()->with(
                'error',
                "Cannot delete \"{$name}\" because it is linked to existing orders or catering bookings. Deactivate it instead to hide it from customers."
            );
        }

        if ($imagePath && ! str_starts_with($imagePath, 'http://') && ! str_starts_with($imagePath, 'https://')) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('status', "Food package \"{$name}\" deleted.");
    }

    public function toggle(FoodPackage $package): RedirectResponse
    {
        $package->update(['is_available' => ! $package->is_available]);

        return back()->with('status', 'Food package availability updated.');
    }

    private function menuTabFor(FoodPackage $package): string
    {
        return match ($package->package_group) {
            'Budget Meals' => 'budget',
            'Snacks' => 'snacks',
            'Buffet Meals' => 'buffet',
            default => 'packages',
        };
    }

    private function syncItems(FoodPackage $package, array $items): void
    {
        $package->items()->delete();

        foreach ($items as $item) {
            if (empty($item['item_description']) || empty($item['quantity'])) {
                continue;
            }

            $package->items()->create([
                'item_description' => $item['item_description'],
                'quantity' => $item['quantity'],
            ]);
        }
    }
}
