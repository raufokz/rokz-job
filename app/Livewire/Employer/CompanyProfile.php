<?php

namespace App\Livewire\Employer;

use App\Actions\Company\UpdateCompanyProfile;
use App\Actions\Company\VerifyCompanyDomain;
use App\Enums\CompanySize;
use App\Models\City;
use App\Models\Company;
use App\Models\Industry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class CompanyProfile extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $companyId = null;

    public string $name = '';

    public string $website = '';

    public ?int $industry_id = null;

    public string $company_size = '';

    public ?int $founded_year = null;

    public ?int $city_id = null;

    public string $phone = '';

    public string $linkedin = '';

    public string $about = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    public bool $attempted = false;

    public bool $saved = false;

    public function mount(): void
    {
        $company = auth()->user()->primaryCompany();

        if (! $company) {
            return;
        }

        Gate::authorize('view', $company);

        $this->companyId = $company->id;
        $this->fill([
            'name' => $company->name,
            'website' => (string) $company->website,
            'industry_id' => $company->industry_id,
            'company_size' => (string) $company->company_size,
            'founded_year' => $company->founded_year,
            'city_id' => $company->city_id,
            'phone' => (string) $company->phone,
            'linkedin' => (string) $company->linkedin,
            // Stored as purified HTML; edited as plain text with line breaks.
            'about' => trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", (string) $company->about)))),
        ]);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return UpdateCompanyProfile::rules();
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('company name'),
            'website' => __('website'),
            'industry_id' => __('industry'),
            'company_size' => __('company size'),
            'founded_year' => __('year founded'),
            'city_id' => __('city'),
            'phone' => __('phone'),
            'linkedin' => __('LinkedIn page'),
            'about' => __('about the company'),
            'logo' => __('logo'),
        ];
    }

    public function updated(string $property): void
    {
        $this->saved = false;

        if (array_key_exists($property, $this->rules())) {
            $this->validateOnly($property);
        }
    }

    public function save(UpdateCompanyProfile $update): void
    {
        $company = $this->company();
        Gate::authorize('update', $company);

        $this->attempted = true;
        $data = $this->validate();

        $update->handle($company, auth()->user(), $data, $this->logo);

        $this->reset('logo');
        $this->attempted = false;
        $this->saved = true;
    }

    private function company(): Company
    {
        return Company::query()->findOrFail($this->companyId);
    }

    public function render(VerifyCompanyDomain $verifyDomain): View
    {
        $company = $this->companyId ? $this->company() : null;

        return view('livewire.employer.company-profile', [
            'company' => $company,
            'canEdit' => $company && auth()->user()->can('update', $company),
            'domainMatches' => $company && $verifyDomain->domainsMatch(auth()->user(), $this->website ?: null),
            'industries' => Industry::query()->orderBy('name')->pluck('name', 'id'),
            'cities' => City::query()->orderBy('name')->pluck('name', 'id'),
            'sizes' => CompanySize::options(),
        ])->layout('layouts.app', ['title' => __('Company profile')]);
    }
}
