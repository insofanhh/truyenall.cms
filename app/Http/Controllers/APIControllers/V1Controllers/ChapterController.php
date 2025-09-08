<?php

namespace App\Http\Controllers\APIControllers\V1Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChapterCollection;
use App\Http\Resources\ChapterResource;
use App\Models\Chapter;
use App\Models\Story;
use App\Services\ReadingHistoryService;
use App\Services\ViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class ChapterController extends Controller
{
    protected $viewService;
    protected $historyService;
    
    public function __construct(ViewService $viewService, ReadingHistoryService $historyService)
    {
        $this->viewService = $viewService;
        $this->historyService = $historyService;
    }

    /**
     * Get chapters
     *
     * @param Request $request
     * @param string $slug
     * @return JsonResponse
     */
    public function index(Request $request, string $slug): JsonResponse
    {
        if (empty($slug)) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Story not found',
                'data' => []
            ], ResponseAlias::HTTP_NOT_FOUND);
        }

        try {
            $perPage = $request->query('perPage', 50);
            $page = $request->query('page', 1);
            $sort = $request->query('sort', 'asc');

            // Validate sort direction
            if (!in_array($sort, ['asc', 'desc'])) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'Order direction must be "asc" or "desc".',
                    'data' => []
                ], ResponseAlias::HTTP_BAD_REQUEST);
            }

            $story = Story::with('categories')->where('slug', $slug)->first();

            if (!$story) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'Story not found',
                    'data' => []
                ], ResponseAlias::HTTP_NOT_FOUND);
            }

            $chapters = Chapter::where('story_id', $story->id)
                ->with('story') // Eager-load the story relationship
                ->orderBy('created_at', $sort)
                ->paginate($perPage, ['*'], 'page', $page);

            $data = new ChapterCollection($chapters);
            $data->story = $story; // Explicitly pass the story object

            return response()->json([
                'isSuccess' => true,
                'message' => 'Chapter List',
                'data' => $data,
            ], ResponseAlias::HTTP_OK);
        } catch (Exception $exception) {
            Log::error("Error in ChapterController::index: " . $exception->getMessage(), [
                'slug' => $slug,
                'trace' => $exception->getTraceAsString()
            ]);
            return response()->json([
                'isSuccess' => false,
                'message' => $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_FORBIDDEN);
        }
    }

    /**
     * Get chapter details by storySlug and chapterSlug
     *
     * @param Request $request
     * @param string $storySlug
     * @param string $chapterSlug
     * @return JsonResponse
     */
public function show(Request $request, string $storySlug, string $chapterSlug): JsonResponse
{
    try {
        $story = Story::where('slug', $storySlug)->first();

        if (!$story) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Story not found',
                'data' => []
            ], ResponseAlias::HTTP_NOT_FOUND);
        }

        $chapter = Chapter::where('story_id', $story->id)
            ->where('slug', $chapterSlug)
            ->first();

        if (!$chapter) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Chapter not found',
                'data' => []
            ], ResponseAlias::HTTP_NOT_FOUND);
        }

        $visitorId = $request->user()
            ? 'user_' . $request->user()->id
            : 'ip_' . md5($request->ip() . $request->header('User-Agent', 'unknown'));
        $this->viewService->incrementStoryView($story->id, $visitorId);

        $user = auth('sanctum')->user();
            
            if ($user) {
                try {
                    $this->historyService->recordHistory(
                        $user,
                        $story,
                        $chapter->id,
                        $chapter->slug
                    );
                    
                } catch (Exception $e) {
                    Log::error("Failed to record reading history in controller: " . $e->getMessage(), [
                        'user_id' => $user->id,
                        'story_id' => $story->id,
                        'chapter_number' => $chapter->id,
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            } else {
                Log::info("User not authenticated, skipping reading history");
            }

        $lastChapterNumber = Chapter::where('story_id', $story->id)->count();

        return response()->json([
            'isSuccess' => true,
            'message' => 'Chapter Details',
            'data' => [
                'chapter' => new ChapterResource($chapter),
                'story' => $story->title,
                'lastChapterNumber' => $lastChapterNumber,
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
}
