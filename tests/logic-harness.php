<?php
declare(strict_types=1);

// Minimal stand-in for Laravel's config repository so the value/render
// logic can be exercised without booting a framework.
namespace Illuminate\Contracts\Config {
    interface Repository {
        public function get($key, $default = null);
    }
}

namespace Harness {
    class FakeConfig implements \Illuminate\Contracts\Config\Repository {
        public function __construct(private array $items = []) {}
        public function get($key, $default = null) {
            $value = $this->items;
            foreach (explode('.', $key) as $segment) {
                if (!is_array($value) || !array_key_exists($segment, $value)) return $default;
                $value = $value[$segment];
            }
            return $value ?? $default;
        }
    }
}

namespace {
    require '/workspace/heaventree-laravel-seo/src/SeoData.php';
    require '/workspace/heaventree-laravel-seo/src/Support/TitleTemplate.php';
    require '/workspace/heaventree-laravel-seo/src/Renderers/ArrayRenderer.php';
    require '/workspace/heaventree-laravel-seo/src/Renderers/HtmlRenderer.php';

    use Heaventree\Seo\SeoData;
    use Heaventree\Seo\Renderers\ArrayRenderer;
    use Heaventree\Seo\Renderers\HtmlRenderer;
    use Harness\FakeConfig;

    $pass = 0; $fail = 0;
    function check(string $label, $actual, $expected) {
        global $pass, $fail;
        if ($actual === $expected) { $pass++; echo "  PASS  $label\n"; }
        else { $fail++; echo "  FAIL  $label\n        expected: " . var_export($expected, true) . "\n        actual:   " . var_export($actual, true) . "\n"; }
    }

    $config = new FakeConfig(['heaventree-seo' => [
        'site_name' => 'FADÓ Jewellery',
        'separator' => '—',
        'defaults' => [
            'title_template' => '%%title%% %%sep%% %%sitename%%',
            'og_type' => 'website',
            'twitter_card' => 'summary_large_image',
        ],
    ]]);

    echo "\n== resolution chain (mergeMissing) ==\n";
    // Record supplies a title only; template + global fill the rest.
    $record   = SeoData::make(['title' => 'Claddagh Ring']);
    $template = SeoData::make(['og_type' => 'product', 'description' => 'Type default desc']);
    $global   = SeoData::make(['og_type' => 'website', 'og_image' => '/default.jpg', 'title_template' => '%%title%% %%sep%% %%sitename%%']);

    $resolved = (clone $record)->mergeMissing($template)->mergeMissing($global);
    check('record title wins',            $resolved->title,       'Claddagh Ring');
    check('template desc inherited',      $resolved->description, 'Type default desc');
    check('template og_type beats global', $resolved->og_type,    'product');
    check('global og_image inherited',    $resolved->og_image,    '/default.jpg');

    echo "\n== explicit false must not be overwritten ==\n";
    $r = SeoData::make(['noindex' => false])->mergeMissing(SeoData::make(['noindex' => true]));
    check('explicit false survives merge', $r->noindex, false);

    echo "\n== social fallbacks ==\n";
    $s = SeoData::make(['title' => 'T', 'description' => 'D', 'og_image' => '/i.jpg'])->withSocialFallbacks();
    check('og_title from title',           $s->og_title,             'T');
    check('twitter_title from og_title',   $s->twitter_title,        'T');
    check('twitter_desc from og_desc',     $s->twitter_description,  'D');
    check('twitter_image from og_image',   $s->twitter_image,        '/i.jpg');

    $s2 = SeoData::make(['title' => 'T', 'og_title' => 'OG override'])->withSocialFallbacks();
    check('explicit og_title respected',   $s2->og_title,      'OG override');
    check('twitter follows og override',   $s2->twitter_title, 'OG override');

    echo "\n== schema accumulates, not overwrites ==\n";
    $a = SeoData::make(['schema' => ['@type' => 'Product']]);
    $b = SeoData::make(['schema' => [['@type' => 'Organization']]]);
    $merged = (clone $a)->mergeMissing($b);
    check('two schema blocks kept', count($merged->schema), 2);
    check('single assoc block wrapped', $merged->schema[0]['@type'], 'Product');

    echo "\n== title template ==\n";
    $out = (new ArrayRenderer($config))->render(
        SeoData::make(['title' => 'Claddagh Ring', 'title_template' => '%%title%% %%sep%% %%sitename%%'])->withSocialFallbacks()
    );
    check('template expands', $out['title'], 'Claddagh Ring — FADÓ Jewellery');

    // The dangling-separator case: sitename token resolving to empty.
    $bare = new FakeConfig(['heaventree-seo' => ['separator' => '|', 'site_name' => null, 'defaults' => []]]);
    $out2 = (new ArrayRenderer($bare))->render(
        SeoData::make(['title' => 'Only Title', 'title_template' => '%%title%% %%sep%% %%sitename%%'])
    );
    check('trailing separator tidied', $out2['title'], 'Only Title');

    echo "\n== robots ==\n";
    check('default robots', (new ArrayRenderer($config))->render(SeoData::make(['title' => 'x']))['robots'], 'index, follow');
    check('noindex robots', (new ArrayRenderer($config))->render(SeoData::make(['title' => 'x', 'noindex' => true, 'nofollow' => true]))['robots'], 'noindex, nofollow');

    echo "\n== html render ==\n";
    $html = (new HtmlRenderer($config))->render(
        SeoData::make([
            'title' => 'Claddagh Ring',
            'title_template' => '%%title%% %%sep%% %%sitename%%',
            'description' => 'A ring & "quoted" <thing>',
            'canonical' => 'https://example.test/ring',
            'schema' => ['@type' => 'Product', 'name' => 'Claddagh'],
        ])->withSocialFallbacks()
    );
    check('title tag',        str_contains($html, '<title>Claddagh Ring — FADÓ Jewellery</title>'), true);
    check('description escaped', str_contains($html, 'A ring &amp; &quot;quoted&quot; &lt;thing&gt;'), true);
    check('canonical link',   str_contains($html, '<link rel="canonical" href="https://example.test/ring">'), true);
    check('og:site_name snake_case', str_contains($html, 'property="og:site_name"'), true);
    check('twitter meta',     str_contains($html, 'name="twitter:card"'), true);
    check('ld+json block',    str_contains($html, '<script type="application/ld+json">'), true);

    echo "\n== headless array shape ==\n";
    $arr = (new ArrayRenderer($config))->render(SeoData::make(['title' => 'X', 'og_image' => '/a.jpg'])->withSocialFallbacks());
    check('openGraph key present', isset($arr['openGraph']['image']), true);
    check('twitter card default',  $arr['twitter']['card'], 'summary_large_image');
    check('empty values stripped', array_key_exists('description', $arr['openGraph']), false);

    echo "\n" . str_repeat('-', 40) . "\n";
    echo "PASS: $pass   FAIL: $fail\n";
    exit($fail > 0 ? 1 : 0);
}
