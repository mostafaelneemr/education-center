<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * القاعة: المكان الذي تُشرح فيه الحصص، وتتبع فرعاً واحداً
 */
class Room extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'rooms';

    protected $fillable = ['branch_id', 'name', 'capacity', 'is_active', 'notes'];

    protected $casts = ['branch_id' => 'integer', 'capacity' => 'integer', 'is_active' => 'boolean'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'room_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
