<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $primaryKey = 'order_item_id';

    public $timestamps = false;

    protected $fillable = ['order_id', 'product_id', 'package_id', 'selected_options', 'quantity', 'unit_price', 'subtotal'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function getDisplayNameAttribute(): string
    {
        $base = $this->product->product_name ?? $this->foodPackage->package_name ?? 'Item unavailable';

        return $this->selected_options
            ? "{$base} ({$this->selected_options})"
            : $base;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function foodPackage(): BelongsTo
    {
        return $this->belongsTo(FoodPackage::class, 'package_id', 'package_id');
    }
}
