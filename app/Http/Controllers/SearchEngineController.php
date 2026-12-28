<?php

namespace App\Http\Controllers;

use App\Services\PublicSite;
use Illuminate\Http\Response;

class SearchEngineController extends Controller
{
    public function __construct(private readonly PublicSite $site) {}

    public function robots(): Response
    {
        return $this->file($this->site->robots(), 'text/plain');
    }

    public function sitemap(): Response
    {
        abort_unless($this->site->indexable(), 404);

        return $this->file($this->site->sitemap(), 'application/xml');
    }

    public function llms(): Response
    {
        abort_unless($this->site->indexable(), 404);

        return $this->file($this->site->llms(), 'text/plain');
    }

    private function file(string $content, string $type): Response
    {
        return response($content, 200, ['Content-Type' => $type.'; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
