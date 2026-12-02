<?php

namespace App\Support;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;

/**
 * سجل الأحداث المهمة في بروفايل الطالب أو المدرس ("سُجّل في مجموعة..."، "تغيّر الاتفاق...")
 * يُكتب في نفس جدول سجل النشاطات بجانب سجل التعديلات التلقائي، باسم السجل "history".
 */
class History
{
    public const LOG_NAME = 'history';

    public static function log(Model $subject, string $description, array $properties = []): void
    {
        activity(self::LOG_NAME)
            ->performedOn($subject)
            ->causedBy(auth('user')->user())
            ->withProperties($properties)
            ->log($description);
    }

    /**
     * كل ما حدث لسجل معين: الأحداث المهمة + التعديلات التلقائية، الأحدث أولاً
     */
    public static function for(Model $subject, int $limit = 100)
    {
        return Activity::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
