<?php

namespace App\Services;

/**
 * What search engines and link previews may know: only the start page.
 * Addresses come from APP_URL, never from the request, so a forged host name cannot get into them.
 */
class PublicSite
{
    private const FEATURES = ['meals', 'shopping', 'costs'];

    public function indexable(): bool
    {
        return (bool) config('app.search_indexing');
    }

    public function url(string $path = '/'): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }

    /** Only facts that hold for every installation: no operator, no ratings */
    public function structuredData(): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $this->url('/#website'),
                    'url' => $this->url(),
                    'name' => config('app.name'),
                    'description' => __('seo.description'),
                    'inLanguage' => app()->getLocale(),
                ],
                [
                    '@type' => 'WebApplication',
                    '@id' => $this->url('/#app'),
                    'url' => $this->url(),
                    'name' => config('app.name'),
                    'description' => __('seo.description'),
                    'image' => $this->url('/og-image.png'),
                    'inLanguage' => app()->getLocale(),
                    'applicationCategory' => 'TravelApplication',
                    'operatingSystem' => __('seo.operating_system'),
                    'browserRequirements' => __('seo.browser_requirements'),
                    'isAccessibleForFree' => true,
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
                    'featureList' => array_map(fn (string $feature) => $this->feature($feature), self::FEATURES),
                    'isPartOf' => ['@id' => $this->url('/#website')],
                ],
            ],
        ];

        // JSON_HEX_TAG keeps a "</script>" in APP_NAME from ending the block
        return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function robots(): string
    {
        // Private pages carry "noindex". Crawlers have to be able to read them to see it, so nothing is disallowed here.
        $lines = ['User-agent: *', 'Disallow:'];

        if ($this->indexable()) {
            array_push($lines, '', 'Sitemap: '.$this->url('/sitemap.xml'));
        }

        return implode("\n", $lines)."\n";
    }

    public function sitemap(): string
    {
        $url = htmlspecialchars($this->url(), ENT_XML1 | ENT_QUOTES);

        return <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
                <url><loc>{$url}</loc></url>
            </urlset>

            XML;
    }

    public function llms(): string
    {
        return implode("\n", [
            '# '.config('app.name'),
            '',
            '> '.__('seo.description'),
            '',
            __('seo.llms.intro'),
            '',
            '## '.__('seo.llms.features'),
            '',
            ...array_map(fn (string $feature) => '- '.$this->feature($feature), self::FEATURES),
            '',
            '## '.__('seo.llms.pages'),
            '',
            '- ['.__('seo.llms.start').']('.$this->url().'): '.__('seo.llms.start_text'),
            '',
            __('seo.llms.private'),
            '',
        ]);
    }

    private function feature(string $feature): string
    {
        return __("start.features.$feature.title").': '.__("start.features.$feature.text");
    }
}
