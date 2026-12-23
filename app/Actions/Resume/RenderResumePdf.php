<?php

namespace App\Actions\Resume;

use App\Enums\ResumeTemplate;
use App\Models\Resume;
use App\Support\ResumeContent;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Turns a built CV into a PDF with real, selectable text. Kept until the CV changes. */
class RenderResumePdf
{
    /** @return string the PDF's path on the private CV disk */
    public function handle(Resume $resume): string
    {
        $disk = Storage::disk((string) config('rokz.cvs.disk'));

        return DB::transaction(function () use ($resume, $disk) {
            // An edit waits here, so a PDF never outlives the content it was made from.
            $locked = Resume::withTrashed()->lockForUpdate()->findOrFail($resume->id);
            if ($locked->rendered_pdf_path !== null && $disk->exists($locked->rendered_pdf_path)) {
                return $locked->rendered_pdf_path;
            }
            if (! $locked->isReady()) {
                throw ValidationException::withMessages(['content' => __('This CV is not finished yet.')]);
            }

            $path = $locked->user_id.'/built/'.Str::uuid().'.pdf';
            $disk->put($path, $this->pdf(self::html($locked->content, $locked->template_key)));
            $locked->forceFill(['rendered_pdf_path' => $path, 'last_rendered_at' => now()])->save();

            return $path;
        });
    }

    /** @param  array<array-key, mixed>|null  $content */
    public static function html(?array $content, ResumeTemplate $template, bool $screen = false): string
    {
        return view('pdf.cv', [
            'cv' => ResumeContent::printable($content),
            'template' => $template->value,
            'colors' => config('rokz.cvs.pdf_colors'),
            'screen' => $screen,
        ])->render();
    }

    private function pdf(string $html): string
    {
        $fonts = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($fonts);

        return Pdf::setOption([
            'isPhpEnabled' => false,
            'isRemoteEnabled' => false,
            'isJavascriptEnabled' => false,
            // Only the letters used are embedded, so the file stays small.
            'isFontSubsettingEnabled' => true,
            'fontDir' => $fonts,
            'fontCache' => $fonts,
        ])->loadHTML($html, 'UTF-8')->setPaper('a4')->output();
    }
}
