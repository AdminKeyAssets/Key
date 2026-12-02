<?php

namespace App\Utilities;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicUploads
{
    private const DIRECTORY = 'uploads';

    private const IGNORED_TABLES = [
        'audits', 'migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'failed_jobs', 'password_resets', 'password_reset_tokens', 'personal_access_tokens',
    ];

    private const TEXT_TYPES = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'json'];

    private array $pending = [];

    private ?array $columns = null;

    // Keeps the original name for display; the random part stops same-second uploads overwriting each other
    public function fileName(UploadedFile $file): string
    {
        return time() . '_' . Str::random(6) . '_' . str_replace(['/', '\\', "\0"], '_', $file->getClientOriginalName());
    }

    // Deleted after the response, and only if no record links to it any more: some files are shared, e.g. project icons
    public function discard(?string $url): void
    {
        $path = $this->diskPath($url);

        if ($path === null) {
            return;
        }

        if ($this->pending === []) {
            app()->terminating(fn () => $this->flush());
        }

        $this->pending[$path] = true;
    }

    public function flush(): void
    {
        $paths = array_keys($this->pending);
        $this->pending = [];

        foreach ($paths as $path) {
            if (! $this->isReferenced(basename($path))) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public function diskPath(?string $url): ?string
    {
        if (! $url || ! preg_match('#/storage/' . self::DIRECTORY . '/((?:news/)?([^/?\#]+))$#', $url, $m) || in_array($m[2], ['.', '..'], true)) {
            return null;
        }

        return self::DIRECTORY . '/' . $m[1];
    }

    public function isReferenced(string $fileName): bool
    {
        $patterns = array_map(
            fn ($form) => '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $form) . '%',
            $this->storedForms($fileName),
        );

        foreach ($this->columns() as [$table, $column]) {
            $linked = DB::table($table)->where(function ($query) use ($column, $patterns) {
                foreach ($patterns as $pattern) {
                    $query->orWhere($column, 'like', $pattern);
                }
            })->exists();

            if ($linked) {
                return true;
            }
        }

        return false;
    }

    // Every stored value mentioning the uploads folder; all live links do (checked on prod), bare file names would not match
    public function linkedContent(): string
    {
        $values = [];

        foreach ($this->columns() as [$table, $column]) {
            foreach (DB::table($table)->where($column, 'like', '%' . self::DIRECTORY . '%')->pluck($column) as $value) {
                $values[] = $value;
            }
        }

        return implode("\n", $values);
    }

    public function isLinkedIn(string $linkedContent, string $fileName): bool
    {
        foreach ($this->storedForms($fileName) as $form) {
            if (str_contains($linkedContent, $form)) {
                return true;
            }
        }

        return false;
    }

    // A name may be stored as typed, URL-encoded, JSON-escaped (e.g. Georgian names) or HTML-escaped (CKEditor)
    private function storedForms(string $fileName): array
    {
        $escaped = htmlspecialchars($fileName, ENT_QUOTES | ENT_SUBSTITUTE);
        $json = json_encode($fileName, JSON_INVALID_UTF8_SUBSTITUTE);

        // Empty forms would match every row, so they are dropped
        return array_values(array_unique(array_filter([
            $fileName, rawurlencode($fileName), $json === false ? '' : substr($json, 1, -1),
            $escaped, str_replace('&#039;', '&#39;', $escaped), htmlspecialchars($fileName, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5),
        ], fn ($form) => $form !== '')));
    }

    public function directory(): string
    {
        return self::DIRECTORY;
    }

    private function columns(): array
    {
        return $this->columns ??= collect(Schema::getTableListing(schemaQualified: false))
            ->diff(self::IGNORED_TABLES)
            ->flatMap(fn ($table) => collect(Schema::getColumns($table))
                ->filter(fn ($column) => in_array($column['type_name'], self::TEXT_TYPES, true))
                ->map(fn ($column) => [$table, $column['name']]))
            ->values()
            ->all();
    }
}
