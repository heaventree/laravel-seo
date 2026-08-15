<?php

declare(strict_types=1);

namespace Heaventree\Seo\Contracts;

use Heaventree\Seo\SeoData;

/**
 * Implemented by models that can derive SEO values from their own
 * attributes without a stored row — a product falling back to its name and
 * short description, for example.
 *
 * Sits above stored values in the resolution chain is *not* the intent:
 * anything explicitly saved should win over a computed default. See
 * SeoManager::resolve() for the exact ordering.
 */
interface ProvidesSeoData
{
    public function toSeoData(): SeoData;
}
