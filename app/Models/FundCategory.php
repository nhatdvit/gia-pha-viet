<?php

namespace App\Models;

use App\Enums\FundType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => FundType::class, 'is_active' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FundTransaction::class, 'category_id');
    }
}
