<?php

namespace App\Jobs;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class UnlockUserJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $userId) {}

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (! $user || $user->locked_at === null) {
            return;
        }

        if ($user->locked_at->isFuture()) {
            return;
        }

        $user->update([
            'locked_at' => null,
            'failed_login_attempts' => 0,
        ]);

        ActivityLogger::log('user.unlocked', $user, null, $user);
    }
}
