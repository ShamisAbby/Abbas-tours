<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Support\Facades\Log;

/** Audit trail of administrator actions (System → Activity log). */
final class Activity
{
    public static function log(string $action, string $description = '', ?string $subjectType = null, ?int $subjectId = null, ?Admin $admin = null): void
    {
        $admin ??= admin();
        try {
            ActivityLog::query()->create([
                'admin_id' => $admin?->id,
                'admin_name' => $admin?->name ?? 'System',
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'description' => mb_substr($description, 0, 500),
            ]);
        } catch (\Throwable $e) {
            Log::error('Activity log failed: '.$e->getMessage());
        }
    }
}
