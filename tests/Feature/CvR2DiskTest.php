<?php

use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\RequestInterface;

/** The production CV disk, without a network: the requests it would send to R2 are caught here. */
beforeEach(function () {
    config([
        'filesystems.disks.cvs-r2.key' => 'test-key',
        'filesystems.disks.cvs-r2.secret' => 'test-secret',
        'filesystems.disks.cvs-r2.bucket' => 'cvs',
        'filesystems.disks.cvs-r2.endpoint' => 'https://r2.test',
    ]);
    Storage::forgetDisk('cvs-r2');
});

it('signs private links that expire', function () {
    $url = Storage::disk('cvs-r2')->temporaryUrl('1/a.pdf', now()->addMinutes(5));

    expect($url)->toStartWith('https://r2.test/cvs/1/a.pdf?')
        ->toContain('X-Amz-Signature=')
        ->toMatch('/X-Amz-Expires=(299|300)\b/');
});

it('uploads privately and without the checksum R2 does not support', function () {
    $sent = null;
    $disk = Storage::disk('cvs-r2');
    $disk->getClient()->getHandlerList()->setHandler(function (CommandInterface $command, RequestInterface $request) use (&$sent) {
        $sent = $request;

        return Create::promiseFor(new Result);
    });

    $disk->put('1/a.pdf', '%PDF-1.4');

    expect($sent->getMethod())->toBe('PUT')
        ->and((string) $sent->getUri())->toStartWith('https://r2.test/cvs/1/a.pdf')
        ->and($sent->hasHeader('x-amz-checksum-crc32'))->toBeFalse()
        ->and($sent->hasHeader('x-amz-sdk-checksum-algorithm'))->toBeFalse()
        ->and($sent->getHeaderLine('x-amz-acl'))->not->toContain('public');
});
