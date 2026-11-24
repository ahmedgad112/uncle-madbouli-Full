<?php

use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

test('default string length stays within the innodb utf8mb4 index limit', function () {
    expect(Builder::$defaultStringLength)->toBe(191)
        ->and(Builder::$defaultStringLength * 4)->toBeLessThanOrEqual(767);
});

test('activity, notification, role permission, and blind index tables are created', function () {
    expect(Schema::hasTable('activity_logs'))->toBeTrue()
        ->and(Schema::hasColumns('activity_logs', ['subject_type', 'subject_id']))->toBeTrue()
        ->and(Schema::hasTable('notifications'))->toBeTrue()
        ->and(Schema::hasColumns('notifications', ['notifiable_type', 'notifiable_id']))->toBeTrue()
        ->and(Schema::hasTable('role_permissions'))->toBeTrue()
        ->and(Schema::hasColumns('role_permissions', ['role', 'permission']))->toBeTrue()
        ->and(Schema::hasTable('blind_indexes'))->toBeTrue()
        ->and(Schema::hasColumns('blind_indexes', ['indexable_type', 'indexable_id', 'name', 'value']))->toBeTrue();
});

test('mysql index-sensitive migrations use explicit short string columns instead of morphs helpers', function () {
    $activityLogs = (string) file_get_contents(database_path('migrations/2026_07_30_185059_create_activity_logs_table.php'));
    $notifications = (string) file_get_contents(database_path('migrations/2026_07_30_215802_create_notifications_table.php'));
    $rolePermissions = (string) file_get_contents(database_path('migrations/2026_07_30_185101_create_role_permissions_table.php'));
    $blindIndexes = (string) file_get_contents(database_path('migrations/2026_08_13_165938_create_blind_indexes_table.php'));

    foreach ([$activityLogs, $notifications, $blindIndexes] as $migration) {
        expect($migration)
            ->not->toContain('->morphs(')
            ->not->toContain('->nullableMorphs(');
    }

    expect($activityLogs)->toContain("string('subject_type', 64)")
        ->and($activityLogs)->not->toContain("index(['subject_type', 'subject_id'])")
        ->and($notifications)->toContain("string('notifiable_type', 64)")
        ->and($notifications)->not->toContain("index(['notifiable_type', 'notifiable_id'])")
        ->and($rolePermissions)->toContain("string('role', 50)")
        ->and($rolePermissions)->toContain("string('permission', 100)")
        ->and($blindIndexes)->toContain("string('indexable_type', 64)")
        ->and($blindIndexes)->toContain("string('name', 64)")
        ->and($blindIndexes)->toContain("string('value', 64)");
});
