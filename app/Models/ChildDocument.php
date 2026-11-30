<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildDocument extends GlobalModel
{
    protected $table = 'child_documents';

    protected $fillable = [
        'child_id',
        'document_type',
        'title_ar',
        'title_en',
        'file_path',
        'file_size_kb',
        'mime_type',
        'issue_date',
        'expiry_date',
        'notes',
        'uploaded_by_user_id',
    ];

    protected $casts = [
        'issue_date'   => 'date',
        'expiry_date'  => 'date',
        'file_size_kb' => 'integer',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id', 'id');
    }
}
