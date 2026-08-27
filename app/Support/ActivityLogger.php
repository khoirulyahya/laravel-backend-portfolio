<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public static function log(
        string $action,
        ?User $user = null,
        ?Organization $organization = null,
        ?Model $subject = null,
        array $properties = [],
    ): ActivityLog {
        return ActivityLog::query()->create([
            'organization_id' => $organization?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
        ]);
    }
}
