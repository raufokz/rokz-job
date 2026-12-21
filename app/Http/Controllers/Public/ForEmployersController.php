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
                'a' => __('Each company can have :count open jobs at a time for free. Need more? Contact us.', ['count' => (int) config('rokz.jobs.free_open_jobs')]),
            ],
            [
                'q' => __('How long until my job is live?'),
                'a' => __('Right away. Once your email is confirmed, a job goes live the moment you submit it. If our automatic checks spot a possible scam or a duplicate, a moderator looks at it first.'),
            ],
            [
                'q' => __('How long does a job stay open?'),
                'a' => __('A job stays live for :days days after it is approved. You can close it earlier from your dashboard.', ['days' => (int) config('rokz.jobs.lifetime_days')]),
            ],
            [
                'q' => __('What does a verified company get?'),
                'a' => __('A Verified badge on every job, a higher place in search results, and listing in Google job search. Use an email on your company website\'s domain to be verified automatically.'),
            ],
            [
                'q' => __('How do you keep out scams?'),
                'a' => __('Every job is checked automatically for signs of scams and duplicates, and anyone can report a job. Companies that break the rules are suspended.'),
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
