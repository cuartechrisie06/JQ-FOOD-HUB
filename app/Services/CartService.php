<?php

namespace App\Services;

class CartService
{
    /**
     * Normalize raw session cart data (both legacy [product_id => qty] and structured option lines).
     *
     * @return array<string, array{key: string, product_id: int, quantity: int, price_option: ?string, variant_option: ?string}>
     */
    public static function normalize(mixed $rawCart): array
    {
        if (! is_array($rawCart)) {
            return [];
        }

        $normalized = [];
        foreach ($rawCart as $key => $entry) {
            if (is_array($entry)) {
                $productId = (int) ($entry['product_id'] ?? 0);
                $quantity = (int) ($entry['quantity'] ?? 0);
                $priceOption = isset($entry['price_option']) && trim((string) $entry['price_option']) !== ''
                    ? trim((string) $entry['price_option'])
                    : null;
                $variantOption = isset($entry['variant_option']) && trim((string) $entry['variant_option']) !== ''
                    ? trim((string) $entry['variant_option'])
                    : null;
            } else {
                $productId = (int) $key;
                $quantity = (int) $entry;
                $priceOption = null;
                $variantOption = null;
            }

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $lineKey = self::makeKey($productId, $priceOption, $variantOption);
            if (isset($normalized[$lineKey])) {
                $normalized[$lineKey]['quantity'] = min(999, $normalized[$lineKey]['quantity'] + $quantity);
            } else {
                $normalized[$lineKey] = [
                    'key' => $lineKey,
                    'product_id' => $productId,
                    'quantity' => min(999, $quantity),
                    'price_option' => $priceOption,
                    'variant_option' => $variantOption,
                ];
            }
        }

        return $normalized;
    }

    public static function makeKey(int $productId, ?string $priceOption = null, ?string $variantOption = null): string
    {
        $priceOption = $priceOption !== null && trim($priceOption) !== '' ? trim($priceOption) : null;
        $variantOption = $variantOption !== null && trim($variantOption) !== '' ? trim($variantOption) : null;

        if ($priceOption === null && $variantOption === null) {
            return (string) $productId;
        }

        return $productId.':'.substr(sha1(json_encode([$variantOption, $priceOption])), 0, 12);
    }

    /**
     * Convert normalized cart back into a compact session payload.
     *
     * @param  array<string, array{key: string, product_id: int, quantity: int, price_option: ?string, variant_option: ?string}>  $normalizedCart
     * @return array<string|int, mixed>
     */
    public static function toSession(array $normalizedCart): array
    {
        $payload = [];
        foreach ($normalizedCart as $line) {
            if ($line['price_option'] === null && $line['variant_option'] === null) {
                $payload[$line['product_id']] = $line['quantity'];
            } else {
                $payload[$line['key']] = [
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'price_option' => $line['price_option'],
                    'variant_option' => $line['variant_option'],
                ];
            }
        }

        return $payload;
    }

    public static function count(mixed $rawCart): int
    {
        $total = 0;
        foreach (self::normalize($rawCart) as $line) {
            $total += $line['quantity'];
        }

        return $total;
    }

    /**
     * @param  array<string, array{key: string, product_id: int, quantity: int, price_option: ?string, variant_option: ?string}>  $normalizedCart
     */
    public static function productTotalQuantity(array $normalizedCart, int $productId, ?string $excludeKey = null): int
    {
        $total = 0;
        foreach ($normalizedCart as $key => $line) {
            if ($line['product_id'] === $productId && $key !== $excludeKey) {
                $total += $line['quantity'];
            }
        }

        return $total;
    }
}
