<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\PartialDate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberService
{
    /** Giá trị các trường này không ghi vào nhật ký (chỉ ghi là đã đổi). */
    private const REDACTED = ['phone', 'email', 'address', 'biography'];

    public function __construct(private AvatarService $avatars) {}

    public function create(User $actor, array $data, ?UploadedFile $avatar = null): Member
    {
        return DB::transaction(function () use ($actor, $data, $avatar) {
            $member = new Member($this->prepare($data));
            $member->created_by = $member->updated_by = $actor->id;
            $member->save();

            if ($avatar) {
                $member->update(['avatar_path' => $this->avatars->store($member, $avatar)]);
            }

            ActivityLogger::log('member.created', $member, [], $this->loggable($member->getAttributes()), $actor->id);

            return $member;
        });
    }

    public function update(User $actor, Member $member, array $data, ?UploadedFile $avatar = null, bool $removeAvatar = false): Member
    {
        return DB::transaction(function () use ($actor, $member, $data, $avatar, $removeAvatar) {
            $member->fill($this->prepare($data, $member));

            if ($avatar) {
                $member->avatar_path = $this->avatars->store($member, $avatar);
            } elseif ($removeAvatar && $member->avatar_path) {
                $this->avatars->delete($member);
                $member->avatar_path = null;
            }

            $member->updated_by = $actor->id;
            $changes = $member->getDirty();
            unset($changes['updated_by'], $changes['search_name']);

            if ($changes) {
                $old = array_intersect_key($member->getOriginal(), $changes);
                $member->save();
                ActivityLogger::log('member.updated', $member, $this->loggable($old), $this->loggable($changes), $actor->id);
            }

            return $member;
        });
    }

    public function delete(User $actor, Member $member): void
    {
        DB::transaction(function () use ($actor, $member) {
            User::query()->where('member_id', $member->id)->update(['member_id' => null]);
            $member->delete();
            ActivityLogger::log('member.deleted', $member, ['full_name' => $member->full_name], [], $actor->id);
        });
    }

    public function linkUser(User $actor, Member $member, User $user): void
    {
        if (User::query()->where('member_id', $member->id)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Hồ sơ này đã liên kết với một tài khoản.']);
        }

        $user->forceFill(['member_id' => $member->id])->save();
        ActivityLogger::log('member.user_linked', $member, [], ['user' => $user->contact()], $actor->id);
    }

    public function unlinkUser(User $actor, Member $member): void
    {
        $linked = User::query()->where('member_id', $member->id)->first();
        if (! $linked) {
            return;
        }

        $linked->forceFill(['member_id' => null])->save();
        ActivityLogger::log('member.user_unlinked', $member, ['user' => $linked->contact()], [], $actor->id);
    }

    /** Chuyển các phần ngày (ngày/tháng/năm) thành DATE + độ chính xác; làm sạch chuỗi rỗng. */
    private function prepare(array $data, ?Member $member = null): array
    {
        foreach (['birth', 'death'] as $kind) {
            if (array_key_exists($kind.'_year', $data) || array_key_exists($kind.'_month', $data) || array_key_exists($kind.'_day', $data)) {
                [$date, $precision] = PartialDate::fromParts(
                    $this->int($data[$kind.'_day'] ?? null),
                    $this->int($data[$kind.'_month'] ?? null),
                    $this->int($data[$kind.'_year'] ?? null),
                );
                $data[$kind.'_date'] = $date;
                $data[$kind.'_precision'] = $precision->value;
                unset($data[$kind.'_day'], $data[$kind.'_month'], $data[$kind.'_year']);
            }
        }

        // Không còn là "đã mất" thì xóa dữ liệu ngày mất.
        if (($data['status'] ?? $member?->status?->value) !== MemberStatus::Deceased->value && isset($data['status'])) {
            $data = array_merge($data, [
                'death_date' => null, 'death_precision' => 'unknown',
                'death_lunar_day' => null, 'death_lunar_month' => null, 'death_lunar_leap' => false,
            ]);
        }

        return array_map(fn ($v) => $v === '' ? null : $v, $data);
    }

    private function int(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }

    private function loggable(array $values): array
    {
        $values = array_diff_key($values, array_flip(['id', 'uuid', 'search_name', 'created_at', 'updated_at', 'created_by', 'updated_by', 'avatar_path']));

        return collect($values)
            ->map(fn ($v, $k) => in_array($k, self::REDACTED, true) && $v !== null ? '(đã thay đổi)' : $v)
            ->filter(fn ($v) => $v !== null)
            ->map(fn ($v) => $v instanceof \BackedEnum ? $v->value : (is_scalar($v) ? $v : (string) $v))
            ->all();
    }
}
