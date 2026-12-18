<?php

use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('lists approved companies only, hiring ones first', function () {
    $quiet = Company::factory()->create(['name' => 'Aardvark Quiet Co']);
    $hiring = Company::factory()->create(['name' => 'Zebra Hiring Co']);
    Job::factory()->approved()->create(['company_id' => $hiring->id, 'expires_at' => now()->addWeek()]);
    Company::factory()->create(['name' => 'Pending Co', 'status' => CompanyStatus::PENDING]);
    Company::factory()->create(['name' => 'Suspended Co', 'status' => CompanyStatus::SUSPENDED]);

    $this->get('/companies')
        ->assertOk()
        ->assertSeeInOrder(['Zebra Hiring Co', __('Hiring now'), 'Aardvark Quiet Co'])
        ->assertDontSee('Pending Co')
        ->assertDontSee('Suspended Co');
});

it('shows an empty state when no company is approved', function () {
    $this->get('/companies')->assertOk()->assertSee(__('No companies yet'));
});

it('shows a company with its live jobs only, even to another employer', function () {
    $company = Company::factory()->create(['name' => 'Acme Payments', 'about' => '<p>We build payments.</p>']);
    Job::factory()->approved()->create(['company_id' => $company->id, 'title' => 'Open Role', 'expires_at' => now()->addWeek()]);
    Job::factory()->create(['company_id' => $company->id, 'title' => 'Draft Role']);
    Job::factory()->create(['company_id' => $company->id, 'title' => 'Closed Role', 'status' => JobStatus::CLOSED]);

    $this->actingAs(User::factory()->employer()->create())
        ->get('/companies/'.$company->slug)
        ->assertOk()
        ->assertSee('<h1 class="text-2xl sm:text-3xl font-bold text-ink break-words">Acme Payments</h1>', false)
        ->assertSee('<p>We build payments.</p>', false)
        ->assertSee('Open Role')
        ->assertDontSee('Draft Role')
        ->assertDontSee('Closed Role');
});

it('describes the company as an Organization', function () {
    $company = Company::factory()->create(['name' => 'Acme Payments', 'website' => 'https://acme.example', 'founded_year' => 2015]);

    preg_match('/<script type="application\/ld\+json">(.+?)<\/script>/s', $this->get('/companies/'.$company->slug)->getContent(), $m);
    $schema = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

    expect($schema)->toMatchArray(['@type' => 'Organization', 'name' => 'Acme Payments', 'foundingDate' => '2015', 'sameAs' => ['https://acme.example']]);
});

it('has an empty state for a company with no open jobs', function () {
    $company = Company::factory()->create(['name' => 'Quiet Co']);

    $this->get('/companies/'.$company->slug)->assertOk()->assertSee(__(':company has no open jobs right now', ['company' => 'Quiet Co']));
});

it('does not show companies that are not approved', function (CompanyStatus $status) {
    $this->get('/companies/'.Company::factory()->create(['status' => $status])->slug)->assertNotFound();
})->with([CompanyStatus::PENDING, CompanyStatus::REJECTED, CompanyStatus::SUSPENDED]);

it('never links a non-web website', function () {
    $company = Company::factory()->create();
    DB::table('companies')->where('id', $company->id)->update(['website' => 'javascript:alert(1)']);

    $this->get('/companies/'.$company->slug)->assertOk()->assertDontSee('javascript:alert', false);
});

it('runs a fixed number of queries for the company list', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/companies')->assertOk();

        return count(DB::getQueryLog());
    };

    Company::factory()->count(2)->create();
    $few = $count();
    Company::factory()->count(10)->create();

    expect($count())->toBe($few);
});
