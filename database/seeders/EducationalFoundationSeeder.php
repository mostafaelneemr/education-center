<?php

namespace Database\Seeders;

use App\Models\CurriculumTrack;
use App\Models\EducationalStage;
use App\Models\GradeLevel;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class EducationalFoundationSeeder extends Seeder
{
    /**
     * Run the database seeds for the Educational Foundation.
     */
    public function run(): void
    {
        // 1. Seed Educational Stages
        $stages = [
            [
                'code' => 'stage_nursery',
                'name_ar' => 'مرحلة رياض الأطفال',
                'name_en' => 'Early Childhood & Nursery',
                'order_index' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'stage_primary',
                'name_ar' => 'المرحلة الابتدائية',
                'name_en' => 'Primary Stage',
                'order_index' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'stage_prep',
                'name_ar' => 'المرحلة الإعدادية',
                'name_en' => 'Preparatory Stage',
                'order_index' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'stage_secondary',
                'name_ar' => 'المرحلة الثانوية',
                'name_en' => 'Secondary Stage',
                'order_index' => 4,
                'is_active' => true,
            ],
        ];

        $stageMap = [];
        foreach ($stages as $stageData) {
            $stage = EducationalStage::updateOrCreate(
                ['code' => $stageData['code']],
                $stageData
            );
            $stageMap[$stageData['code']] = $stage->id;
        }

        // 2. Seed Grade Levels
        $gradeLevels = [
            // Nursery
            [
                'educational_stage_id' => $stageMap['stage_nursery'],
                'code' => 'gr_nursery_baby',
                'name_ar' => 'بيبي كلاس (رضع)',
                'name_en' => 'Baby Class',
                'year_number' => 1,
            ],
            [
                'educational_stage_id' => $stageMap['stage_nursery'],
                'code' => 'gr_kg1',
                'name_ar' => 'المستوى الأول رياض أطفال (KG1)',
                'name_en' => 'Kindergarten 1 (KG1)',
                'year_number' => 2,
            ],
            [
                'educational_stage_id' => $stageMap['stage_nursery'],
                'code' => 'gr_kg2',
                'name_ar' => 'المستوى الثاني رياض أطفال (KG2)',
                'name_en' => 'Kindergarten 2 (KG2)',
                'year_number' => 3,
            ],
            // Primary
            [
                'educational_stage_id' => $stageMap['stage_primary'],
                'code' => 'gr_primary_1',
                'name_ar' => 'الصف الأول الابتدائي',
                'name_en' => 'Grade 1 Primary',
                'year_number' => 1,
            ],
            [
                'educational_stage_id' => $stageMap['stage_primary'],
                'code' => 'gr_primary_2',
                'name_ar' => 'الصف الثاني الابتدائي',
                'name_en' => 'Grade 2 Primary',
                'year_number' => 2,
            ],
            [
                'educational_stage_id' => $stageMap['stage_primary'],
                'code' => 'gr_primary_3',
                'name_ar' => 'الصف الثالث الابتدائي',
                'name_en' => 'Grade 3 Primary',
                'year_number' => 3,
            ],
            [
                'educational_stage_id' => $stageMap['stage_primary'],
                'code' => 'gr_primary_4',
                'name_ar' => 'الصف الرابع الابتدائي',
                'name_en' => 'Grade 4 Primary',
                'year_number' => 4,
            ],
            [
                'educational_stage_id' => $stageMap['stage_primary'],
                'code' => 'gr_primary_5',
                'name_ar' => 'الصف الخامس الابتدائي',
                'name_en' => 'Grade 5 Primary',
                'year_number' => 5,
            ],
            [
                'educational_stage_id' => $stageMap['stage_primary'],
                'code' => 'gr_primary_6',
                'name_ar' => 'الصف السادس الابتدائي',
                'name_en' => 'Grade 6 Primary',
                'year_number' => 6,
            ],
            // Preparatory
            [
                'educational_stage_id' => $stageMap['stage_prep'],
                'code' => 'gr_prep_1',
                'name_ar' => 'الصف الأول الإعدادي',
                'name_en' => 'Grade 1 Preparatory',
                'year_number' => 1,
            ],
            [
                'educational_stage_id' => $stageMap['stage_prep'],
                'code' => 'gr_prep_2',
                'name_ar' => 'الصف الثاني الإعدادي',
                'name_en' => 'Grade 2 Preparatory',
                'year_number' => 2,
            ],
            [
                'educational_stage_id' => $stageMap['stage_prep'],
                'code' => 'gr_prep_3',
                'name_ar' => 'الصف الثالث الإعدادي',
                'name_en' => 'Grade 3 Preparatory',
                'year_number' => 3,
            ],
            // Secondary
            [
                'educational_stage_id' => $stageMap['stage_secondary'],
                'code' => 'gr_sec_1',
                'name_ar' => 'الصف الأول الثانوي',
                'name_en' => 'Grade 1 Secondary',
                'year_number' => 1,
            ],
            [
                'educational_stage_id' => $stageMap['stage_secondary'],
                'code' => 'gr_sec_2',
                'name_ar' => 'الصف الثاني الثانوي',
                'name_en' => 'Grade 2 Secondary',
                'year_number' => 2,
            ],
            [
                'educational_stage_id' => $stageMap['stage_secondary'],
                'code' => 'gr_sec_3',
                'name_ar' => 'الصف الثالث الثانوي (الثانوية العامة)',
                'name_en' => 'Grade 3 Secondary (General Certificate)',
                'year_number' => 3,
            ],
        ];

        foreach ($gradeLevels as $grade) {
            GradeLevel::updateOrCreate(
                ['code' => $grade['code']],
                array_merge($grade, ['is_active' => true])
            );
        }

        // 3. Seed Curriculum Tracks
        $tracks = [
            [
                'code' => 'egyptian_national',
                'name_ar' => 'المسار الحكومي والوطني المصري',
                'name_en' => 'Egyptian National Curriculum',
                'country_code' => 'EGY',
                'is_active' => true,
            ],
            [
                'code' => 'egyptian_languages',
                'name_ar' => 'مسار اللغات والتجريبي المصري',
                'name_en' => 'Egyptian Languages Curriculum',
                'country_code' => 'EGY',
                'is_active' => true,
            ],
            [
                'code' => 'general_support',
                'name_ar' => 'مسار التقوية والتأسيس العام',
                'name_en' => 'General Support & Foundation Track',
                'country_code' => 'GEN',
                'is_active' => true,
            ],
        ];

        foreach ($tracks as $track) {
            CurriculumTrack::updateOrCreate(
                ['code' => $track['code']],
                $track
            );
        }

        // 4. Seed Foundational Subjects
        $subjects = [
            ['code' => 'subj_arabic', 'name_ar' => 'اللغة العربية', 'name_en' => 'Arabic Language', 'department' => 'Languages'],
            ['code' => 'subj_english', 'name_ar' => 'اللغة الإنجليزية', 'name_en' => 'English Language', 'department' => 'Languages'],
            ['code' => 'subj_math', 'name_ar' => 'الرياضيات', 'name_en' => 'Mathematics', 'department' => 'Mathematics'],
            ['code' => 'subj_science', 'name_ar' => 'العلوم', 'name_en' => 'Science', 'department' => 'Sciences'],
            ['code' => 'subj_social', 'name_ar' => 'الدراسات الاجتماعية', 'name_en' => 'Social Studies', 'department' => 'Humanities'],
            ['code' => 'subj_physics', 'name_ar' => 'الفيزياء', 'name_en' => 'Physics', 'department' => 'Sciences'],
            ['code' => 'subj_chemistry', 'name_ar' => 'الكيمياء', 'name_en' => 'Chemistry', 'department' => 'Sciences'],
            ['code' => 'subj_biology', 'name_ar' => 'الأحياء', 'name_en' => 'Biology', 'department' => 'Sciences'],
        ];

        foreach ($subjects as $subject) {
            Subject::updateOrCreate(
                ['code' => $subject['code']],
                array_merge($subject, ['is_active' => true])
            );
        }
    }
}
