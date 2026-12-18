<?php

namespace App\Http\Controllers\Public;

use App\Enums\CompanySize;
use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Services\JobSearchService;
use App\Support\Seo;
use App\Support\Str;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::query()
            ->where('status', CompanyStatus::APPROVED)
            ->with(['industry:id,name', 'city:id,name'])
            // Public: lift the employer's CompanyScope inside the subquery too.
            ->withExists(['jobs as hiring' => fn (Builder $q) => $q->withoutGlobalScope(CompanyScope::class)
                ->where('status', JobStatus::APPROVED)
                ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))])
            ->orderByDesc('hiring')
            ->orderBy('name')
            ->paginate(24)
            ->withPath(route('companies.index'));

        $page = $companies->currentPage();

        return view('public.companies.index', [
            'companies' => $companies,
            'seo' => new Seo(
                title: __('Companies hiring in Pakistan').($page > 1 ? ' — '.__('Page :page', ['page' => $page]) : ''),
                description: __('Approved employers on ROKZ and the jobs they have open.'),
                canonical: route('companies.index', array_filter(['page' => $page > 1 ? $page : null])),
            ),
        ]);
    }

    public function show(Request $request, string $slug, JobSearchService $search): View
    {
        $company = Company::query()
            ->with(['industry:id,name', 'city:id,name'])
            ->where('slug', $slug)
            ->where('status', CompanyStatus::APPROVED)
            ->firstOrFail();

        $jobs = $search->forCompany($company, max(1, (int) $request->query('page', 1)));

        $seo = (new Seo(
            title: __(':company — jobs and company profile', ['company' => $company->name]),
            description: (string) $company->about,
            canonical: route('companies.show', array_filter(['slug' => $company->slug, 'page' => $jobs->currentPage() > 1 ? $jobs->currentPage() : null])),
            image: $company->logoUrl(),
        ))->withSchema(array_filter([
            '@type' => 'Organization',
            'name' => $company->name,
            'url' => route('companies.show', $company->slug),
            'logo' => $company->logoUrl(),
            'description' => Str::limitWords($company->about, 500) ?: null,
            'foundingDate' => $company->founded_year ? (string) $company->founded_year : null,
            'sameAs' => array_values(array_filter([$company->website, $company->linkedin], fn ($url) => is_string($url) && preg_match('#^https?://#i', $url) === 1)) ?: null,
        ]));

        return view('public.companies.show', [
            'seo' => $seo,
            'company' => $company,
            'jobs' => $jobs,
            'size' => CompanySize::tryFrom((string) $company->company_size)?->label(),
        ]);
    }
}
