<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class DashboardState
{
    private const VERSION_KEY = 'dashboard:version';

    /**
     * @var array<int, string>
     */
    private const PAYLOAD_SCOPES = [
        'books-students-issues',
        'books-students-no-issues',
        'books-no-students-issues',
        'books-no-students-no-issues',
        'no-books-students-issues',
        'no-books-students-no-issues',
        'no-books-no-students-issues',
        'no-books-no-students-no-issues',
    ];

    public static function currentVersion(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function touch(): int
    {
        if (! Cache::has(self::VERSION_KEY)) {
            Cache::forever(self::VERSION_KEY, 1);
            return 1;
        }

        $previousVersion = self::currentVersion();
        $nextVersion = (int) Cache::increment(self::VERSION_KEY);

        self::prunePayloadVersion($previousVersion);

        return $nextVersion;
    }

    public static function payloadCacheKey(int $version, string $scope): string
    {
        return "dashboard:payload:v{$version}:{$scope}";
    }

    private static function prunePayloadVersion(int $version): void
    {
        foreach (self::PAYLOAD_SCOPES as $scope) {
            Cache::forget(self::payloadCacheKey($version, $scope));
        }
    }
}
