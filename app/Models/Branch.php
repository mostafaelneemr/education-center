<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'branches';

    protected $fillable = ['name', 'address', 'phone', 'is_active', 'notes'];

    protected $casts = ['is_active' => 'boolean'];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(StudyGroup::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
