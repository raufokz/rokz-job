<?php

use App\Actions\Company\VerifyCompanyDomain;
use App\Enums\CompanyTrustTier;
use App\Livewire\Employer\CompanyProfile;
use App\Models\City;
use App\Models\Company;
use App\Models\Industry;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
});

function ownerWithEmail(string $email, bool $verified = true): array
{
    $owner = User::factory()->employer()->state([
        'email' => $email,
        'email_verified_at' => $verified ? now() : null,
    ])->create()->assignRole('employer');

    $company = Company::factory()->create(['owner_id' => $owner->id]);

    return [$owner, $company];
}

function validProfile(array $overrides = []): array
{
    return array_merge([
        'name' => 'Acme Software',
        'website' => '',
        'industry_id' => Industry::factory()->create()->id,
        'company_size' => '11-50',
        'city_id' => City::factory()->create()->id,
        'about' => str_repeat('We build payroll software for small shops. ', 3),
    ], $overrides);
}

function submitProfile(array $fields)
{
    $component = Livewire::test(CompanyProfile::class);

    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    return $component->call('save');
}

it('lets the owner save the profile and cleans the about text', function () {
    [$owner, $company] = ownerWithEmail('owner@acme.test');
    $this->actingAs($owner);

    submitProfile(validProfile(['about' => str_repeat('Hello <script>alert(1)</script> team. ', 4)]))
        ->assertHasNoErrors()
        ->assertSet('saved', true);

    $company->refresh();
    expect($company->name)->toBe('Acme Software')
        ->and($company->about)->not->toContain('<script')
        ->and($company->country_id)->toBe(City::find($company->city_id)->country_id);
});

it('shows the four problems when required fields are missing', function () {
    [$owner] = ownerWithEmail('owner@acme.test');
    $this->actingAs($owner);

    submitProfile(['name' => '', 'about' => 'short'])
        ->assertHasErrors(['name', 'industry_id', 'company_size', 'city_id', 'about']);
});

it('forbids a recruiter from saving the company profile', function () {
    [, $company] = ownerWithEmail('owner@acme.test');
    $recruiter = User::factory()->employer()->create()->assignRole('employer');
    $company->users()->attach($recruiter->id, ['role' => 'recruiter', 'joined_at' => now()]);
    $this->actingAs($recruiter);

    submitProfile(validProfile())->assertForbidden();
});

it('stores the logo re-encoded as webp on the public logo disk', function () {
    [$owner, $company] = ownerWithEmail('owner@acme.test');
    $this->actingAs($owner);

    submitProfile(validProfile(['logo' => UploadedFile::fake()->image('logo.png', 800, 800)]))->assertHasNoErrors();

    $path = $company->refresh()->logo;
    expect($path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($path);
});

it('rejects a file that only pretends to be an image', function () {
    [$owner] = ownerWithEmail('owner@acme.test');
    $this->actingAs($owner);

    $fake = UploadedFile::fake()->createWithContent('logo.png', '<?php echo "not an image";');

    submitProfile(validProfile(['logo' => $fake]))->assertHasErrors('logo');
});

it('verifies the domain when the work email matches the website', function () {
    [$owner, $company] = ownerWithEmail('hr@acme.test');
    $this->actingAs($owner);

    submitProfile(validProfile(['website' => 'https://www.acme.test']))->assertHasNoErrors();

    $company->refresh();
    expect($company->trust_tier)->toBe(CompanyTrustTier::TIER_1)
        ->and($company->is_verified)->toBeTrue()
        ->and($company->verification_method)->toBe('domain');
});

it('removes domain verification when the website changes to another domain', function () {
    [$owner, $company] = ownerWithEmail('hr@acme.test');
    $this->actingAs($owner);

    submitProfile(validProfile(['website' => 'https://acme.test']));
    submitProfile(validProfile(['website' => 'https://someone-else.test']));

    expect($company->refresh()->trust_tier)->toBe(CompanyTrustTier::TIER_0);
});

it('never verifies a domain from a free mail provider or an unverified email', function (string $email, bool $verified, string $website) {
    $owner = User::factory()->employer()->make(['email' => $email, 'email_verified_at' => $verified ? now() : null]);

    expect(app(VerifyCompanyDomain::class)->domainsMatch($owner, $website))->toBeFalse();
})->with([
    'gmail' => ['boss@gmail.com', true, 'https://gmail.com'],
    'unverified email' => ['hr@acme.test', false, 'https://acme.test'],
    'different domain' => ['hr@acme.test', true, 'https://acme-jobs.test'],
    'no website' => ['hr@acme.test', true, ''],
]);

it('matches subdomains in either direction', function (string $email, string $website) {
    $owner = User::factory()->employer()->make(['email' => $email, 'email_verified_at' => now()]);

    expect(app(VerifyCompanyDomain::class)->domainsMatch($owner, $website))->toBeTrue();
})->with([
    ['hr@acme.test', 'https://careers.acme.test'],
    ['hr@mail.acme.test', 'https://acme.test'],
]);

it('never touches a tier given by a moderator', function () {
    [$owner, $company] = ownerWithEmail('hr@acme.test');
    $company->forceFill(['trust_tier' => CompanyTrustTier::TIER_2])->save();
    $this->actingAs($owner);

    submitProfile(validProfile(['website' => 'https://other.test']));

    expect($company->refresh()->trust_tier)->toBe(CompanyTrustTier::TIER_2);
});

it('renders the company page for the owner', function () {
    [$owner] = ownerWithEmail('owner@acme.test');

    $this->actingAs($owner)->get('/employer/company')
        ->assertOk()
        ->assertSee(__('Company profile'))
        ->assertSee(__('Save company profile'));
});
