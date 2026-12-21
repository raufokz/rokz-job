<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\SalaryGuideService;
use App\Support\Seo;
use Illuminate\View\View;

class SalaryGuideController extends Controller
{
    public function __invoke(SalaryGuideService $guide): View
    {
        $rows = $guide->rows();

        $seo = (new Seo(
            title: __('Salary guide for jobs in Pakistan'),
            description: __('Typical monthly pay in PKR by job category, worked out from live jobs on ROKZ that show their salary.'),
            canonical: route('salary-guide'),
        ))->withSchema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('Home'), 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('Salary guide'), 'item' => route('salary-guide')],
            ],
        ]);

        // A page with no figures is thin content: keep it out of the index until data backs it.
        if ($rows->isEmpty()) {
            $seo->noindex();
        }

        return view('public.salary-guide', [
            'seo' => $seo,
            'rows' => $rows,
            'minJobs' => $guide->minJobs(),
            'asOf' => now(),
        ]);
    }
}
