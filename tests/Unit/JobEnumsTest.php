<?php

use App\Enums\JobStatus;
use App\Enums\RejectionReason;

it('gives every job status a label and a badge', function (JobStatus $status) {
    expect($status->label())->toBeString()->not->toBeEmpty()
        ->and($status->badge())->toBeIn(['success', 'primary', 'warn', 'danger', 'neutral']);
})->with(JobStatus::cases());

it('lets employers edit only drafts and sent-back jobs', function () {
    $editable = array_filter(JobStatus::cases(), fn (JobStatus $s) => $s->isEditable());

    expect(array_values($editable))->toBe([JobStatus::DRAFT, JobStatus::CHANGES_REQUESTED, JobStatus::REJECTED]);
});

it('needs a written note only for the Other rejection reason', function () {
    expect(RejectionReason::OTHER->needsNote())->toBeTrue()
        ->and(RejectionReason::SPAM->needsNote())->toBeFalse()
        ->and(RejectionReason::options())->toHaveCount(7);
});
