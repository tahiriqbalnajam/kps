<?php

namespace App\Support;

use App\Models\Settings;
use Illuminate\Http\Request;

/**
 * The class a teacher may work with when "Show diary of all classes to
 * teachers" is turned off in Settings → Teacher Settings.
 *
 * Returns null when the request is not from a teacher, or when the setting
 * allows all classes. A teacher with no class assigned gets 0, which matches
 * no rows and no dropdown options.
 */
class TeacherDiaryScope
{
    public static function classId(Request $request): ?int
    {
        // Fall back to the Sanctum guard so the restriction still applies on
        // routes without the auth middleware (e.g. a stale route cache).
        $user = $request->user() ?: auth('sanctum')->user();

        if (!$user || !$user->hasRole('teacher')) {
            return null;
        }

        $setting = Settings::where('setting_key', 'teacher_diary_all_classes')->value('setting_value');

        // Missing setting keeps the previous behaviour: teachers see all classes.
        $allClasses = $setting === null ? true : filter_var($setting, FILTER_VALIDATE_BOOLEAN);

        if ($allClasses) {
            return null;
        }

        return (int) ($user->teacher?->class_id ?? 0);
    }
}
