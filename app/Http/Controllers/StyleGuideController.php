<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Http\Request;

class StyleGuideController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! app()->environment('local')) {
            abort(404);
        }

        $dummyJob = new Job([
            'title' => 'Senior Full Stack Developer (Laravel & Livewire)',
            'slug' => 'senior-full-stack-developer-laravel-livewire',
            'is_remote' => true,
            'salary_min' => 250000,
            'salary_max' => 400000,
            'salary_currency' => 'PKR',
            'salary_period' => \App\Enums\SalaryPeriod::MONTH,
            'published_at' => now()->subDays(2),
        ]);

        return view('style-guide', [
            'dummyJob' => $dummyJob,
        ]);
    }
}
