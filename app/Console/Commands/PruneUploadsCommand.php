<?php

namespace App\Console\Commands;

use App\Utilities\PublicUploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneUploadsCommand extends Command
{
    protected $signature = 'uploads:prune {--force : Delete the files instead of only listing them}';

    protected $description = 'Delete uploaded files that no record links to any more';

    public function handle(PublicUploads $uploads): int
    {
        $disk = Storage::disk('public');
        $linkedContent = $uploads->linkedContent();
        // Skip recent files: an upload may be stored a moment before its record is saved
        $cutoff = now()->subDay()->getTimestamp();

        $files = $disk->allFiles($uploads->directory());
        $orphans = collect($files)
            ->reject(fn ($path) => str_starts_with(basename($path), '.')
                || $uploads->isLinkedIn($linkedContent, basename($path))
                || $disk->lastModified($path) > $cutoff);

        $bytes = $orphans->sum(fn ($path) => $disk->size($path));
        $this->info(sprintf('%d unlinked files (%.1f MB) out of %d.', $orphans->count(), $bytes / 1048576, count($files)));

        if (! $this->option('force')) {
            $orphans->take(20)->each(fn ($path) => $this->line('  ' . $path));
            $this->comment('Dry run. Re-run with --force to delete them.');

            return self::SUCCESS;
        }

        $disk->delete($orphans->all());
        $this->info('Deleted.');

        return self::SUCCESS;
    }
}
