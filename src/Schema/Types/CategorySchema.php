<?php

declare(strict_types=1);

namespace Heaventree\Seo\Schema\Types;

use Heaventree\Seo\Contracts\SchemaType;

/**
 * schema.org CollectionPage, for a category/listing page. Optionally
 * wraps an ItemList of the category's own items (products, posts, menu
 * entries, whatever the host app passes in as 'items' -- each a
 * [name, url] pair) so search engines see the listing's contents
 * without crawling the page itself.
 */
class CategorySchema implements SchemaType
{
    public function build(array $data): ?array
    {
        $name = $data['name'] ?? null;
        if (! $name) {
            return null;
        }

        $out = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
        ];

        if (! empty($data['description'])) {
            $out['description'] = $data['description'];
        }
        if (! empty($data['url'])) {
            $out['url'] = $data['url'];
        }

        if (! empty($data['items']) && is_array($data['items'])) {
            $out['mainEntity'] = [
                '@type' => 'ItemList',
                'itemListElement' => array_values(array_map(
                    fn (array $item, int $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => $item['name'] ?? '',
                        'url' => $item['url'] ?? null,
                    ],
                    $data['items'],
                    array_keys($data['items'])
                )),
            ];
        }

        return $out;
    }

    public function fields(): array
    {
        return [
            ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'url', 'label' => 'URL', 'type' => 'text'],
        ];
    }
}
