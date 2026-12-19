<?php

namespace App\Services;

use App\Enums\ChildRelation;
use App\Enums\FamilyKind;
use App\Enums\Gender;
use App\Models\Family;
use App\Models\FamilyChild;
use App\Models\Member;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Quan hệ gia đình: vợ/chồng (families) và con (family_children).
 * Lỗi chặn → ValidationException (khóa 'relation'); nghi vấn không chặn → danh sách cảnh báo trả về.
 */
class GenealogyService
{
    public function __construct(private MemberService $members) {}

    // ------------------------------------------------------------------ Truy vấn đồ thị

    /** @return list<int> mọi tổ tiên trực hệ (cha mẹ ruột, nuôi…) của một người. */
    public function ancestorIds(int $memberId): array
    {
        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE anc (id) AS (
                SELECT CAST(? AS UNSIGNED)
                UNION
                SELECT parent.pid
                FROM anc
                JOIN family_children fc ON fc.child_id = anc.id
                JOIN (
                    SELECT id AS fid, husband_id AS pid FROM families WHERE husband_id IS NOT NULL
                    UNION ALL
                    SELECT id AS fid, wife_id AS pid FROM families WHERE wife_id IS NOT NULL
                ) parent ON parent.fid = fc.family_id
            )
            SELECT id FROM anc WHERE id <> ?
        SQL, [$memberId, $memberId]);

        return array_map(fn ($r) => (int) $r->id, $rows);
    }

    /** @return list<int> mọi hậu duệ trực hệ của một người. */
    public function descendantIds(int $memberId): array
    {
        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE des (id) AS (
                SELECT CAST(? AS UNSIGNED)
                UNION
                SELECT fc.child_id
                FROM des
                JOIN families f ON f.husband_id = des.id OR f.wife_id = des.id
                JOIN family_children fc ON fc.family_id = f.id
            )
            SELECT id FROM des WHERE id <> ?
        SQL, [$memberId, $memberId]);

        return array_map(fn ($r) => (int) $r->id, $rows);
    }

    /** Các gia đình mà người này là chồng/vợ, kèm con (tránh N+1). */
    public function familiesOf(Member $member): Collection
    {
        return Family::query()
            ->where(fn ($q) => $q->where('husband_id', $member->id)->orWhere('wife_id', $member->id))
            ->with(['husband', 'wife', 'children.child'])
            ->orderBy('sort_order')->orderBy('id')
            ->get();
    }

    /** Các gia đình người này là con trong đó (cha mẹ). */
    public function parentLinksOf(Member $member): Collection
    {
        return FamilyChild::query()
            ->where('child_id', $member->id)
            ->with(['family.husband', 'family.wife'])
            ->orderByRaw("relation = 'biological' DESC")->orderBy('id')
            ->get();
    }

    /** Anh chị em ruột/cùng cha mẹ (cùng gia đình), không gồm chính người đó. */
    public function siblingsOf(Member $member, Collection $parentLinks): Collection
    {
        $familyIds = $parentLinks->pluck('family_id');
        if ($familyIds->isEmpty()) {
            return collect();
        }

        return FamilyChild::query()
            ->whereIn('family_id', $familyIds)->where('child_id', '!=', $member->id)
            ->with('child')->orderBy('birth_order')->orderBy('id')->get()
            ->unique('child_id')->values();
    }

    // ------------------------------------------------------------------ Thao tác

    /**
     * Thêm vợ/chồng cho $member. $role là vai trò của $member trong cặp ('husband'|'wife').
     *
     * @param  string  $mode  existing | new | unknown
     * @return array{family: Family, warnings: list<string>}
     */
    public function addSpouse(User $actor, Member $member, string $role, string $mode, ?Member $spouse, array $newData, array $familyData): array
    {
        return DB::transaction(function () use ($actor, $member, $role, $mode, $spouse, $newData, $familyData) {
            $warnings = [];

            if ($mode === 'new') {
                $spouse = $this->members->create($actor, [
                    'full_name' => $newData['full_name'],
                    'gender' => ($role === 'husband' ? Gender::Female : Gender::Male)->value,
                    'status' => 'living', 'privacy_level' => 'private',
                    'generation' => $member->generation,
                    'is_in_law' => ! $member->is_in_law,
                    'birth_year' => $newData['birth_year'] ?? null,
                ]);
            }

            if ($spouse) {
                $this->assertNotSelf($member, $spouse, 'Không thể kết hôn với chính mình.');
                if (in_array($spouse->id, $this->ancestorIds($member->id), true) || in_array($spouse->id, $this->descendantIds($member->id), true)) {
                    $warnings[] = 'Người này là tổ tiên/hậu duệ trực hệ của '.$member->full_name.'. Hãy kiểm tra lại.';
                }
                if ($member->generation && $spouse->generation && $member->generation !== $spouse->generation) {
                    $warnings[] = "Hai người khác đời ({$member->generation} và {$spouse->generation}).";
                }
            }

            [$husband, $wife] = $role === 'husband' ? [$member, $spouse] : [$spouse, $member];

            if ($husband && $wife && Family::where('husband_id', $husband->id)->where('wife_id', $wife->id)->exists()) {
                throw $this->error('Hai người này đã có quan hệ vợ/chồng trong gia phả.');
            }

            $family = Family::create($familyData + [
                'husband_id' => $husband?->id,
                'wife_id' => $wife?->id,
                'sort_order' => $this->nextSortOrder($member),
                'created_by' => $actor->id,
            ]);

            ActivityLogger::log('relation.spouse_added', $member, [], [
                'chong' => $husband?->full_name, 'vo' => $wife?->full_name,
            ], $actor->id);

            return ['family' => $family, 'warnings' => $warnings];
        });
    }

    /**
     * Thêm con vào một gia đình (chọn người có sẵn hoặc tạo mới nhanh).
     *
     * @param  string  $mode  existing | new
     * @return array{link: FamilyChild, warnings: list<string>}
     */
    public function addChild(User $actor, Family $family, string $mode, ?Member $child, array $newData, ChildRelation $relation, ?int $birthOrder = null): array
    {
        return DB::transaction(function () use ($actor, $family, $mode, $child, $newData, $relation, $birthOrder) {
            $family->loadMissing(['husband', 'wife']);
            $parents = array_filter([$family->husband, $family->wife]);

            if ($mode === 'new') {
                $parentGen = collect($parents)->pluck('generation')->filter()->max();
                $child = $this->members->create($actor, [
                    'full_name' => $newData['full_name'],
                    'gender' => $newData['gender'] ?? Gender::Unknown->value,
                    'status' => 'living', 'privacy_level' => 'private',
                    'generation' => $parentGen ? $parentGen + 1 : null,
                    'birth_year' => $newData['birth_year'] ?? null,
                ]);
            }

            $link = $this->attachChild($actor, $family, $child, $relation, $birthOrder);
            $warnings = $this->childWarnings($family, $child);

            ActivityLogger::log('relation.child_added', $family->husband ?? $family->wife, [], [
                'con' => $child->full_name, 'quan_he' => $relation->label(),
            ], $actor->id);

            return ['link' => $link, 'warnings' => $warnings];
        });
    }

    /**
     * Gắn $child làm con của cặp (cha, mẹ): dùng gia đình đã có của đúng cặp đó hoặc tạo mới.
     *
     * @return array{link: FamilyChild, warnings: list<string>}
     */
    public function addParents(User $actor, Member $child, ?Member $father, ?Member $mother, ChildRelation $relation): array
    {
        if (! $father && ! $mother) {
            throw $this->error('Cần chọn ít nhất cha hoặc mẹ.');
        }
        if ($father && $mother && $father->is($mother)) {
            throw $this->error('Cha và mẹ phải là hai người khác nhau.');
        }

        return DB::transaction(function () use ($actor, $child, $father, $mother, $relation) {
            $family = Family::query()
                ->where('husband_id', $father?->id)->where('wife_id', $mother?->id)
                ->when(! $father, fn ($q) => $q->whereNull('husband_id'))
                ->when(! $mother, fn ($q) => $q->whereNull('wife_id'))
                ->first();

            if (! $family) {
                $anchor = $father ?? $mother;
                $family = Family::create([
                    'husband_id' => $father?->id, 'wife_id' => $mother?->id,
                    'kind' => ($father && $mother ? FamilyKind::Marriage : FamilyKind::Unknown)->value,
                    'sort_order' => $this->nextSortOrder($anchor), 'created_by' => $actor->id,
                ]);
            }

            $link = $this->attachChild($actor, $family, $child, $relation, null);
            $family->load(['husband', 'wife']);
            $warnings = $this->childWarnings($family, $child);

            ActivityLogger::log('relation.parents_added', $child, [], [
                'cha' => $father?->full_name, 'me' => $mother?->full_name, 'quan_he' => $relation->label(),
            ], $actor->id);

            return ['link' => $link, 'warnings' => $warnings];
        });
    }

    public function updateFamily(User $actor, Family $family, array $data): Family
    {
        $family->fill($data);
        $changes = $family->getDirty();

        if ($changes) {
            $old = array_intersect_key($family->getOriginal(), $changes);
            $family->save();
            ActivityLogger::log('relation.family_updated', $family->husband ?? $family->wife, array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $old), array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $changes), $actor->id);
        }

        return $family;
    }

    public function removeChild(User $actor, Family $family, Member $child): void
    {
        $deleted = FamilyChild::where('family_id', $family->id)->where('child_id', $child->id)->delete();

        if ($deleted) {
            ActivityLogger::log('relation.child_removed', $family->husband ?? $family->wife, [], ['con' => $child->full_name], $actor->id);
        }
    }

    /** Xóa gia đình và liên kết con (không xóa hồ sơ thành viên). */
    public function deleteFamily(User $actor, Family $family): void
    {
        DB::transaction(function () use ($actor, $family) {
            $family->loadMissing(['husband', 'wife']);
            $count = $family->children()->count();
            $family->children()->delete();
            $family->delete();

            ActivityLogger::log('relation.family_deleted', $family->husband ?? $family->wife, [], [
                'chong' => $family->husband?->full_name, 'vo' => $family->wife?->full_name, 'so_con' => $count,
            ], $actor->id);
        });
    }

    // ------------------------------------------------------------------ Nội bộ

    private function attachChild(User $actor, Family $family, Member $child, ChildRelation $relation, ?int $birthOrder): FamilyChild
    {
        $family->loadMissing(['husband', 'wife']);

        if (in_array($child->id, array_filter([$family->husband_id, $family->wife_id]), true)) {
            throw $this->error('Một người không thể là con của chính mình.');
        }

        // Chống vòng: người được thêm làm con không được là tổ tiên của cha/mẹ.
        foreach (array_filter([$family->husband_id, $family->wife_id]) as $parentId) {
            if (in_array($child->id, $this->ancestorIds($parentId), true)) {
                throw $this->error($child->full_name.' là tổ tiên của cha/mẹ này, không thể làm con (sẽ tạo vòng quan hệ).');
            }
        }

        if (FamilyChild::where('family_id', $family->id)->where('child_id', $child->id)->exists()) {
            throw $this->error($child->full_name.' đã là con trong gia đình này.');
        }

        if ($relation === ChildRelation::Biological
            && FamilyChild::where('child_id', $child->id)->where('relation', ChildRelation::Biological->value)->exists()) {
            throw $this->error($child->full_name.' đã có cha mẹ ruột. Hãy gỡ liên kết cũ hoặc chọn "Con nuôi".');
        }

        return FamilyChild::create([
            'family_id' => $family->id,
            'child_id' => $child->id,
            'relation' => $relation,
            'birth_order' => $birthOrder ?? ((int) FamilyChild::where('family_id', $family->id)->max('birth_order')) + 1,
        ]);
    }

    /** @return list<string> */
    private function childWarnings(Family $family, Member $child): array
    {
        $warnings = [];

        foreach (array_filter([$family->husband, $family->wife]) as $parent) {
            if ($parent->birth_date && $child->birth_date && $child->birth_date->year <= $parent->birth_date->year) {
                $warnings[] = "{$child->full_name} sinh không sau {$parent->full_name}. Hãy kiểm tra năm sinh.";
            }
            if ($parent->generation && $child->generation && $child->generation !== $parent->generation + 1) {
                $warnings[] = "Đời của {$child->full_name} ({$child->generation}) không bằng đời của {$parent->full_name} + 1 ({$parent->generation}).";
            }
        }

        return array_values(array_unique($warnings));
    }

    private function nextSortOrder(Member $member): int
    {
        return 1 + (int) Family::where('husband_id', $member->id)->orWhere('wife_id', $member->id)->max('sort_order');
    }

    private function assertNotSelf(Member $a, Member $b, string $message): void
    {
        if ($a->is($b)) {
            throw $this->error($message);
        }
    }

    private function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['relation' => $message]);
    }
}
