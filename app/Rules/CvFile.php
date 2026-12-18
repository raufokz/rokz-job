<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * A CV upload: PDF, DOC or DOCX, at most rokz.cvs.max_kb, and the file's real
 * content must match its extension. The name is never trusted on its own.
 */
class CvFile implements ValidationRule
{
    /** Sniffed MIME types accepted for each extension. */
    private const SNIFFED = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/cdfv2', 'application/vnd.ms-office'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail(__('The CV could not be uploaded. Try again.'));

            return;
        }

        if ($value->getSize() > (int) config('rokz.cvs.max_kb') * 1024) {
            $fail(__('The CV must be 5 MB or smaller.'));

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());
        if (! array_key_exists($extension, self::SNIFFED)) {
            $fail(__('Upload a PDF or Word file (.pdf, .doc or .docx).'));

            return;
        }

        $path = $value->getRealPath();
        $sniffed = $path ? strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path)) : '';

        if (! in_array($sniffed, self::SNIFFED[$extension], true) || ! $this->contentMatches($extension, (string) $path)) {
            $fail(__('This file is not a real :type file. Export your CV again and upload that.', ['type' => strtoupper($extension)]));
        }
    }

    private function contentMatches(string $extension, string $path): bool
    {
        $head = (string) file_get_contents($path, false, null, 0, 8);

        return match ($extension) {
            'pdf' => str_starts_with($head, '%PDF-'),
            // OLE2 compound file signature.
            'doc' => str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"),
            // A zip is not enough: a Word document has word/document.xml inside.
            'docx' => $this->isWordZip($path),
            default => false,
        };
    }

    private function isWordZip(string $path): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }
        $isWord = $zip->locateName('word/document.xml') !== false;
        $zip->close();

        return $isWord;
    }
}
