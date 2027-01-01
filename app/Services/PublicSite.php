<?php

namespace App\Services;

use App\Enums\LegalKind;

/**
 * What search engines and link previews may know: the start page and the legal pages.
 * Addresses come from APP_URL, never from the request, so a forged host name cannot get into them.
 */
class PublicSite
{
    private const FEATURES = ['meals', 'shopping', 'costs'];

    public function __construct(
        private readonly LegalPages $legal,
        private readonly Registration $registration,
    ) {}

    /**
     * Legal notice and privacy policy: the generated page, or the operator's own address
     *
     * @return array<string, string> label => address
     */
    public function legalLinks(): array
    {
        $links = [
            LegalKind::Imprint->label() => (string) config('app.legal_notice_url'),
            LegalKind::Privacy->label() => (string) config('app.privacy_url'),
        ];

        foreach ($this->legal->published() as $page) {
            $links[$page->kind->label()] = $this->url('/'.$page->kind->value);
        }

        return array_filter($links, fn (string $url) => preg_match('~^https?://[^\s]+$~i', $url) === 1);
    }

    /** @return list<array{question: string, answer: string}> */
    public function questions(): array
    {
        $items = array_values((array) __('start.faq.items'));
        $access = ['question' => __('start.faq.access.question'), 'answer' => __('start.faq.access.'.$this->registration->mode()->value)];

        return [...array_slice($items, 0, 2), $access, ...array_slice($items, 2)];
    }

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
                [
                    '@type' => 'FAQPage',
                    '@id' => $this->url('/#faq'),
                    'url' => $this->url(),
                    'inLanguage' => app()->getLocale(),
                    'isPartOf' => ['@id' => $this->url('/#website')],
                    'mainEntity' => array_map(fn (array $item) => [
                        '@type' => 'Question',
                        'name' => $item['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                    ], $this->questions()),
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
        $entries = ['<url><loc>'.$this->xml($this->url()).'</loc></url>'];

        foreach ($this->legal->published() as $page) {
            $entries[] = '<url><loc>'.$this->xml($this->url('/'.$page->kind->value)).'</loc><lastmod>'.$page->updated_at->toAtomString().'</lastmod></url>';
        }

        return implode("\n", [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ...array_map(fn (string $entry) => '    '.$entry, $entries),
            '</urlset>',
            '',
        ]);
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
            '## '.__('start.faq.title'),
            '',
            ...array_map(fn (array $item) => '- **'.$item['question'].'** '.$item['answer'], $this->questions()),
            '',
            '## '.__('seo.llms.pages'),
            '',
            '- ['.__('seo.llms.start').']('.$this->url().'): '.__('seo.llms.start_text'),
            '',
            __('seo.llms.private'),
            '',
        ]);
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES);
    }

    private function feature(string $feature): string
    {
        return __("start.features.$feature.title").': '.__("start.features.$feature.text");
    }
}
