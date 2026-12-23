<?php

namespace App\Http\Controllers\Public;

use App\Actions\Resume\RenderResumePdf;
use App\Enums\ResumeTemplate;
use App\Http\Controllers\Controller;
use App\Services\AtsScoreService;
use App\Support\ResumeContent;
use App\Support\Seo;
use Illuminate\View\View;

/** Spec §11 public pages about the CV builder. Each describes only what the builder does today. */
class CvPagesController extends Controller
{
    public function builder(): View
    {
        $faqs = [
            ['q' => __('Is the CV builder really free?'), 'a' => __('Yes. Building, editing and downloading your CV as a PDF costs nothing, and the PDF has no watermark. You need a free ROKZ account so your CV is saved.')],
            ['q' => __('What is an ATS-friendly CV?'), 'a' => __('Many companies read CVs with software called an applicant tracking system, or ATS. It copes best with plain text in one column under clear headings. Our templates have no photos, tables or text inside pictures.')],
            ['q' => __('How many CVs can I make?'), 'a' => __('You can keep up to :count CVs, built or uploaded, so you can have a different one for each kind of job.', ['count' => (int) config('rokz.cvs.max_per_candidate')])],
            ['q' => __('Can I use my CV outside ROKZ?'), 'a' => __('Yes. Download the PDF and send it anywhere. On ROKZ you can also apply to jobs with it directly.')],
            ['q' => __('Who can see my CV?'), 'a' => __('Only you, until you send it with a job application. Then the company you applied to can open the copy you sent. CVs are never public and never appear on Google.')],
            ['q' => __('Can I write my CV in Urdu?'), 'a' => __('Not yet. The builder prints English text only for now.')],
        ];

        return view('public.cv.builder', [
            'faqs' => $faqs,
            'steps' => ResumeContent::steps(),
            'seo' => (new Seo(
                title: __('Free CV maker: build an ATS-friendly CV'),
                description: __('Make a CV online for free and download it as a PDF. Eight short steps, three ATS-friendly templates, a score with fixes, and no watermark.'),
                canonical: route('cv.builder'),
            ))->withFaqs($faqs),
        ]);
    }

    public function templates(): View
    {
        $faqs = [
            ['q' => __('Which CV format should I choose?'), 'a' => __('All three hold the same content in the same order, so pick the look that suits the job. Classic is the most formal, Modern suits most offices, and Compact helps when your CV runs long.')],
            ['q' => __('Can I change the template later?'), 'a' => __('Yes, at any time and without typing anything again.')],
            ['q' => __('Why is there no photo or two-column design?'), 'a' => __('Screening software can miss or mix up text in columns, tables and pictures. One column of plain text is the safer choice.')],
            ['q' => __('Are the templates free?'), 'a' => __('Yes, all of them, including the PDF download.')],
        ];

        return view('public.cv.templates', [
            'faqs' => $faqs,
            'templates' => array_map(fn (ResumeTemplate $template) => [
                'template' => $template,
                'preview' => RenderResumePdf::html($this->example(), $template, screen: true),
            ], ResumeTemplate::cases()),
            'seo' => (new Seo(
                title: __('Free CV templates and CV formats, ready for ATS'),
                description: __('Three free CV templates in a simple, ATS-friendly format: Classic, Modern and Compact. Preview each one, fill in your details and download a PDF.'),
                canonical: route('cv.templates'),
            ))->withFaqs($faqs),
        ]);
    }

    public function checker(): View
    {
        $faqs = [
            ['q' => __('Can I upload my CV and get a score?'), 'a' => __('Not yet. The checker scores CVs built with the free ROKZ CV builder. You can still upload a PDF or Word CV and apply to jobs with it.')],
            ['q' => __('What is a good ATS score?'), 'a' => __('On ROKZ, 80 or more is strong and 60 or more is good with room to improve. Other checkers use other rules, so their numbers will differ.')],
            ['q' => __('Does a high score mean I will get an interview?'), 'a' => __('No. The score shows whether your CV is complete and easy to read. Employers decide on your skills and experience, and each company sets its own rules.')],
            ['q' => __('Do you use AI to score my CV?'), 'a' => __('No. The score comes from fixed rules, listed on this page, so the same CV always gets the same score.')],
            ['q' => __('Does it compare my CV with a job ad?'), 'a' => __('No. Read the ad yourself and use its words in your CV wherever they are true for you.')],
        ];

        return view('public.cv.checker', [
            'faqs' => $faqs,
            // One tip per category, in the words the builder itself uses.
            'checks' => array_map(fn (string $category, string $code) => [
                'label' => AtsScoreService::label($category),
                'points' => AtsScoreService::MAX[$category],
                'tip' => AtsScoreService::fix($code)['text'],
            ], array_keys(self::TIPS), self::TIPS),
            'seo' => (new Seo(
                title: __('Free ATS resume checker with fixes'),
                description: __('Build your CV on ROKZ and get a free ATS score out of 100. See what each part is worth, what is missing and how to fix it in one tap.'),
                canonical: route('cv.checker'),
            ))->withFaqs($faqs),
        ]);
    }

    private const TIPS = [
        'contact' => 'phone',
        'summary' => 'summary_length',
        'experience' => 'experience_details',
        'impact' => 'numbers',
        'education' => 'education_years',
        'skills' => 'more_skills',
        'length' => 'too_long',
    ];

    /**
     * What the previews show. Placeholders on purpose: it must never read as a real person.
     *
     * @return array<string, mixed>
     */
    private function example(): array
    {
        return [
            'personal' => ['name' => __('Your Name'), 'headline' => __('Accounts Officer'), 'email' => 'you@example.com', 'phone' => '+92 300 0000000', 'city' => __('Your city')],
            'summary' => __('Two or three lines about your role, your experience and your strongest skill.'),
            'experience' => [
                ['title' => __('Accounts Officer'), 'company' => __('Company name'), 'start_month' => '2023-03', 'description' => __('Start each line with an action word, such as Prepared or Reduced')."\n".__('Say how many, how much or how fast')],
                ['title' => __('Junior Accountant'), 'company' => __('Earlier company'), 'start_month' => '2020-06', 'end_month' => '2023-02', 'description' => __('One line for each achievement')],
            ],
            'education' => [['degree' => __('BCom'), 'institute' => __('Your university'), 'start_year' => '2016', 'end_year' => '2020']],
            'skills' => [__('Bookkeeping'), __('Payroll'), __('Microsoft Excel')],
            'languages' => [['name' => 'Urdu', 'level' => 'native'], ['name' => 'English', 'level' => 'fluent']],
        ];
    }
}
