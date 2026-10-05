<?php

declare(strict_types=1);

namespace Heaventree\Seo\Schema;

use Heaventree\Seo\Contracts\SchemaType;

class SchemaRegistry
{
    public static function types(): array
    {
        return config('heaventree-seo.schema_types', []);
    }

    public static function resolve(?string $type): ?SchemaType
    {
        $class = $type ? (self::types()[$type] ?? null) : null;

        return $class ? app($class) : null;
    }

    /**
     * Builds the final JSON-LD array for a stored schema_type/schema_data
     * pair, or null when the type is unregistered or the data is
     * insufficient to build anything (each SchemaType's own build()
     * decides that -- this never fabricates a fallback).
     */
    public static function build(?string $type, array $data): ?array
    {
        return self::resolve($type)?->build($data);
    }
}
