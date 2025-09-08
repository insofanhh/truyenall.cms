<?php

namespace App\Http\Controllers\APIControllers\V1Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\UserOtp;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class AuthController extends Controller
{
    /**
     * Login
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Validation Error',
                /**
                 * @var array
                 */
                'data' => $validator->errors()->toArray()
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $user = User::where('email', $request->input('email', ''))->first();
        if (!$user || !Auth::attempt($validator->getData())) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'The provided credentials are incorrect.',
                'data' => []
            ], ResponseAlias::HTTP_UNAUTHORIZED);
        }

        try {
            $user->tokens()->delete();
            $token = $user->createToken('auth_token', ['*'], now()->addMonth())->plainTextToken;

            return response()->json([
                'isSuccess' => true,
                'message' => 'Login Successful',
                'data' => [
                    'token' => $token,
                    /**
                     * @var int
                     */
                    'tokenExpiredAt' => 60 * 60 * 24 * 30,
                    'user' => new UserResource($user)
                ]
            ], ResponseAlias::HTTP_OK);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }

    /**
     * Register
     *
     * After register will send OTP to your mail.
     * You need confirm OTP before using app.
     * @param Request $request
     * @return JsonResponse
     * @unauthenticated
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'confirm_password' => 'required|string|min:6|same:password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Validation Error',
                /**
                 * @var array
                 */
                'data' => $validator->errors()->toArray()
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password)
            ]);

            // Create new record in model UserOtp
            UserOtp::create([
                'user_id' => $user->id,
                'otp' => Str::upper(Str::random(6))
            ]);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Registration Successful',
                'data' => [
                    'token' => $user->createToken('validate_register', ['validate_email'])->plainTextToken,
                    'user' => new UserResource($user)
                ]
            ], responseAlias::HTTP_CREATED);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }

    /**
     * Verify email.
     *
     * You need verify email before using.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function verify(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Validation Error',
                /**
                 * @var array
                 */
                'data' => $validator->errors()->toArray()
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $user = $request->user();
        if ($user->tokenCant('validate_email')) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Token invalid',
                'data' => []
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        try {
            $otp = UserOtp::where('user_id', $user->id)->where('otp', $request->otp)->first();

            if (!$otp) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'Invalid OTP',
                    'data' => []
                ], ResponseAlias::HTTP_BAD_REQUEST);
            }

            $user->update([
                'email_verified_at' => now(),
                'active' => true
            ]);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Verify Successful',
                'data' => []
            ], ResponseAlias::HTTP_OK);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }

    /**
     * Find mail & send OTP
     *
     * Find mail to forgot password function.
     * @param Request $request
     * @return JsonResponse
     */
    public function find(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Validation Error',
                /**
                 * @var array
                 */
                'data' => $validator->errors()->toArray()
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        try {
            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'The provided credentials are incorrect.',
                    'data' => []
                ], ResponseAlias::HTTP_UNAUTHORIZED);
            }

            UserOtp::create([
                'user_id' => $user->id,
                'otp' => Str::upper(Str::random(6)),
                'type' => 'change_password'
            ]);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Sent Otp Successful',
                'data' => [
                    'token' => $user->createToken('validate_forgot_password', ['forgot_password'])->plainTextToken,
                    'user' => new UserResource($user)
                ]
            ], ResponseAlias::HTTP_OK);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }

    /**
     * Forgot password
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function forgot(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|min:6',
            'password' => 'required|string|min:6',
            'confirm_password' => 'required|string|min:6|same:password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Validation Error',
                /**
                 * @var array
                 */
                'data' => $validator->errors()->toArray()
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        try {
            $user = $request->user();

            $otp = UserOtp::where('user_id', $user->id)->where('otp', $request->otp)->where('type', 'change_password')->first();
            if (!$otp) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'Invalid OTP',
                    'data' => []
                ], ResponseAlias::HTTP_BAD_REQUEST);
            }

            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Update Password Successful',
                'data' => []
            ], ResponseAlias::HTTP_OK);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }

    /**
     * Logout
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            # Get user
            $request->user()->tokens()->delete();

            return response()->json([
                'isSuccess' => true,
                'message' => 'Logout Successful',
                'data' => []
            ], ResponseAlias::HTTP_OK);
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }
}
