<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Models\Family;
use App\Models\FamilyChild;
use App\Models\Member;
use Illuminate\Support\Collection;

/**
 * Dữ liệu cây gia phả (chiều hậu duệ), dựng theo từng tầng bằng truy vấn gộp:
 * số truy vấn tỉ lệ với độ sâu, không tỉ lệ với số người. Chỉ trả trường được phép hiện cho cả họ.
 */
class TreeService
{
    public const MAX_DEPTH = 8;

    /** Người gốc mặc định: thủy tổ = người không phải con dâu/rể, có gia đình, không có cha mẹ, đời nhỏ nhất. */
    public function defaultRoot(): ?Member
    {
        $root = Member::query()
            ->where('is_in_law', false)
            ->whereNotIn('id', FamilyChild::query()->select('child_id'))
            ->where(fn ($q) => $q
                ->whereIn('id', Family::query()->select('husband_id')->whereNotNull('husband_id'))
                ->orWhereIn('id', Family::query()->select('wife_id')->whereNotNull('wife_id')))
            ->orderByRaw('generation IS NULL')->orderBy('generation')->orderBy('id')
            ->first();

        return $root ?? Member::query()->orderBy('id')->first();
    }

    /** @return array<string, mixed> */
    public function descendants(Member $root, int $depth): array
    {
        $depth = max(0, min($depth, self::MAX_DEPTH));
        $nodes = [$root->id => $this->node($root, null)];
        $frontier = [$root->id];
        $seen = [$root->id => true];

        for ($level = 0; $level <= $depth && $frontier; $level++) {
            $front = array_flip($frontier);
            $families = Family::query()
                ->where(fn ($q) => $q->whereIn('husband_id', $frontier)->orWhereIn('wife_id', $frontier))
                ->with('children')
                ->orderBy('sort_order')->orderBy('id')
                ->get();

            if ($level === $depth) {
                // Tầng cuối: đánh dấu còn nhánh để tải thêm, nhưng vẫn hiện vợ/chồng trên thẻ.
                $people = $this->load($families);
                foreach ($families as $family) {
                    foreach ([[$family->husband_id, $family->wife_id], [$family->wife_id, $family->husband_id]] as [$ownerId, $partnerId]) {
                        if (! $ownerId || ! isset($front[$ownerId])) {
                            continue;
                        }
                        if ($partnerId && isset($people[$partnerId])) {
                            $nodes[$ownerId]['spouses'][] = $this->spouseEntry($people[$partnerId], $family);
                        }
                        if ($family->children->isNotEmpty()) {
                            $nodes[$ownerId]['has_more'] = true;
                        }
                    }
                }
                break;
            }

            $people = $this->load($families);
            $next = [];

            foreach ($families as $family) {
                foreach ([[$family->husband_id, $family->wife_id], [$family->wife_id, $family->husband_id]] as [$ownerId, $partnerId]) {
                    if (! $ownerId || ! isset($front[$ownerId]) || ! isset($nodes[$ownerId])) {
                        continue;
                    }
                    $partner = $partnerId ? ($people[$partnerId] ?? null) : null;
                    if ($partner) {
                        $nodes[$ownerId]['spouses'][] = $this->spouseEntry($partner, $family);
                    }
                    foreach ($family->children as $link) {
                        $child = $people[$link->child_id] ?? null;
                        if (! $child) {
                            continue;
                        }
                        if (isset($seen[$child->id])) {
                            $nodes[$ownerId]['children'][] = $this->node($child, $link->relation->value) + ['dup' => true];

                            continue;
                        }
                        $seen[$child->id] = true;
                        $nodes[$child->id] = $this->node($child, $link->relation->value);
                        $nodes[$ownerId]['children'][] = ['ref' => $child->id];
                        $next[] = $child->id;
                    }
                }
            }

            $frontier = $next;
        }

        return $this->assemble($nodes[$root->id], $nodes);
    }

    /** Thủy tổ hiển thị cho một người: đi lên theo cha mẹ ruột đầu tiên. */
    public function topAncestor(Member $member): Member
    {
        $current = $member;
        for ($i = 0; $i < 60; $i++) {
            $link = FamilyChild::query()->where('child_id', $current->id)->where('relation', 'biological')->with('family')->first();
            $parentId = $link?->family->husband_id ?? $link?->family->wife_id;
            $parent = $parentId ? Member::find($parentId) : null;
            if (! $parent) {
                break;
            }
            $current = $parent;
        }

        return $current;
    }

    /** @return Collection<int, Member> */
    private function load(Collection $families): Collection
    {
        $ids = $families->flatMap(fn (Family $f) => array_merge([$f->husband_id, $f->wife_id], $f->children->pluck('child_id')->all()))->filter()->unique();

        return Member::query()->whereIn('id', $ids)->get()->keyBy('id');
    }

    private function node(Member $m, ?string $relation): array
    {
        return [
            'id' => $m->uuid,
            'name' => $m->full_name,
            'title' => $m->title,
            'gender' => $m->gender->value,
            'generation' => $m->generation,
            'years' => $this->years($m),
            'deceased' => $m->status === MemberStatus::Deceased,
            'in_law' => (bool) $m->is_in_law,
            'relation' => $relation,
            'spouses' => [],
            'children' => [],
            'has_more' => false,
        ];
    }

    /** @return array<string, mixed> */
    private function spouseEntry(Member $partner, Family $family): array
    {
        return [
            'id' => $partner->uuid, 'name' => $partner->full_name, 'years' => $this->years($partner),
            'deceased' => $partner->status === MemberStatus::Deceased,
            'ended' => $family->end_reason?->label(), 'order' => $family->sort_order,
        ];
    }

    private function years(Member $m): string
    {
        $birth = $m->birth_date?->year;
        $death = $m->status === MemberStatus::Deceased ? $m->death_date?->year : null;

        return trim(($birth ?? '').($m->status === MemberStatus::Deceased ? ' – '.($death ?? '?') : ''));
    }

    /** Thay các mục {ref: id} bằng nút thật. */
    private function assemble(array $node, array $nodes): array
    {
        $node['children'] = array_map(
            fn ($c) => isset($c['ref']) ? $this->assemble($nodes[$c['ref']], $nodes) : $c,
            $node['children'],
        );

        return $node;
    }
}
