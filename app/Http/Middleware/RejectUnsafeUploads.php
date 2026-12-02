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
            if (! $file instanceof UploadedFile) {
                continue;
            }

            // Otherwise a file over the size limit looks like "no file sent", and controllers treat that as removing the existing one
            if (! $file->isValid()) {
                throw ValidationException::withMessages([$key => $file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE
                    ? sprintf('"%s" is too large. The maximum upload size is %s.', $file->getClientOriginalName(), ini_get('upload_max_filesize'))
                    : sprintf('"%s" could not be uploaded. Please try again.', $file->getClientOriginalName())]);
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $mimeType = $file->getMimeType();

            if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)
                || in_array($mimeType, self::EXECUTABLE_MIME_TYPES, true)
                || (in_array($mimeType, self::MARKUP_MIME_TYPES, true) && ! in_array($extension, self::MARKUP_TOLERANT_EXTENSIONS, true))) {
                throw ValidationException::withMessages([$key => sprintf('"%s" is not an allowed file type. Upload an image, PDF or office document.', $file->getClientOriginalName())]);
            }
        }

        return $next($request);
    }
}
