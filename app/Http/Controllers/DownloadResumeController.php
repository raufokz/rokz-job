<?php

namespace App\Http\Controllers;

use App\Actions\Resume\DownloadResume;
use App\Models\Resume;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DownloadResumeController extends Controller
{
    public function __invoke(Request $request, Resume $resume, DownloadResume $download): RedirectResponse
    {
        return redirect()->away($download->handle($resume, $request->user(), $request->ip()));
    }
}
