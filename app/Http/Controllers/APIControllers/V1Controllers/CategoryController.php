<?php

namespace App\Http\Controllers\APIControllers\V1Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class CategoryController extends Controller
{
    /**
     * Get categories
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $categories = Category::all();
            return response()->json([
                'isSuccess' => true,
                'message' => 'Category List',
                'data' => CategoryResource::collection($categories),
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
