<?php

namespace App\Http\Controllers\APIControllers\V1Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class UserController extends Controller
{
    /**
     * Get information user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            return response()->json([
                'isSuccess' => true,
                'message' => 'Get User',
                'data' => new UserResource($user)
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
