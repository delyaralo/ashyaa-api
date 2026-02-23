<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OTPService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private OTPService $otpService,
    ) {}

    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|regex:/^\+964[0-9]{10}$/',
        ]);

        try {
            $this->otpService->send($request->phone);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 429);
        }

        return response()->json(['message' => 'OTP sent successfully.']);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|regex:/^\+964[0-9]{10}$/',
            'code' => 'required|string|size:6',
        ]);

        if (!$this->otpService->verify($request->phone, $request->code)) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        $user = User::firstOrCreate(
            ['phone' => $request->phone],
            [
                'name' => '',
                'lang' => 'ku',
            ]
        );

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
            'is_new' => $user->wasRecentlyCreated,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
