<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * يتأكد أن كل نص إنجليزي يمر عبر __() / trans() / @lang في الكود له ترجمة في resources/lang/ar.json
 * حتى لا تظهر كلمات إنجليزية في النسخة العربية عند إضافة شاشات جديدة.
 */
class ArabicTranslationCoverageTest extends TestCase
{
    /** نصوص تقنية لا تحتاج ترجمة */
    private const IGNORED = ['lat', 'lng', 'true', 'false', 'name@example.com', '05xxxxxxxx', 'elnemr'];

    public function test_every_english_translation_key_has_an_arabic_translation(): void
    {
        $root = dirname(__DIR__, 2);
        $ar = json_decode(file_get_contents($root . '/resources/lang/ar.json'), true);
        $this->assertIsArray($ar, 'resources/lang/ar.json is not valid JSON');

        $pattern = '/(?:\b__|\btrans|@lang|\btrans_choice)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\$]|\\\\.)*)")/';
        $missing = [];

        foreach (['app', 'resources/views'] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));
            foreach ($files as $file) {
                if (!str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                preg_match_all($pattern, file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);
                foreach ($matches as $m) {
                    $key = ($m[1] ?? '') !== '' ? str_replace("\\'", "'", $m[1]) : stripslashes($m[2] ?? '');
                    if ($key === '' || !preg_match('/[A-Za-z]/', $key) || in_array($key, self::IGNORED, true)) {
                        continue;
                    }
                    if (preg_match('/[\x{0600}-\x{06FF}]/u', $key)) {
                        continue; // نص عربي أصلاً
                    }
                    if (!array_key_exists($key, $ar)) {
                        $missing[$key] = str_replace($root . '/', '', $file->getPathname());
                    }
                }
            }
        }

        $this->assertSame([], $missing, "Missing Arabic translations in resources/lang/ar.json:\n" . print_r($missing, true));
    }
}
