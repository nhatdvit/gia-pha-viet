<?php

namespace App\Models;

use App\Enums\ChildRelation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyChild extends Model
{
    protected $guarded = ['id', 'bio_child_id'];

    protected function casts(): array
    {
        return ['relation' => ChildRelation::class];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'child_id')->withTrashed();
    }
}
