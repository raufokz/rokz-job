<?php

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Testing and local only.
 *
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'owner_id' => User::factory()->employer(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'trust_tier' => CompanyTrustTier::TIER_0,
            'status' => CompanyStatus::APPROVED,
        ];
    }

    /** Attach the owner as staff, as registration does. */
    public function configure(): static
    {
        return $this->afterCreating(function (Company $company): void {
            $company->users()->attach($company->owner_id, ['role' => 'owner', 'joined_at' => now()]);
        });
    }
}
