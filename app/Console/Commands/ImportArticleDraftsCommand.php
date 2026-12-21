<?php

namespace App\Console\Commands;

use App\Actions\Content\ImportArticleDrafts;
use App\Models\User;
use Illuminate\Console\Command;

class ImportArticleDraftsCommand extends Command
{
    protected $signature = 'articles:import-drafts
        {--author= : Email of the staff member the drafts belong to}
        {--path=content/articles/drafts : Folder of Markdown files, relative to the project}';

    protected $description = 'Create draft career advice articles from Markdown files (never publishes)';

    public function handle(ImportArticleDrafts $import): int
    {
        $author = User::query()->where('email', (string) $this->option('author'))->first();
        if ($author === null || ! $author->isAdmin()) {
            $this->components->error('Pass --author with the email of a staff account.');

            return self::FAILURE;
        }

        $path = base_path((string) $this->option('path'));
        if (! is_dir($path)) {
            $this->components->error("No folder at {$path}.");

            return self::FAILURE;
        }

        $report = $import->handle($path, $author);

        foreach ($report['created'] as $file) {
            $this->components->twoColumnDetail($file, '<fg=green>draft created</>');
        }
        foreach ($report['skipped'] as $file) {
            $this->components->twoColumnDetail($file, '<fg=yellow>already exists, skipped</>');
        }
        foreach ($report['failed'] as $file => $reason) {
            $this->components->twoColumnDetail($file, "<fg=red>{$reason}</>");
        }

        $this->components->info(count($report['created']).' drafts created. Review and publish them in /admin → Career advice.');

        return $report['failed'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
