<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class RejectUnsafeUploads
{
    private const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'jpe', 'jfif', 'png', 'gif', 'webp', 'heic', 'heif', 'avif', 'bmp', 'tif', 'tiff',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'xlsm', 'csv', 'ppt', 'pptx', 'rtf', 'txt', 'odt', 'ods', 'odp', 'djvu',
    ];

    // Detected from the content, so a script renamed to .pdf is still caught
    private const EXECUTABLE_MIME_TYPES = ['text/x-php', 'application/x-php', 'application/x-httpd-php', 'text/x-shellscript', 'application/x-sh'];

    private const MARKUP_MIME_TYPES = ['text/html', 'application/xhtml+xml', 'image/svg+xml', 'text/javascript', 'application/javascript'];

    // Bank and CRM exports are often HTML tables saved as .xls; they are downloaded, never rendered
    private const MARKUP_TOLERANT_EXTENSIONS = ['xls', 'csv', 'txt'];

    public function handle(Request $request, Closure $next)
    {
        foreach (Arr::dot($request->allFiles()) as $key => $file) {
            // Failed uploads (e.g. over the size limit) have no file to inspect; validation reports them
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $mimeType = $file->getMimeType();

            if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)
                || in_array($mimeType, self::EXECUTABLE_MIME_TYPES, true)
                || (in_array($mimeType, self::MARKUP_MIME_TYPES, true) && ! in_array($extension, self::MARKUP_TOLERANT_EXTENSIONS, true))) {
                throw ValidationException::withMessages([$key => 'This file type is not allowed. Upload an image, PDF or office document.']);
            }
        }

        return $next($request);
    }
}
