<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTestDatabaseSafety();

        // الاختبارات تتحقق من منطق العمل وتقارن رسائل باللغة الإنجليزية،
        // لذلك نثبت اللغة على الإنجليزية بغض النظر عن لغة المستخدم التجريبي
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        $this->app->setLocale('en-gb');
    }

    /**
     * منح مجموعة صلاحيات كل مسارات لوحة التحكم (system.*) حتى لا تعتمد الاختبارات
     * على بيانات صلاحيات موجودة مسبقاً في قاعدة بيانات المطوّر المحلية.
     */
    protected function grantAllSystemRoutes(int $permissionGroupId): void
    {
        $now = now();
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name || !str_starts_with($name, 'system.')) {
                continue;
            }
            DB::table('permissions')->updateOrInsert(
                ['route_name' => $name, 'permission_group_id' => $permissionGroupId],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    /**
     * Fail-fast safety guard: verifies that no database connection in the testing
     * environment can point to or access the primary development database 'nursery'.
     */
    protected function assertTestDatabaseSafety(): void
    {
        // 1. Force all mysql connections in config to nursery_testing in test environment
        config([
            'database.connections.mysql.database'         => 'nursery_testing',
            'database.connections.mysql_testing.database' => 'nursery_testing',
        ]);

        $defaultConnection = config('database.default');
        $configuredDatabase = config("database.connections.{$defaultConnection}.database");

        // 2. Strict blacklist check: config level
        if ($configuredDatabase === 'nursery') {
            throw new RuntimeException(
                "CRITICAL SAFETY VIOLATION: Test suite attempted to run against primary development database 'nursery'. " .
                "Aborting test execution immediately to protect development data. Ensure phpunit.xml sets DB_DATABASE to 'nursery_testing'."
            );
        }

        foreach (['mysql', 'mysql_testing'] as $conn) {
            $dbName = config("database.connections.{$conn}.database");
            if ($dbName === 'nursery') {
                throw new RuntimeException(
                    "CRITICAL SAFETY VIOLATION: Database connection '{$conn}' is configured to point to 'nursery'. Aborting."
                );
            }
        }

        // 3. Strict whitelist check: config level
        if ($configuredDatabase !== 'nursery_testing') {
            throw new RuntimeException(
                "SAFETY GUARD: Expected testing database 'nursery_testing', but configured database is '{$configuredDatabase}'."
            );
        }

        // 4. Live connection check: verify the actual active PDO database
        $activePdoDb = DB::connection()->getDatabaseName();
        if ($activePdoDb === 'nursery') {
            throw new RuntimeException(
                "CRITICAL SAFETY VIOLATION: Active PDO connection is connected to 'nursery'. Aborting immediately."
            );
        }

        if ($activePdoDb !== 'nursery_testing') {
            throw new RuntimeException(
                "SAFETY GUARD: Expected live PDO connection to 'nursery_testing', but connected to '{$activePdoDb}'."
            );
        }
    }
}
