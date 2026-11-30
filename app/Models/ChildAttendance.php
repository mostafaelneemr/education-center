<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildAttendance extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'child_attendances';

    protected $fillable = [
        'child_id',
        'classroom_id',
        'enrollment_id',
        'attendance_date',
        'status',
        'check_in_time',
        'check_out_time',
        'check_in_by_user_id',
        'check_out_by_user_id',
        'body_temperature',
        'health_observations',
        'remarks',
    ];

    protected $casts = [
        'attendance_date'  => 'date',
        'body_temperature' => 'decimal:1',
    ];

    // Alias for notes
    public function getNotesAttribute(): ?string
    {
        return $this->remarks;
    }

    public function setNotesAttribute($value): void
    {
        $this->attributes['remarks'] = $value;
    }

    public function isPresent(): bool
    {
        return in_array($this->status, ['present', 'late']);
    }

    public function isLate(): bool
    {
        return $this->status === 'late';
    }

    public function isAbsent(): bool
    {
        return in_array($this->status, ['absent', 'excused', 'sick']);
    }

    public function isExcused(): bool
    {
        return $this->status === 'excused';
    }

    public function isCheckedOut(): bool
    {
        return !empty($this->check_out_time);
    }

    public function getDurationFormattedAttribute(): string
    {
        if (empty($this->check_in_time) || empty($this->check_out_time)) {
            return '--';
        }

        try {
            $in = Carbon::createFromFormat('H:i:s', strlen($this->check_in_time) === 5 ? $this->check_in_time . ':00' : $this->check_in_time);
            $out = Carbon::createFromFormat('H:i:s', strlen($this->check_out_time) === 5 ? $this->check_out_time . ':00' : $this->check_out_time);

            if ($out->lessThan($in)) {
                return '--';
            }

            $diffMinutes = $in->diffInMinutes($out);
            $hours = intdiv($diffMinutes, 60);
            $mins = $diffMinutes % 60;

            if (app()->getLocale() === 'ar') {
                if ($hours > 0 && $mins > 0) {
                    return "{$hours} س و {$mins} د";
                } elseif ($hours > 0) {
                    return "{$hours} ساعات";
                }
                return "{$mins} دقيقة";
            } else {
                if ($hours > 0 && $mins > 0) {
                    return "{$hours}h {$mins}m";
                } elseif ($hours > 0) {
                    return "{$hours} hrs";
                }
                return "{$mins} mins";
            }
        } catch (\Exception $e) {
            return '--';
        }
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    public function checkInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'check_in_by_user_id', 'id');
    }

    public function checkOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'check_out_by_user_id', 'id');
    }

    public function pickupRecord(): HasOne
    {
        return $this->hasOne(ChildPickupRecord::class, 'attendance_id');
    }
}
