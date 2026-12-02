<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Child extends GlobalModel
{
    /**
     * حالات الطفل الموجودة فعلياً في عمود children.status
     * (لا توجد قيمة 'active' أو 'inactive' في هذا العمود).
     */
    public const CURRENT_STATUSES  = ['registered', 'enrolled'];
    public const INACTIVE_STATUSES = ['withdrawn', 'suspended', 'graduated'];

    use SoftDeletes;

    protected $table = 'children';

    protected $fillable = [
        'grade_level_id',
        'student_phone',
        'branch_id',
        'first_name_ar',
        'first_name_en',
        'second_name_ar',
        'second_name_en',
        'last_name_ar',
        'last_name_en',
        'gender',
        'dob',
        'blood_type',
        'national_id_or_birth_cert_no',
        'nationality',
        'photo_url',
        'status',
        'admission_date',
        'student_code',
        'school_name',
        'embassy_seating_number',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'dob'            => 'date',
        'admission_date' => 'date',
    ];

    public function getFullNameArAttribute(): string
    {
        $parts = array_filter([$this->first_name_ar, $this->second_name_ar, $this->last_name_ar]);
        return implode(' ', $parts);
    }

    public function getFullNameEnAttribute(): string
    {
        $parts = array_filter([$this->first_name_en, $this->second_name_en, $this->last_name_en]);
        return implode(' ', $parts);
    }

    public function getFullNameAttribute(): string
    {
        if (app()->getLocale() == 'ar') {
            return $this->full_name_ar ?: $this->full_name_en;
        }
        return $this->full_name_en ?: $this->full_name_ar;
    }

    public function getAgeFormattedAttribute(): string
    {
        if (!$this->dob) {
            return '--';
        }
        $diff = $this->dob->diff(now());
        $years = $diff->y;
        $months = $diff->m;

        if (app()->getLocale() == 'ar') {
            if ($years > 0 && $months > 0) {
                return "{$years} سنة و {$months} شهر";
            } elseif ($years > 0) {
                return "{$years} سنة";
            } else {
                return "{$months} شهر";
            }
        } else {
            if ($years > 0 && $months > 0) {
                return "{$years} yr, {$months} mo";
            } elseif ($years > 0) {
                return "{$years} years";
            } else {
                return "{$months} months";
            }
        }
    }

    public function getPhotoAssetAttribute(): string
    {
        if (!empty($this->photo_url) && file_exists(public_path($this->photo_url))) {
            return asset($this->photo_url);
        }
        if (!empty($this->photo_url) && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->photo_url)) {
            return asset('storage/' . $this->photo_url);
        }
        return asset('assets/media/avatars/blank.png');
    }

    public static function generateUniqueCode(): string
    {
        $year = date('Y');
        $prefix = "STU-{$year}-";
        $last = self::withTrashed()
            ->where('student_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $num = 1;
        if ($last && preg_match('/(\d+)$/', $last->student_code, $matches)) {
            $num = intval($matches[1]) + 1;
        }

        return $prefix . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function primaryGuardian()
    {
        return $this->guardians()->wherePivot('is_primary', true);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'child_guardians', 'child_id', 'guardian_id')
            ->withPivot('id', 'relationship', 'is_primary', 'is_financial_sponsor', 'can_pickup', 'can_access_portal')
            ->withTimestamps();
    }

    public function childGuardians(): HasMany
    {
        return $this->hasMany(ChildGuardian::class, 'child_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ChildDocument::class, 'child_id');
    }

    public function healthRecord(): HasOne
    {
        return $this->hasOne(ChildHealthRecord::class, 'child_id');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(ChildEmergencyContact::class, 'child_id');
    }

    public function authorizedPickups(): HasMany
    {
        return $this->hasMany(ChildAuthorizedPickup::class, 'child_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'child_id');
    }

    /**
     * الأطفال الحاليون بالمركز (مسجلون أو ملتحقون بفصل)
     */
    public function scopeCurrent($query)
    {
        return $query->whereIn('status', self::CURRENT_STATUSES);
    }

    public function groupEnrollments(): HasMany
    {
        return $this->hasMany(GroupEnrollment::class, 'child_id')->orderByDesc('id');
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class, 'grade_level_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function activeEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class, 'child_id')->where('status', 'active');
    }

    public function currentEnrollment(): HasOne
    {
        $currentYear = AcademicYear::current();

        return $this->hasOne(Enrollment::class, 'child_id')
            ->ofMany([
                'id' => 'max',
            ], function ($query) use ($currentYear) {
                $query->where('status', 'active');
                if ($currentYear) {
                    $query->where('academic_year_id', $currentYear->id);
                }
            });
    }

    public function getCurrentGradeLevelAttribute(): ?GradeLevel
    {
        return $this->currentEnrollment?->gradeLevel;
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ChildAttendance::class, 'child_id');
    }

    public function pickupRecords(): HasMany
    {
        return $this->hasMany(ChildPickupRecord::class, 'child_id');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'child_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'child_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ChildSubscription::class, 'child_id');
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(ChildSubscription::class, 'child_id')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')
                  ->orWhereDate('end_date', '>=', now()->toDateString());
            })
            ->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'child_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }
}
