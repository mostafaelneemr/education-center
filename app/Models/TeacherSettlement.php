<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherSettlement extends Model
{
    public const STATUSES = [
        'draft'     => 'مسودة (قيد الصرف)',
        'paid'      => 'تم الصرف',
        'cancelled' => 'ملغي',
    ];

    public const PAYMENT_METHODS = [
        'cash'          => 'نقدي (خزينة السنتر)',
        'bank_transfer' => 'تحويل بنكي / إنستاباي',
        'wallet'        => 'محفظة إلكترونية',
        'cheque'        => 'شيك',
    ];

    protected $fillable = [
        'settlement_number', 'teacher_id', 'period_from', 'period_to',
        'sessions_count', 'present_students_count',
        'gross_amount', 'bonuses', 'deductions', 'net_amount',
        'status', 'paid_at', 'payment_method', 'reference_number',
        'breakdown', 'notes', 'created_by_user_id',
    ];

    protected $casts = [
        'period_from'            => 'date',
        'period_to'              => 'date',
        'paid_at'                => 'date',
        'sessions_count'         => 'integer',
        'present_students_count' => 'integer',
        'gross_amount'           => 'decimal:2',
        'bonuses'                => 'decimal:2',
        'deductions'             => 'decimal:2',
        'net_amount'             => 'decimal:2',
        'breakdown'              => 'array',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public static function generateUniqueNumber(): string
    {
        $year = date('Y');
        $prefix = "TST-{$year}-";
        $last = static::where('settlement_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('settlement_number');

        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        do {
            $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::where('settlement_number', $candidate)->exists());

        return $candidate;
    }
}
