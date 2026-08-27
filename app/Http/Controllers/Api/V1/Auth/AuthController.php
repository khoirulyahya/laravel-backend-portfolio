<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserSessionResource;
use App\Models\UserSession;
use App\Services\Auth\AuthService;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->string('organization_name')->toString(),
        );

        $token = JWTAuth::fromUser($user);

        return $this->success([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => new UserResource($user->load('organizations')),
        ], 'Registration successful.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->attemptLogin(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->input('device_id'),
            $request->userAgent(),
        );

        $token = JWTAuth::fromUser($user);

        return $this->success([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => new UserResource($user->load('organizations')),
        ], 'Login successful.');
    }

    public function refresh(): JsonResponse
    {
        $token = JWTAuth::parseToken()->refresh();

        return $this->success([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ], 'Token refreshed.');
    }

    public function logout(): JsonResponse
    {
        JWTAuth::parseToken()->invalidate();
        ActivityLogger::log('user.logout', auth()->user());

        return $this->success(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()->load('organizations')));
    }

    public function sessions(Request $request): JsonResponse
    {
        $sessions = UserSession::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_seen_at')
            ->get();

        return $this->success(UserSessionResource::collection($sessions));
    }

    public function revokeSession(Request $request, UserSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403);
        }

        $session->update(['revoked_at' => now()]);

        return $this->success(null, 'Session revoked.');
    }
}
