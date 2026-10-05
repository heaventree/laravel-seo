<?php

declare(strict_types=1);

namespace Heaventree\Seo\Contracts;

/**
 * One structured-data (schema.org) builder. Registered in
 * config('heaventree-seo.schema_types') keyed by the value stored in
 * seo_meta.schema_type; build() receives that row's seo_meta.schema_data
 * (the free-form JSON column) and must return a JSON-LD-ready array
 * (including @context/@type) or null to emit nothing.
 */
interface SchemaType
{
    /**
     * @param  array<string, mixed>  $data  seo_meta.schema_data for this record.
     * @return array<string, mixed>|null
     */
    public function build(array $data): ?array;

    /**
     * Field definitions for the admin Schema screen's form -- a flat list
     * of [key, label, type] so the dashboard can render the right input
     * per schema type without hardcoding every type's shape.
     *
     * @return array<int, array{key: string, label: string, type: string}>
     */
    public function fields(): array;
}
