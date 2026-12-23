<?php

use App\Actions\Resume\SaveBuiltResume;
use App\Enums\ResumeTemplate;
use App\Livewire\Candidate\ResumeBuilder;
use App\Livewire\Candidate\Resumes;
use App\Models\Resume;
use App\Models\User;
use App\Services\AtsScoreService;
use App\Support\ResumeContent;
use Livewire\Livewire;

beforeEach(function () {
    $this->ats = new AtsScoreService;
    $this->strong = [
        'personal' => ['name' => 'Sana Khan', 'email' => 'sana@example.com', 'phone' => '+92 300 0000000', 'city' => 'Lahore'],
        'summary' => 'Accounts officer with five years in manufacturing, strong in month end closing, payroll, tax returns and training new staff.',
        'experience' => [
            ['title' => 'Accounts Officer', 'company' => 'Acme', 'start_month' => '2021-03', 'description' => implode("\n", [
                'Cut month end closing from 10 days to 6 by moving the whole process from paper ledgers to shared spreadsheets',
                'Prepared payroll for 220 workers every month without a single late payment during the whole period',
                'Trained new junior staff on the accounting system and wrote the guide that the whole department still uses today',
            ])],
            ['title' => 'Junior Accountant', 'company' => 'Sample', 'start_month' => '2018-06', 'end_month' => '2021-02', 'description' => 'Reconciled bank accounts every day and prepared the supporting papers that the external auditors asked for each year, then filed the monthly sales tax returns for three branches on time'],
        ],
        'education' => [['degree' => 'BCom', 'institute' => 'Example University', 'end_year' => '2018']],
        'skills' => ['Excel', 'Tally', 'Payroll', 'Bookkeeping', 'Tax returns', 'Auditing'],
    ];
    $this->score = fn (array $changes = []) => $this->ats->report(array_replace($this->strong, $changes));
});

it('adds up to 100', function () {
    expect(array_sum(AtsScoreService::MAX))->toBe(100);
    $report = ($this->score)();

    expect($this->ats->total($report))->toBe(100)
        ->and(collect($report)->pluck('fixes')->flatten()->all())->toBe([])
        ->and($this->ats->total($this->ats->report([])))->toBe(0);
});

it('takes points for one gap and says where to fix it', function (array $changes, string $category, int $points, string $code, int $step) {
    $report = ($this->score)($changes);

    expect($report[$category]['points'])->toBe($points)
        ->and($report[$category]['fixes'])->toContain($code)
        ->and(AtsScoreService::fix($code)['step'])->toBe($step);
})->with([
    'no phone' => [['personal' => ['name' => 'Sana', 'email' => 'a@b.co', 'city' => 'Lahore']], 'contact', 10, 'phone', ResumeContent::PERSONAL],
    'no summary' => [['summary' => ''], 'summary', 0, 'summary', ResumeContent::SUMMARY],
    'thin summary' => [['summary' => 'Hard worker'], 'summary', 5, 'summary_length', ResumeContent::SUMMARY],
    'no jobs or projects' => [['experience' => []], 'experience', 0, 'experience', ResumeContent::EXPERIENCE],
    'job without company' => [['experience' => [['title' => 'Clerk', 'start_month' => '2020-01', 'description' => 'Filed 20 papers']]], 'experience', 20, 'experience_details', ResumeContent::EXPERIENCE],
    'a year is not a result' => [['experience' => [['title' => 'Clerk', 'company' => 'A', 'start_month' => '2020-01', 'description' => 'Joined in 2020']]], 'impact', 7, 'numbers', ResumeContent::EXPERIENCE],
    'one result' => [['experience' => [['title' => 'Clerk', 'company' => 'A', 'start_month' => '2020-01', 'description' => 'Filed 20 papers']]], 'impact', 11, 'more_numbers', ResumeContent::EXPERIENCE],
    'no action words' => [['experience' => [['title' => 'Clerk', 'company' => 'A', 'start_month' => '2020-01', 'description' => "I was filing 20 papers\nResponsible for 3 rooms"]]], 'impact', 8, 'verbs', ResumeContent::EXPERIENCE],
    'no end year' => [['education' => [['degree' => 'BCom', 'institute' => 'X']]], 'education', 6, 'education_years', ResumeContent::EDUCATION],
    'two skills' => [['skills' => ['Excel', 'Tally']], 'skills', 0, 'skills', ResumeContent::SKILLS],
    'four skills' => [['skills' => ['Excel', 'Tally', 'Payroll', 'Tax']], 'skills', 8, 'more_skills', ResumeContent::SKILLS],
    'too long' => [['summary' => str_repeat('word ', 950)], 'length', 0, 'too_long', ResumeContent::EXPERIENCE],
]);

it('counts projects for someone new to work', function () {
    $project = ['name' => 'Shop ledger', 'description' => "Built a ledger used by 3 shops\nReduced errors by 20 percent"];

    expect(($this->score)(['experience' => [], 'projects' => [$project, $project]])['experience'])->toBe(['points' => 30, 'max' => 30, 'fixes' => []])
        ->and(($this->score)(['experience' => [], 'projects' => [$project]])['experience'])->toBe(['points' => 25, 'max' => 30, 'fixes' => ['more_projects']])
        ->and(AtsScoreService::fix('verbs', ['experience' => [], 'projects' => [$project]])['step'])->toBe(ResumeContent::EXTRAS);
});

it('saves the score, shows it with its fixes, and updates it', function () {
    $sana = User::factory()->candidate()->create();
    $cv = app(SaveBuiltResume::class)->handle($sana, null, ['skills' => []] + $this->strong, ResumeTemplate::CLASSIC);
    expect($cv->ats_score)->toBe(85);

    Livewire::actingAs($sana)->test(ResumeBuilder::class, ['resume' => $cv->id])
        ->call('goTo', ResumeContent::REVIEW)
        ->assertSee('ATS score')->assertSeeHtml('aria-valuenow="85"')->assertSee('Add at least three skills.')->assertSee('cannot promise an interview')
        ->call('goTo', ResumeContent::SKILLS)
        ->call('addSkill', 'Excel, Tally, Payroll, Tax, Audit, Writing')
        ->call('goTo', ResumeContent::REVIEW)->assertSeeHtml('aria-valuenow="100"')->assertDontSee('Add at least three skills.');

    expect($cv->fresh()->ats_score)->toBe(100);
    Livewire::actingAs($sana)->test(Resumes::class)->assertSee('ATS score 100');
});

it('gives an uploaded CV no score', function () {
    $sana = User::factory()->candidate()->create();
    Resume::factory()->create(['user_id' => $sana->id, 'file_path' => '1/a.pdf']);

    Livewire::actingAs($sana)->test(Resumes::class)->assertDontSee('ATS score');
});
