<?php

namespace App\Http\Controllers;

use App\Actions\Resume\DownloadResume;
use App\Models\Application;
use App\Models\Resume;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DownloadResumeController extends Controller
{
    public function __invoke(Request $request, Resume $resume, DownloadResume $download): RedirectResponse
    {
        // CompanyScope applies: another company's application is not found.
        $application = $request->filled('application')
            ? Application::query()->findOrFail($request->integer('application'))
            : null;

        return redirect()->away($download->handle($resume, $request->user(), $request->ip(), $application));
    }
}
