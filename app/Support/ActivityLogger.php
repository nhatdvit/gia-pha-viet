<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /** Trường không bao giờ được ghi vào nhật ký. */
    private const SENSITIVE = ['password', 'remember_token', 'token', 'token_hash', 'password_confirmation'];

    public static function log(
        string $event,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?int $userId = null,
    ): ActivityLog {
        $request = request();

        return ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'old_values' => $old ? self::scrub($old) : null,
            'new_values' => $new ? self::scrub($new) : null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    private static function scrub(array $values): array
    {
        return array_diff_key($values, array_flip(self::SENSITIVE));
    }
}
