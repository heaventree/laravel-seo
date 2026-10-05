<?php

declare(strict_types=1);

namespace Heaventree\Seo\Schema\Types;

use Heaventree\Seo\Contracts\SchemaType;

/**
 * Generalized from the first real migration (a restaurant site)'s
 * one-off Restaurant-only builder: any schema.org LocalBusiness subtype
 * (Restaurant, BarOrPub, Store, MedicalBusiness, ProfessionalService,
 * ...), same field shape, a 'type' value picking the @type.
 *
 * Nothing is invented -- a field with no stored value is simply omitted
 * from the JSON-LD, never defaulted to a placeholder.
 */
class LocalBusinessSchema implements SchemaType
{
    public const HOURS_PATTERN = '/^(Mo|Tu|We|Th|Fr|Sa|Su)(-(Mo|Tu|We|Th|Fr|Sa|Su))?(,(Mo|Tu|We|Th|Fr|Sa|Su)(-(Mo|Tu|We|Th|Fr|Sa|Su))?)* ([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-4]):[0-5]\d$/';

    public function build(array $data): ?array
    {
        $name = $data['name'] ?? null;
        if (! $name) {
            return null;
        }

        $out = [
            '@context' => 'https://schema.org',
            '@type' => $data['type'] ?? 'LocalBusiness',
            'name' => $name,
        ];

        $map = [
            'description' => 'description',
            'telephone' => 'telephone',
            'email' => 'email',
            'url' => 'url',
            'image' => 'image',
            'price_range' => 'priceRange',
            'menu_url' => 'menu',
        ];
        foreach ($map as $key => $schemaKey) {
            if (! empty($data[$key])) {
                $out[$schemaKey] = $data[$key];
            }
        }

        if (! empty($data['cuisine'])) {
            $out['servesCuisine'] = $data['cuisine'];
        }

        if (! empty($data['street']) || ! empty($data['city'])) {
            $out['address'] = array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $data['street'] ?? null,
                'addressLocality' => $data['city'] ?? null,
                'addressRegion' => $data['region'] ?? null,
                'postalCode' => $data['postcode'] ?? null,
                'addressCountry' => $data['country'] ?? null,
            ]);
        }

        if (! empty($data['lat']) && ! empty($data['lng'])) {
            $out['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => $data['lat'],
                'longitude' => $data['lng'],
            ];
        }

        if (! empty($data['hours']) && is_array($data['hours'])) {
            $valid = array_values(array_filter($data['hours'], fn ($h) => preg_match(self::HOURS_PATTERN, (string) $h)));
            if ($valid) {
                $out['openingHours'] = $valid;
            }
        }

        if (array_key_exists('reservations', $data)) {
            $out['acceptsReservations'] = (bool) $data['reservations'];
        }

        return $out;
    }

    public function fields(): array
    {
        return [
            ['key' => 'type', 'label' => 'Business type', 'type' => 'text'],
            ['key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ['key' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['key' => 'telephone', 'label' => 'Phone', 'type' => 'text'],
            ['key' => 'email', 'label' => 'Email', 'type' => 'text'],
            ['key' => 'url', 'label' => 'URL', 'type' => 'text'],
            ['key' => 'image', 'label' => 'Image URL', 'type' => 'text'],
            ['key' => 'price_range', 'label' => 'Price range (e.g. $$)', 'type' => 'text'],
            ['key' => 'cuisine', 'label' => 'Cuisine', 'type' => 'text'],
            ['key' => 'menu_url', 'label' => 'Menu URL', 'type' => 'text'],
            ['key' => 'street', 'label' => 'Street address', 'type' => 'text'],
            ['key' => 'city', 'label' => 'City', 'type' => 'text'],
            ['key' => 'region', 'label' => 'Region', 'type' => 'text'],
            ['key' => 'postcode', 'label' => 'Postcode', 'type' => 'text'],
            ['key' => 'country', 'label' => 'Country', 'type' => 'text'],
            ['key' => 'lat', 'label' => 'Latitude', 'type' => 'text'],
            ['key' => 'lng', 'label' => 'Longitude', 'type' => 'text'],
            ['key' => 'hours', 'label' => 'Opening hours (one per line, e.g. Mo-Fr 09:00-17:00)', 'type' => 'lines'],
            ['key' => 'reservations', 'label' => 'Accepts reservations', 'type' => 'checkbox'],
        ];
    }
}
