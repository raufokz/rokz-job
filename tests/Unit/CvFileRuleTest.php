<?php

use App\Rules\CvFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

function cvFixture(string $name, string $bytes): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'cv');
    file_put_contents($path, $bytes);

    return new UploadedFile($path, $name, null, null, true);
}

function docxBytes(bool $word = true): string
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $zip->addFromString($word ? 'word/document.xml' : 'notes.txt', '<w:document/>');
    $zip->close();

    return (string) file_get_contents($path);
}

function cvPasses(UploadedFile $file): bool
{
    return Validator::make(['cv' => $file], ['cv' => ['required', new CvFile]])->passes();
}

it('accepts a real PDF', function () {
    expect(cvPasses(cvFixture('cv.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")))->toBeTrue();
});

it('accepts a real DOCX', function () {
    expect(cvPasses(cvFixture('cv.docx', docxBytes())))->toBeTrue();
});

it('accepts a real DOC', function () {
    expect(cvPasses(cvFixture('cv.doc', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 1024))))->toBeTrue();
})->skip(fn () => ! in_array(strtolower((string) (new finfo(FILEINFO_MIME_TYPE))->buffer("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 1024))), ['application/msword', 'application/x-ole-storage', 'application/cdfv2', 'application/vnd.ms-office'], true), 'finfo on this machine does not recognise a bare OLE header');

it('rejects a file whose content does not match its name', function (string $name, string $bytes) {
    expect(cvPasses(cvFixture($name, $bytes)))->toBeFalse();
})->with([
    'html renamed to pdf' => ['cv.pdf', '<html><script>alert(1)</script></html>'],
    'php renamed to pdf' => ['cv.pdf', '<?php echo 1;'],
    'pdf renamed to docx' => ['cv.docx', "%PDF-1.4\n%%EOF"],
    'any zip renamed to docx' => ['cv.docx', docxBytes(word: false)],
    'text renamed to doc' => ['cv.doc', 'plain text'],
]);

it('rejects other types and oversized files', function () {
    expect(cvPasses(cvFixture('cv.txt', 'plain text')))->toBeFalse()
        ->and(cvPasses(cvFixture('cv.pdf', '%PDF-1.4'.str_repeat('a', 5 * 1024 * 1024 + 1))))->toBeFalse();
});
