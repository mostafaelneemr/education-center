<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'teachers';

    protected $fillable = ['name', 'phone', 'phone_secondary', 'email', 'national_id', 'specialization', 'status', 'notes', 'user_id'];

    public function groups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'teacher_id');
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(TeacherAgreement::class)->orderByDesc('effective_from')->orderByDesc('id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GroupSession::class, 'teacher_id')->orderByDesc('session_date')->orderByDesc('id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(TeacherSettlement::class, 'teacher_id')->orderByDesc('period_to')->orderByDesc('id');
    }

    /**
     * الاتفاق الساري في تاريخ معين: اتفاق المجموعة إن وُجد، وإلا الاتفاق الافتراضي للمدرس
     */
    public function agreementFor(?int $groupId = null, $date = null): ?TeacherAgreement
    {
        $date = $date ? \Carbon\Carbon::parse($date)->toDateString() : now()->toDateString();

        $base = fn () => $this->hasMany(TeacherAgreement::class)
            ->where('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date))
            ->orderByDesc('effective_from')->orderByDesc('id');

        if ($groupId) {
            $specific = $base()->where('study_group_id', $groupId)->first();
            if ($specific) {
                return $specific;
            }
        }

        return $base()->whereNull('study_group_id')->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
