<?php

namespace App\Http\Controllers;

use App\Enums\RemoteType;
use App\Enums\SalaryPeriod;
use App\Models\City;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Local-only component gallery. Every value here is an in-memory sample for
 * checking layout; nothing is saved and the route 404s outside `local`.
 */
class StyleGuideController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless(app()->environment('local'), 404);

        $sampleJob = new Job([
            'title' => 'Sample job title for layout checks',
            'slug' => 'sample-job',
            'remote_type' => RemoteType::HYBRID,
            'salary_min' => 150000,
            'salary_max' => 250000,
            'salary_currency' => 'PKR',
            'salary_period' => SalaryPeriod::MONTH,
            'published_at' => now()->subDays(2),
        ]);
        $sampleJob->setRelation('company', new Company(['name' => 'Sample company']));
        $sampleJob->setRelation('city', new City(['name' => 'Lahore']));
        $sampleJob->setRelation('jobType', new JobType(['name' => 'Full-time']));

        $paginator = new LengthAwarePaginator(
            items: [],
            total: 120,
            perPage: 10,
            currentPage: max(1, (int) $request->query('page', 4)),
            options: ['path' => $request->url()],
        );

        return view('style-guide', [
            'sampleJob' => $sampleJob,
            'paginator' => $paginator,
        ]);
    }
}
