<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

/**
 * نموذج ولي الأمر (Guardian Model)
 *
 * يمثل ولي الأمر أو الوصي القانوني على الطالب / الطفل في المركز التعليمي.
 * يمتلك خصائص استلام الإشعارات (Notifiable) والمراسلات المباشرة من الإدارة.
 */
class Guardian extends GlobalModel
{
    use SoftDeletes, Notifiable;

    protected $table = 'guardians';

    protected $fillable = [
        'user_id',
        'first_name_ar',
        'first_name_en',
        'last_name_ar',
        'last_name_en',
        'national_id_or_iqama',
        'phone_primary',
        'phone_secondary',
        'email',
        'occupation_ar',
        'occupation_en',
        'workplace_ar',
        'workplace_en',
        'address_ar',
        'address_en',
        'preferred_language',
        'channel_preference',
        'opt_out_email',
        'opt_out_sms',
        'status',
        'notes',
    ];

    protected $casts = [
        'opt_out_email' => 'boolean',
        'opt_out_sms'   => 'boolean',
    ];

    public function getFullNameArAttribute(): string
    {
        return trim($this->first_name_ar . ' ' . $this->last_name_ar);
    }

    public function getFullNameEnAttribute(): string
    {
        return trim($this->first_name_en . ' ' . $this->last_name_en);
    }

    public function getFullNameAttribute(): string
    {
        if (app()->getLocale() == 'ar') {
            return $this->full_name_ar ?: $this->full_name_en;
        }
        return $this->full_name_en ?: $this->full_name_ar;
    }

    public function getMobileAttribute(): ?string
    {
        return $this->phone_primary;
    }

    /**
     * التحقق من إمكانية إرسال بريد إلكتروني لولي الأمر
     */
    public function canReceiveEmail(): bool
    {
        return !empty($this->email) && filter_var($this->email, FILTER_VALIDATE_EMAIL) && !$this->opt_out_email;
    }

    /**
     * التحقق من إمكانية إرسال رسائل قصيرة
     */
    public function canReceiveSms(): bool
    {
        return !empty($this->phone_primary) && !$this->opt_out_sms;
    }

    // ============================================
    // العلاقات (Eloquent Relations)
    // ============================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Child::class, 'child_guardians', 'guardian_id', 'child_id')
            ->withPivot('id', 'relationship', 'is_primary', 'is_financial_sponsor', 'can_pickup', 'can_access_portal')
            ->withTimestamps();
    }

    public function childGuardians(): HasMany
    {
        return $this->hasMany(ChildGuardian::class, 'guardian_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ChildSubscription::class, 'guardian_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'guardian_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'guardian_id');
    }

    public function pickupRecords(): HasMany
    {
        return $this->hasMany(ChildPickupRecord::class, 'guardian_id');
    }

    /**
     * سجل المراسلات والإشعارات الموجهة لولي الأمر
     */
    public function communications(): HasMany
    {
        return $this->hasMany(ParentCommunication::class, 'guardian_id')->orderBy('id', 'desc');
    }
}
