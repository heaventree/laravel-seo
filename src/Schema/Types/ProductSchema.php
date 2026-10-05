<?php

declare(strict_types=1);

namespace Heaventree\Seo\Schema\Types;

use Heaventree\Seo\Contracts\SchemaType;

/**
 * schema.org Product + an Offer, with an AggregateRating only when both
 * a rating value and a review count are present -- Google's own
 * structured-data guidelines reject a rating with no backing review
 * count, so this never emits one on a partial value.
 */
class ProductSchema implements SchemaType
{
    public function build(array $data): ?array
    {
        $name = $data['name'] ?? null;
        if (! $name) {
            return null;
        }

        $out = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
        ];

        $map = [
            'description' => 'description',
            'image' => 'image',
            'sku' => 'sku',
            'gtin13' => 'gtin13',
            'brand' => null, // handled below -- needs wrapping
            'url' => 'url',
        ];
        foreach ($map as $key => $schemaKey) {
            if ($schemaKey && ! empty($data[$key])) {
                $out[$schemaKey] = $data[$key];
            }
        }

        if (! empty($data['brand'])) {
            $out['brand'] = ['@type' => 'Brand', 'name' => $data['brand']];
        }

        if (! empty($data['price'])) {
            $out['offers'] = array_filter([
                '@type' => 'Offer',
                'price' => $data['price'],
                'priceCurrency' => $data['currency'] ?? 'EUR',
                'availability' => isset($data['in_stock'])
                    ? ($data['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock')
                    : null,
                'url' => $data['url'] ?? null,
            ]);
        }

        if (! empty($data['rating_value']) && ! empty($data['rating_count'])) {
            $out['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $data['rating_value'],
                'reviewCount' => $data['rating_count'],
            ];
        }

        return $out;
    }

    public function fields(): array
    {
        return [
            ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'image', 'label' => 'Image URL', 'type' => 'text'],
            ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
            ['key' => 'gtin13', 'label' => 'GTIN-13 / barcode', 'type' => 'text'],
            ['key' => 'brand', 'label' => 'Brand', 'type' => 'text'],
            ['key' => 'url', 'label' => 'URL', 'type' => 'text'],
            ['key' => 'price', 'label' => 'Price', 'type' => 'text'],
            ['key' => 'currency', 'label' => 'Currency (ISO 4217, e.g. EUR)', 'type' => 'text'],
            ['key' => 'in_stock', 'label' => 'In stock', 'type' => 'checkbox'],
            ['key' => 'rating_value', 'label' => 'Average rating (1-5)', 'type' => 'text'],
            ['key' => 'rating_count', 'label' => 'Number of reviews', 'type' => 'text'],
        ];
    }
}
