<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Handle user login.
     */
    public function login(LoginRequest $request)
    {
        try {
            // 1. Get validated data from LoginRequest
            $credentials = $request->validated();

            // 2. Find user
            $user = User::where('email', $credentials['email'])->first();

            // 3. Verify password
            if (!$user || !Hash::check($credentials['password'], $user->password)) {
                return $this->errorResponse('Invalid credentials provided.', 401);
            }

            // 4. Create Sanctum token
            $token = $user->createToken('api_token')->plainTextToken;

            // 5. Success response
            return $this->successResponse([
                'token' => $token,
                'user'  => $user
            ], 'Login successful.');
        } catch (\Exception $e) {
            // Log the error for internal tracking
            Log::error('Login error: ' . $e->getMessage());

            return $this->errorResponse('An unexpected error occurred during login.', 500);
        }
    }

    /**
     * Handle user logout.
     */
    public function logout()
    {
        try {
            // Revoke the current user's token
            auth()->user()->currentAccessToken()->delete();

            return $this->successResponse(null, 'Logged out successfully.');
        } catch (\Exception $e) {
            Log::error('Logout error: ' . $e->getMessage());
            return $this->errorResponse('Failed to logout.', 500);
        }
    }
}
