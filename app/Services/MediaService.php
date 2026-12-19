<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Lưu file tải lên vào disk private: tên do hệ thống sinh, loại file xác định theo nội dung thật. */
class MediaService
{
    /** phần mở rộng => MIME thật được phép */
    public const ALLOWED = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    public const MAX_KB = 20480;

    public function store(UploadedFile $file, User $by): Media
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ext = $this->extensionFor($mime);
        abort_if($ext === null, 422, 'Định dạng tệp không được phép.');

        $uuid = (string) Str::uuid();
        $path = 'files/'.now()->format('Y')."/{$uuid}.{$ext}";
        Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

        return Media::create([
            'uuid' => $uuid, 'path' => $path, 'mime' => $mime, 'size' => $file->getSize(),
            'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', str_replace(['/', '\\'], '', $file->getClientOriginalName())), 180, ''),
            'sha256' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => $by->id,
        ]);
    }

    private function extensionFor(string $mime): ?string
    {
        foreach (self::ALLOWED as $ext => $mimes) {
            if (in_array($mime, $mimes, true) && $ext !== 'jpeg') {
                return $ext;
            }
        }

        return null;
    }
}
