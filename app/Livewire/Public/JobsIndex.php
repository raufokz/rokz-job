<?php

namespace App\Livewire\Public;

use App\Enums\RemoteType;
use App\Models\City;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Services\JobSearchService;
use App\Services\LandingPageService;
use App\Services\Search\JobFilters;
use App\Support\SearchRateLimit;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** /jobs: the public job search. Thin: filters live in the URL, JobSearchService does the work. */
class JobsIndex extends Component
{
    use WithPagination;

    // URL-bound filters are untyped on purpose: a hand-edited URL (?q[]=x) must not crash the
    // page. JobFilters::fromArray() drops anything malformed and mount() writes back clean values.

    /** @var mixed */
    #[Url(except: '')]
    public $q = '';

    /** @var mixed */
    #[Url(except: '')]
    public $city = '';

    /** @var mixed */
    #[Url(except: '')]
    public $category = '';

    /** @var mixed */
    #[Url(except: '')]
    public $type = '';

    /** @var mixed */
    #[Url(except: '')]
    public $mode = '';

    /** @var mixed */
    #[Url(except: '')]
    public $level = '';

    /** @var mixed */
    #[Url(except: '')]
    public $education = '';

    /** @var mixed */
    #[Url(as: 'salary_min', except: '')]
    public $salaryMin = '';

    /** @var mixed */
    #[Url(except: '')]
    public $posted = '';

    /** @var mixed */
    #[Url(except: false)]
    public $verified = false;

    /** @var mixed */
    #[Url(as: 'with_salary', except: false)]
    public $withSalary = false;

    /** @var mixed */
    #[Url(as: 'govt', except: false)]
    public $government = false;

    /** The keyword box is only applied on submit, not on every keystroke. */
    public string $keyword = '';

    public bool $throttled = false;

    public function mount(): void
    {
        // The plain GET request is rate limited by the route; normalise what came in.
        $this->applyFilters($this->filters());
        $this->keyword = $this->q;
    }

    public function search(): void
    {
        $this->q = $this->keyword;
        $this->refreshResults();
    }

    public function updated(string $property): void
    {
        if ($property !== 'keyword') {
            $this->refreshResults();
        }
    }

    public function remove(string $filter): void
    {
        match ($filter) {
            'verified' => $this->verified = false,
            'with_salary' => $this->withSalary = false,
            'govt' => $this->government = false,
            'salary_min' => $this->salaryMin = '',
            'q' => $this->q = $this->keyword = '',
            default => in_array($filter, ['city', 'category', 'type', 'mode', 'level', 'education', 'posted'], true)
                ? $this->{$filter} = ''
                : null,
        };

        $this->refreshResults();
    }

    public function clearAll(): void
    {
        $this->applyFilters(new JobFilters);
        $this->keyword = '';
        $this->refreshResults();
    }

    public function render(JobSearchService $search): View
    {
        $filters = $this->filters();
        $jobs = $this->throttled ? null : $search->search($filters, page: $this->getPage())
            ->withPath(route('jobs.index'))
            ->appends($filters->toQuery());

        $taxonomies = $this->taxonomies();
        $seo = $this->seo($filters, $taxonomies);

        // Filter changes don't reload <head>; keep the tab title in step with the heading.
        $this->js('document.title = '.json_encode($seo->fullTitle(), JSON_HEX_TAG));

        return view('livewire.public.jobs-index', [
            'filters' => $filters,
            'jobs' => $jobs,
            'chips' => $this->chips($filters, $taxonomies),
            'heading' => $this->heading($filters, $taxonomies),
            'alertUrl' => $this->alertUrl($filters),
            ...$taxonomies,
        ])->layout('layouts.public', ['seo' => $seo]);
    }

    /** Opens the alert form with this search filled in. Guests sign in first and then land there. */
    private function alertUrl(JobFilters $filters): ?string
    {
        $offer = ! $filters->forAlert()->isEmpty() && (auth()->guest() || auth()->user()->isCandidate());

        return $offer ? route('candidate.alerts', $filters->toQuery()) : null;
    }

    private function refreshResults(): void
    {
        $this->throttled = ! SearchRateLimit::hit((string) request()->ip());

        $this->resetPage();
    }

    private function filters(): JobFilters
    {
        return JobFilters::fromArray([
            'q' => $this->q, 'city' => $this->city, 'category' => $this->category, 'type' => $this->type,
            'mode' => $this->mode, 'level' => $this->level, 'education' => $this->education,
            'salary_min' => $this->salaryMin, 'posted' => $this->posted,
            'verified' => $this->verified, 'with_salary' => $this->withSalary, 'govt' => $this->government,
        ]);
    }

    /** Writes cleaned values back, so the URL and the form never show something ignored. */
    private function applyFilters(JobFilters $f): void
    {
        $this->q = (string) $f->q;
        $this->city = (string) $f->city;
        $this->category = (string) $f->category;
        $this->type = (string) $f->type;
        $this->mode = (string) $f->mode?->value;
        $this->level = (string) $f->level;
        $this->education = (string) $f->education;
        $this->salaryMin = (string) $f->salaryMin;
        $this->posted = (string) $f->posted;
        $this->verified = $f->verified;
        $this->withSalary = $f->withSalary;
        $this->government = $f->government;
    }

    /** @return array<string, Collection<int, covariant Model>> */
    private function taxonomies(): array
    {
        $columns = ['id', 'name', 'slug'];

        return [
            'cities' => City::query()->orderBy('name')->get($columns),
            'categories' => JobCategory::query()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get($columns),
            'types' => JobType::query()->orderBy('id')->get($columns),
            'levels' => ExperienceLevel::query()->orderBy('id')->get($columns),
            'educations' => EducationLevel::query()->orderBy('id')->get($columns),
        ];
    }

    /**
     * Removable labels for the active filters.
     *
     * @param  array<string, Collection<int, covariant Model>>  $t
     * @return list<array{key: string, label: string}>
     */
    private function chips(JobFilters $f, array $t): array
    {
        $name = fn (string $list, ?string $slug) => $slug === null ? null : ($t[$list]->firstWhere('slug', $slug)?->getAttribute('name') ?? $slug);

        return array_values(array_filter([
            $f->q !== null ? ['key' => 'q', 'label' => __('“:q”', ['q' => $f->q])] : null,
            $f->city !== null ? ['key' => 'city', 'label' => $name('cities', $f->city)] : null,
            $f->category !== null ? ['key' => 'category', 'label' => $name('categories', $f->category)] : null,
            $f->type !== null ? ['key' => 'type', 'label' => $name('types', $f->type)] : null,
            $f->mode !== null ? ['key' => 'mode', 'label' => $f->mode->label()] : null,
            $f->level !== null ? ['key' => 'level', 'label' => $name('levels', $f->level)] : null,
            $f->education !== null ? ['key' => 'education', 'label' => $name('educations', $f->education)] : null,
            $f->salaryMin !== null ? ['key' => 'salary_min', 'label' => __('From PKR :amount a month', ['amount' => number_format($f->salaryMin)])] : null,
            $f->posted !== null ? ['key' => 'posted', 'label' => self::postedOptions()[$f->posted]] : null,
            $f->verified ? ['key' => 'verified', 'label' => __('Verified companies')] : null,
            $f->withSalary ? ['key' => 'with_salary', 'label' => __('Salary shown')] : null,
            $f->government ? ['key' => 'govt', 'label' => __('Government jobs')] : null,
        ]));
    }

    /** @param  array<string, Collection<int, covariant Model>>  $t */
    private function heading(JobFilters $f, array $t): string
    {
        $category = $f->category ? $t['categories']->firstWhere('slug', $f->category)?->getAttribute('name') : null;
        $city = $f->city ? $t['cities']->firstWhere('slug', $f->city)?->getAttribute('name') : null;

        return match (true) {
            $category !== null && $city !== null => __(':category jobs in :city', ['category' => $category, 'city' => $city]),
            $category !== null => __(':category jobs', ['category' => $category]),
            $city !== null => __('Jobs in :city', ['city' => $city]),
            default => __('Jobs'),
        };
    }

    /**
     * Only the unfiltered list is indexable here; category and city pages get their own URLs.
     *
     * @param  array<string, Collection<int, covariant Model>>  $t
     */
    private function seo(JobFilters $f, array $t): Seo
    {
        $page = $this->getPage();
        $seo = new Seo(
            title: $this->heading($f, $t).($page > 1 ? ' — '.__('Page :page', ['page' => $page]) : ''),
            description: __('Search live jobs from approved employers in Pakistan. Filter by city, category, job type, pay and more.'),
            canonical: route('jobs.index', array_filter(['page' => $page > 1 ? $page : null])),
        );

        if ($f->isEmpty()) {
            return $seo;
        }

        // A city or category+city search has its own indexable landing page: point there instead.
        $landing = app(LandingPageService::class)->urlFor($f);
        if ($landing !== null) {
            $seo->canonical = $landing;

            return $seo;
        }

        return $seo->noindex();
    }

    /** @return array<string, string> */
    public static function postedOptions(): array
    {
        return ['24h' => __('Last 24 hours'), '7d' => __('Last 7 days'), '30d' => __('Last 30 days')];
    }

    /** @return array<string, string> */
    public static function modeOptions(): array
    {
        return collect(RemoteType::cases())->mapWithKeys(fn (RemoteType $m) => [$m->value => $m->label()])->all();
    }
}
