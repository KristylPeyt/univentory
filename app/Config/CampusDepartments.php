<?php

namespace Config;

final class CampusDepartments
{
    public const ALL = 'All departments';

    public const NAMES = [
        'College of Allied Health Sciences',
        'College of Arts and Sciences',
        'College of Business Administration',
        'College of Criminal Justice Education',
        'College of Engineering, Technology, and Architecture',
        'College of Maritime Education',
        'Gullas Law School',
    ];

    public static function selected(mixed $value): string
    {
        return in_array($value, self::NAMES, true) ? $value : '';
    }

    public static function matches(?string $stored, string $selected): bool
    {
        return strcasecmp(trim($stored ?? ''), $selected) === 0;
    }
}
