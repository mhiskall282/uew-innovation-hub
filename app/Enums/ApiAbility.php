<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a personal access token may read. Each account type can only create
 * tokens with abilities that match data it already sees in the browser.
 */
enum ApiAbility: string
{
    case ProfileRead = 'profile:read';
    case NotificationsRead = 'notifications:read';
    case ApplicationsRead = 'applications:read';
    case ProjectsRead = 'projects:read';

    public function label(): string
    {
        return match ($this) {
            self::ProfileRead => 'Read your profile',
            self::NotificationsRead => 'Read your notifications',
            self::ApplicationsRead => 'Read your programme applications and their status',
            self::ProjectsRead => "Read your organisation's projects, progress and reports",
        };
    }

    /** @return list<self> abilities an account of this role may grant */
    public static function forRole(Role $role): array
    {
        return match ($role) {
            Role::Member => [self::ProfileRead, self::NotificationsRead, self::ApplicationsRead],
            Role::Partner => [self::ProfileRead, self::NotificationsRead, self::ProjectsRead],
            default => [self::ProfileRead, self::NotificationsRead],
        };
    }
}
