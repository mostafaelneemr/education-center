<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildSubscription extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'child_subscriptions';

    protected $fillable = [
        'child_id',
        'fee_plan_id',
        'enrollment_id',
        'guardian_id',
        'academic_year_id',
        'start_date',
        'end_date',
        'agreed_price',
        'custom_monthly_fee',
        'initial_quantity',
        'remaining_quantity',
        'discount_type',
        'discount_value',
        'discount_reason',
        'status',
        'payment_status',
        'suspended_at',
        'resumed_at',
        'suspension_reason',
        'cancelled_at',
        'cancellation_reason',
        'auto_renew',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'start_date'         => 'date',
        'end_date'           => 'date',
        'suspended_at'       => 'datetime',
        'resumed_at'         => 'datetime',
        'cancelled_at'       => 'datetime',
        'agreed_price'       => 'decimal:2',
        'custom_monthly_fee' => 'decimal:2',
        'initial_quantity'   => 'decimal:2',
        'remaining_quantity' => 'decimal:2',
        'discount_value'     => 'decimal:2',
        'auto_renew'         => 'boolean',
    ];

    public function isSuspended(): bool
    {
        return in_array($this->status, ['suspended', 'paused']);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function daysUntilExpiry(): ?int
    {
        if (!$this->end_date) {
            return null;
        }
        return (int) Carbon::now()->startOfDay()->diffInDays($this->end_date->startOfDay(), false);
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast() && !$this->end_date->isToday()) {
            return false;
        }

        if ($this->isPackage() && $this->remaining_quantity !== null && $this->remaining_quantity <= 0) {
            return false;
        }

        return true;
    }

    public function isPackage(): bool
    {
        return $this->feePlan && $this->feePlan->isPackage();
    }

    public function isExhausted(): bool
    {
        return $this->status === 'exhausted' || ($this->isPackage() && $this->remaining_quantity !== null && $this->remaining_quantity <= 0);
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' || ($this->end_date && $this->end_date->isPast() && !$this->end_date->isToday());
    }

    public function getUsedQuantityAttribute(): float
    {
        if ($this->initial_quantity === null || $this->remaining_quantity === null) {
            return 0.0;
        }
        return max(0.0, floatval($this->initial_quantity) - floatval($this->remaining_quantity));
    }

    public function getUsagePercentageAttribute(): int
    {
        if (empty($this->initial_quantity) || $this->initial_quantity <= 0) {
            return 0;
        }
        $used = $this->used_quantity;
        return min(100, intval(round(($used / $this->initial_quantity) * 100)));
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class, 'fee_plan_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function usageLedgers(): HasMany
    {
        return $this->hasMany(SubscriptionUsageLedger::class, 'subscription_id')->orderBy('id', 'desc');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ChildSubscriptionAddon::class, 'subscription_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'subscription_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }

    /**
     * Compute end_date according to plan rules and start_date
     */
    public static function calculateExpirationDate(?string $startDate = null, ?FeePlan $plan = null): ?string
    {
        if (!$startDate || !$plan) {
            return null;
        }

        $start = Carbon::parse($startDate);

        // 1. If plan has explicit validity_days:
        if ($plan->validity_days && $plan->validity_days > 0) {
            return $start->copy()->addDays($plan->validity_days)->toDateString();
        }

        // 2. If plan is monthly subscription:
        if ($plan->isMonthly() || $plan->billing_cycle === 'monthly') {
            return $start->copy()->addMonthNoOverflow()->subDay()->toDateString();
        }

        // 3. If term:
        if ($plan->billing_cycle === 'term') {
            return $start->copy()->addMonths(3)->subDay()->toDateString();
        }

        // 4. If annual:
        if ($plan->billing_cycle === 'annual') {
            return $start->copy()->addYear()->subDay()->toDateString();
        }

        return null;
    }

    /**
     * Instance helper for expiration calculation
     */
    public function computeExpirationDate(): ?string
    {
        $plan = $this->plan ?? $this->feePlan;
        if (!$this->start_date || !$plan) {
            return null;
        }
        $startStr = is_string($this->start_date) ? $this->start_date : $this->start_date->toDateString();
        return self::calculateExpirationDate($startStr, $plan);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', Carbon::now()->toDateString());
            });
    }

    public function scopeExpiringSoon($query, int $days = 7)
    {
        $today = Carbon::now()->toDateString();
        $target = Carbon::now()->addDays($days)->toDateString();
        return $query->where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $target]);
    }

    public function scopeExpired($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'expired')
              ->orWhere(function ($sub) {
                  $sub->where('status', 'active')
                      ->whereNotNull('end_date')
                      ->where('end_date', '<', Carbon::now()->toDateString());
              });
        });
    }

    public function scopeSuspended($query)
    {
        return $query->whereIn('status', ['suspended', 'paused']);
    }

    public function scopeExhausted($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'exhausted')
              ->orWhere(function ($sub) {
                  $sub->whereNotNull('initial_quantity')
                      ->where('remaining_quantity', '<=', 0);
              });
        });
    }
}
