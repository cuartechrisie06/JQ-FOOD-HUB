<?php

namespace App\Models;

use App\Models\Concerns\HasImageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasImageUrl;

    protected $primaryKey = 'product_id';

    public $timestamps = false;

    protected $fillable = [
        'category_id', 'product_name', 'description', 'unit', 'unit_price',
        'price_options', 'variant_options',
        'stock_qty', 'lead_time_days', 'image_path', 'is_available', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'price_options' => 'array',
            'variant_options' => 'array',
            'is_available' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Normalized list of pack/size price options: [['label' => string, 'price' => float], ...].
     *
     * @return array<int, array{label: string, price: float}>
     */
    public function normalizedPriceOptions(): array
    {
        $raw = $this->price_options;
        if (! is_array($raw)) {
            return [];
        }

        $options = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $label = trim((string) ($entry['label'] ?? ''));
            $price = $entry['price'] ?? null;
            if ($label === '' || ! is_numeric($price) || (float) $price < 0) {
                continue;
            }
            $options[] = [
                'label' => $label,
                'price' => round((float) $price, 2),
            ];
        }

        return $options;
    }

    /**
     * Normalized list of selectable variant/flavor strings (e.g. ['Chicken', 'Pork']).
     *
     * @return array<int, string>
     */
    public function normalizedVariantOptions(): array
    {
        $raw = $this->variant_options;
        if (! is_array($raw)) {
            return [];
        }

        $variants = [];
        foreach ($raw as $value) {
            $trimmed = trim((string) $value);
            if ($trimmed !== '' && ! in_array($trimmed, $variants, true)) {
                $variants[] = $trimmed;
            }
        }

        return $variants;
    }

    public function hasPriceOptions(): bool
    {
        return count($this->normalizedPriceOptions()) > 0;
    }

    public function hasVariantOptions(): bool
    {
        return count($this->normalizedVariantOptions()) > 0;
    }

    /**
     * @return array{label: string, price: float}|null
     */
    public function findPriceOption(?string $label): ?array
    {
        if ($label === null || trim($label) === '') {
            return null;
        }

        foreach ($this->normalizedPriceOptions() as $option) {
            if ($option['label'] === $label) {
                return $option;
            }
        }

        return null;
    }

    public function resolveUnitPrice(?string $priceOption = null): float
    {
        $matched = $this->findPriceOption($priceOption);
        if ($matched !== null) {
            return $matched['price'];
        }

        $options = $this->normalizedPriceOptions();
        if ($options !== []) {
            return $options[0]['price'];
        }

        return (float) $this->unit_price;
    }

    public function resolveUnitLabel(?string $priceOption = null): string
    {
        $matched = $this->findPriceOption($priceOption);
        if ($matched !== null) {
            return $matched['label'];
        }

        $options = $this->normalizedPriceOptions();
        if ($options !== []) {
            return $options[0]['label'];
        }

        return (string) $this->unit;
    }

    public function formatSelectedOptions(?string $variantOption = null, ?string $priceOption = null): ?string
    {
        $parts = [];
        if ($variantOption !== null && trim($variantOption) !== '') {
            $parts[] = trim($variantOption);
        }
        if ($priceOption !== null && trim($priceOption) !== '') {
            $parts[] = trim($priceOption);
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id', 'product_id');
    }
}
