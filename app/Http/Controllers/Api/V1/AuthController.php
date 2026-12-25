<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
    ) {}

    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        $isSignIn = $request->boolean('signin');
        $phone = $request->validated('phone');

        if ($isSignIn) {
            $user = User::query()->where('phone', $phone)->first();

            if (! $user) {
                return ApiResponse::error('Account not found for this phone number. Please sign up first.', 404);
            }
        } else {
            // Create new user or refresh details of an unverified signup row.
            $user = User::updateOrCreate(
                ['phone' => $phone],
                [
                    'first_name' => $request->validated('first_name'),
                    'last_name' => $request->validated('last_name'),
                    'email' => $request->validated('email'),
                    'is_verified' => false,
                ],
            );
        }

        $result = $this->otpService->send($user);

        return ApiResponse::success(
            [
                'signin' => $isSignIn,
                ...$result,
            ],
            $isSignIn ? 'OTP sent for sign in.' : 'OTP sent for sign up.',
        );
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $phone = $request->validated('phone');
        $code = $request->validated('otp');

        $user = User::query()->where('phone', $phone)->first();

        if (! $user) {
            return ApiResponse::error('Account not found for this phone number. Please sign up first.', 404);
        }

        $wasUnverified = ! $user->is_verified;
        $verification = $this->otpService->verify($user, $code);

        if (! $verification['valid']) {
            return ApiResponse::error($verification['error'], 422);
        }

        $expiresAt = now()->addMinutes((int) config('sanctum.expiration', 10080));
        $token = $user->createToken('ridematez-mobile', ['*'], $expiresAt)->plainTextToken;

        return ApiResponse::success(
            [
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toIso8601String(),
                'is_new_user' => $wasUnverified,
                'user' => (new UserResource($user->fresh()))->resolve(),
            ],
            $wasUnverified ? 'Account verified successfully.' : 'Signed in successfully.',
            $wasUnverified ? 201 : 200,
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logged out successfully.');
    }
}
