<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        if (app()->isProduction()) {
            // Private areas also send noindex; this keeps crawlers from spending time there.
            array_push($lines, 'Disallow: /candidate', 'Disallow: /employer', 'Disallow: /admin', 'Disallow: /livewire');
            if (is_file((string) config('rokz.seo.sitemap_path'))) {
                $lines[] = 'Sitemap: '.url('sitemap.xml');
            }
        } else {
            // Staging and local copies must never be indexed.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
