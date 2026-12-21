<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Illuminate\View\View;

/** Spec §11 public page /for-employers. Describes only what the employer side does today. */
class ForEmployersController extends Controller
{
    public function __invoke(): View
    {
        $faqs = [
            [
                'q' => __('Does it cost anything to post a job?'),
                'a' => __('No. Posting a job on ROKZ is free.'),
            ],
            [
                'q' => __('How long until my job is live?'),
                'a' => __('Our moderators review every new job before it goes live. Jobs from verified companies go live without waiting for review.'),
            ],
            [
                'q' => __('How long does a job stay open?'),
                'a' => __('A job stays live for :days days after it is approved. You can close it earlier from your dashboard.', ['days' => (int) config('rokz.jobs.lifetime_days')]),
            ],
            [
                'q' => __('How many jobs can I post?'),
                'a' => __('Each company can submit up to :count jobs a day.', ['count' => (int) config('rokz.jobs.posts_per_company_per_day')]),
            ],
            [
                'q' => __('Why do you review jobs?'),
                'a' => __('Candidates trust ROKZ because every listing comes from a real employer. Review keeps out scams and duplicate posts.'),
            ],
        ];

        $seo = (new Seo(
            title: __('Post jobs free and hire in Pakistan'),
            description: __('Post a job for free on ROKZ. Create a company page, publish jobs that show in Google job search, and reach candidates across Pakistan.'),
            canonical: route('for-employers'),
        ))->withSchema([
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faqs),
        ]);

        return view('public.for-employers', ['seo' => $seo, 'faqs' => $faqs]);
    }
}
