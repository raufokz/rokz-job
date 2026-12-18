<?php

namespace App\Support;

use App\Enums\RemoteType;
use App\Models\Job;

/** schema.org JobPosting for a live job (Google for Jobs). Expects the detail relations loaded. */
final class JobPostingSchema
{
    private const EMPLOYMENT_TYPES = [
        'full-time' => 'FULL_TIME',
        'part-time' => 'PART_TIME',
        'contract' => 'CONTRACTOR',
        'freelance' => 'CONTRACTOR',
        'internship' => 'INTERN',
        'temporary' => 'TEMPORARY',
    ];

    private const UNITS = ['hour' => 'HOUR', 'day' => 'DAY', 'month' => 'MONTH', 'year' => 'YEAR'];

    /** @return array<string, mixed> */
    public static function for(Job $job): array
    {
        $company = $job->company;
        $country = $job->country->iso2 ?? $job->city->country->iso2 ?? 'PK';

        $schema = [
            '@type' => 'JobPosting',
            'title' => $job->title,
            'description' => self::description($job),
            'identifier' => ['@type' => 'PropertyValue', 'name' => $company?->name, 'value' => (string) $job->id],
            'datePosted' => $job->published_at?->toIso8601String(),
            'validThrough' => $job->expires_at?->toIso8601String(),
            'employmentType' => self::EMPLOYMENT_TYPES[$job->jobType->slug ?? ''] ?? 'OTHER',
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $company?->name,
                'sameAs' => $company?->website,
                'logo' => $company?->logoUrl(),
            ]),
            'directApply' => false,
            'url' => route('jobs.show', $job->slug),
        ];

        if ($job->city !== null) {
            $schema['jobLocation'] = [
                '@type' => 'Place',
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => $job->city->name, 'addressCountry' => $country],
            ];
        }

        if ($job->remote_type === RemoteType::REMOTE) {
            $schema['jobLocationType'] = 'TELECOMMUTE';
            $schema['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => $country];
        }

        if ($job->salaryLabel() !== null) {
            $schema['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => $job->salary_currency,
                'value' => array_filter([
                    '@type' => 'QuantitativeValue',
                    'minValue' => (float) $job->salary_min,
                    'maxValue' => $job->salary_max !== null ? (float) $job->salary_max : null,
                    'unitText' => self::UNITS[$job->salary_period->value],
                ], fn ($v) => $v !== null),
            ];
        }

        return array_filter($schema, fn ($v) => $v !== null);
    }

    /** The purified sections with their headings; Google accepts basic HTML here. */
    private static function description(Job $job): string
    {
        $parts = [(string) $job->description];

        foreach (['responsibilities' => __('Responsibilities'), 'requirements' => __('Requirements'), 'benefits' => __('Benefits')] as $field => $heading) {
            if ($job->{$field}) {
                $parts[] = '<h3>'.e($heading).'</h3>'.$job->{$field};
            }
        }

        return implode("\n", $parts);
    }
}
