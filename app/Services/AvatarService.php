<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AvatarService
{
    private const MAX_SIDE = 512;

    /**
     * Mã hóa lại ảnh bằng GD (loại bỏ EXIF và mọi dữ liệu nhúng), lưu vào disk private với tên ngẫu nhiên.
     */
    public function store(Member|User $owner, UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || $info[0] > 8000 || $info[1] > 8000) {
            throw ValidationException::withMessages(['avatar' => 'Ảnh không hợp lệ (chỉ JPG/PNG, tối đa 8000px).']);
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['avatar' => 'Không đọc được ảnh.']);
        }

        $source = $this->upright($source, $info[2], $file->getRealPath());
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $canvas = imagecreatetruecolor((int) round($width * $scale), (int) round($height * $scale));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);

        ob_start();
        imagejpeg($canvas, null, 85);
        $bytes = (string) ob_get_clean();

        $path = 'avatars/'.($owner instanceof Member ? $owner->uuid : 'u'.$owner->id).'-'.bin2hex(random_bytes(6)).'.jpg';
        Storage::disk('local')->put($path, $bytes);
        $this->delete($owner);

        return $path;
    }

    public function delete(Member|User $owner): void
    {
        if ($owner->avatar_path) {
            Storage::disk('local')->delete($owner->avatar_path);
        }
    }

    /** Ảnh chụp bằng điện thoại ghi hướng xoay trong EXIF; xoay lại trước khi bỏ EXIF. */
    private function upright(\GdImage $image, int $type, string $path): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match ((int) (@exif_read_data($path)['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
