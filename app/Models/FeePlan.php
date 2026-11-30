<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeePlan extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'fee_plans';

    protected $fillable = [
        'name_ar',
        'name_en',
        'code',
        'billing_cycle',
        'plan_type',
        'days_per_week',
        'hours_per_day',
        'included_days',
        'included_hours',
        'validity_days',
        'grace_period_days',
        'start_time',
        'end_time',
        'base_fee',
        'registration_fee',
        'currency',
        'age_group_id',
        'educational_stage_id',
        'description_ar',
        'description_en',
        'is_active',
    ];

    protected $casts = [
        'days_per_week'        => 'integer',
        'hours_per_day'        => 'decimal:2',
        'included_days'        => 'integer',
        'included_hours'       => 'decimal:2',
        'validity_days'        => 'integer',
        'grace_period_days'    => 'integer',
        'base_fee'             => 'decimal:2',
        'registration_fee'     => 'decimal:2',
        'is_active'            => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($plan) {
            if (empty($plan->code)) {
                $plan->code = self::generateUniqueCode();
            }
        });
    }

    public function getPriceAttribute()
    {
        return $this->base_fee;
    }

    public function setPriceAttribute($value)
    {
        $this->attributes['base_fee'] = $value;
    }

    public function getFullNameAttribute(): string
    {
        if (app()->getLocale() === 'ar') {
            return $this->name_ar ?: $this->name_en;
        }
        return $this->name_en ?: $this->name_ar;
    }

    public function isUnlimited(): bool
    {
        return $this->plan_type === 'unlimited';
    }

    public function isPackage(): bool
    {
        return in_array($this->plan_type, ['day_pack', 'hour_pack', 'hourly_pack']);
    }

    public function isDayPackage(): bool
    {
        return $this->plan_type === 'day_pack';
    }

    public function isHourPackage(): bool
    {
        return in_array($this->plan_type, ['hour_pack', 'hourly_pack']);
    }

    public function isMonthly(): bool
    {
        return in_array($this->plan_type, ['monthly', 'full_time', 'half_day', 'after_school']);
    }

    public function getTypeLabelAttribute(): string
    {
        switch ($this->plan_type) {
            case 'monthly':
            case 'full_time':
                return __('Monthly Subscription');
            case 'day_pack':
                return __('Day Package (:days Days)', ['days' => $this->included_days ?: 0]);
            case 'hour_pack':
            case 'hourly_pack':
                return __('Hour Package (:hours Hours)', ['hours' => $this->included_hours ?: 0]);
            case 'unlimited':
                return __('Unlimited Attendance');
            case 'half_day':
                return __('Half Day Subscription');
            case 'after_school':
                return __('After School Care');
            default:
                return ucfirst(str_replace('_', ' ', $this->plan_type));
        }
    }

    public function ageGroup(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AgeGroup::class, 'age_group_id');
    }

    public function educationalStage(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(EducationalStage::class, 'educational_stage_id');
    }

    public static function generateUniqueCode(string $type = 'monthly'): string
    {
        $prefix = match ($type) {
            'day_pack'                => 'DPACK-',
            'hour_pack', 'hourly_pack'=> 'HPACK-',
            default                   => 'PLAN-',
        };

        $year = date('Y');
        $fullPrefix = "{$prefix}{$year}-";

        $last = self::withTrashed()
            ->where('code', 'like', "{$fullPrefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $num = 1;
        if ($last && preg_match('/(\d+)$/', $last->code, $matches)) {
            $num = intval($matches[1]) + 1;
        }

        return $fullPrefix . str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ChildSubscription::class, 'fee_plan_id');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'fee_plan_id');
    }
}
