<?php

namespace App\Services\Auth;

use App\Jobs\UnlockUserJob;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(string $name, string $email, string $password, string $organizationName): User
    {
        return DB::transaction(function () use ($name, $email, $password, $organizationName) {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $organization = Organization::query()->create([
                'name' => $organizationName,
                'slug' => Str::slug($organizationName).'-'.Str::lower(Str::random(6)),
            ]);

            $ownerRole = Role::query()->where('name', 'owner')->firstOrFail();

            $organization->users()->attach($user->id, ['role_id' => $ownerRole->id]);

            ActivityLogger::log('user.registered', $user, $organization, $user);

            return $user->fresh();
        });
    }

    public function attemptLogin(string $email, string $password, ?string $deviceId, ?string $userAgent): User
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        if ($user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => ['Account is temporarily locked. Try again later.'],
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            $this->recordFailedAttempt($user);

            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $user->update([
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ]);

        $this->trackSession($user, $deviceId, $userAgent);

        ActivityLogger::log('user.login', $user, null, $user);

        return $user;
    }

    protected function recordFailedAttempt(User $user): void
    {
        $user->increment('failed_login_attempts');
        $user->refresh();

        $maxAttempts = (int) config('opsledger.max_login_attempts', 5);

        if ($user->failed_login_attempts >= $maxAttempts) {
            $lockoutMinutes = (int) config('opsledger.lockout_minutes', 15);
            $user->update(['locked_at' => now()->addMinutes($lockoutMinutes)]);
            UnlockUserJob::dispatch($user->id)->delay(now()->addMinutes($lockoutMinutes));
            ActivityLogger::log('user.locked', $user, null, $user, ['attempts' => $user->failed_login_attempts]);
        }
    }

    protected function trackSession(User $user, ?string $deviceId, ?string $userAgent): void
    {
        $deviceId = $deviceId ?: Str::uuid()->toString();
        $maxSessions = config('opsledger.max_active_sessions');

        $activeSessions = UserSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->orderBy('last_seen_at')
            ->get();

        if ($activeSessions->count() >= $maxSessions && ! $activeSessions->contains('device_id', $deviceId)) {
            $activeSessions->first()?->update(['revoked_at' => now()]);
        }

        UserSession::query()->updateOrCreate(
            ['user_id' => $user->id, 'device_id' => $deviceId],
            [
                'user_agent' => $userAgent,
                'last_seen_at' => now(),
                'revoked_at' => null,
            ]
        );
    }
}
