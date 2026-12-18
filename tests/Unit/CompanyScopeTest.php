<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_scope_isolates_employer_jobs()
    {
        $user1 = User::factory()->create();
        $company1 = Company::create(['owner_id' => $user1->id, 'name' => 'Company A', 'slug' => 'company-a']);
        $user1->companies()->attach($company1->id, ['role' => 'owner']);

        $user2 = User::factory()->create();
        $company2 = Company::create(['owner_id' => $user2->id, 'name' => 'Company B', 'slug' => 'company-b']);
        $user2->companies()->attach($company2->id, ['role' => 'owner']);

        // Create job for Company A
        Job::withoutGlobalScopes()->create([
            'company_id' => $company1->id,
            'created_by' => $user1->id,
            'title' => 'Job Company A',
            'slug' => 'job-company-a',
            'description' => 'Desc A',
            'job_category_id' => 1,
            'job_type_id' => 1,
            'experience_level_id' => 1,
            'education_level_id' => 1,
            'country_id' => 1,
            'city_id' => 1,
        ]);

        // Create job for Company B
        Job::withoutGlobalScopes()->create([
            'company_id' => $company2->id,
            'created_by' => $user2->id,
            'title' => 'Job Company B',
            'slug' => 'job-company-b',
            'description' => 'Desc B',
            'job_category_id' => 1,
            'job_type_id' => 1,
            'experience_level_id' => 1,
            'education_level_id' => 1,
            'country_id' => 1,
            'city_id' => 1,
        ]);

        // Authenticate as User 1 (Company A)
        $this->actingAs($user1);

        $jobsUser1 = Job::all();
        $this->assertCount(1, $jobsUser1);
        $this->assertEquals('Job Company A', $jobsUser1->first()->title);
    }
}
