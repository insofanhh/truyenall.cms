<?php

namespace App\Http\Controllers\APIControllers\V1Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReadingHistoryCollection;
use App\Services\ReadingHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class ReadingHistoryController extends Controller
{
    protected $historyService;
    
    public function __construct(ReadingHistoryService $historyService)
    {
        $this->historyService = $historyService;
    }

    /**
     * Get reading history for the authenticated user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
{
    try {
        $perPage = $request->query('perPage', 10);
        
        // Add debug logs
        Log::debug('Retrieving reading history for user: ' . $request->user()->id);
        
        // Check if user is authenticated
        if (!$request->user()) {
            Log::warning('User not authenticated in reading history controller');
            return response()->json([
                'isSuccess' => false,
                'message' => 'User not authenticated',
                'data' => []
            ], ResponseAlias::HTTP_UNAUTHORIZED);
        }
        
        $history = $this->historyService->getUserHistory($request->user()->id, $perPage);
        
        // Debug the count
        Log::debug('Found ' . $history->count() . ' reading history entries');
        
        return response()->json([
            'isSuccess' => true,
            'message' => 'Reading History',
            'data' => new ReadingHistoryCollection($history),
        ], ResponseAlias::HTTP_OK);
    } catch (Exception $exception) {
        Log::error("Error in ReadingHistoryController::index: " . $exception->getMessage(), [
            'trace' => $exception->getTraceAsString()
        ]);
        
        return response()->json([
            'isSuccess' => false,
            'message' => $exception->getMessage(),
            'data' => []
        ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
    }
}
}