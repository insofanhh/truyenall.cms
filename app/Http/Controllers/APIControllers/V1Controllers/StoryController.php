<?php

namespace App\Http\Controllers\APIControllers\V1Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoryCollection;
use App\Models\Category;
use App\Models\Story;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class StoryController extends Controller
{
    /**
     * Get stories
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->query('perPage', 10);
            $page = $request->query('page', 1);
            $search = $request->query('search', '');
            /**
             * Sort by updatedAt
             *
             * @example asc|desc
             * @default desc
             */
            $sort = $request->query('sort', '');

//            $stories = Story::query();
            $stories = Story::with('categories');

            if ($search) {
                $stories = $stories->where(function ($query) use ($search) {
                    $query->where('title', 'like', '%' . $search . '%');
                });
            }

            if ($sort === 'desc' || $sort === 'asc') {
                $stories = $stories->orderBy('updated_at', $sort);
            } else {
                $stories = $stories->orderBy('updated_at', 'desc');
            }

            $stories = $stories->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Story List',
                'data' => new StoryCollection($stories),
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
     * Get story by category slug
     *
     * @param Request $request
     * @param string $categorySlug
     * @return JsonResponse
     */
    /**
     * Get story by category slug
     *
     * @param Request $request
     * @param string|null $categorySlug
     * @return JsonResponse
     */

    public function showWithCategorySlug(Request $request, ?string $categorySlug = 'all'): JsonResponse
    {
        try {
            $perPage = (int) $request->query('perPage', 10);
            $page = (int) $request->query('page', 1);
            $search = $request->query('search', '');
            $sort = in_array($request->query('sort'), ['asc', 'desc']) ? $request->query('sort') : 'desc';

            $categoryInfo = null;

            // Query building
            if ($categorySlug === 'all') {
                $storiesQuery = Story::with('categories');
            } else {
                // Get stories by category
                $category = Category::where('slug', $categorySlug)->first();

                if (!$category) {
                    return response()->json([
                        'isSuccess' => false,
                        'message' => 'Category not found',
                        'data' => []
                    ], ResponseAlias::HTTP_NOT_FOUND);
                }

                $storiesQuery = $category->stories()->with('categories');

                $categoryInfo = [
                    'name' => $category->name,
                    'description' => $category->description,
                ];
            }

            // Apply search filter if provided
            if ($search) {
                $storiesQuery->where('title', 'like', '%' . $search . '%');
            }

            // Apply sorting
            $storiesQuery->orderBy('views', $sort)
                ->orderBy('updated_at', 'desc');

            // Paginate results
            $stories = $storiesQuery->paginate($perPage, ['*'], 'page', $page);

            // Prepare response data
            $responseData = [
                'stories' => new StoryCollection($stories),
                'pagination' => [
                    'current_page' => $stories->currentPage(),
                    'last_page' => $stories->lastPage(),
                    'per_page' => $stories->perPage(),
                    'total' => $stories->total()
                ]
            ];

            // Add category info if available
            if ($categoryInfo) {
                $responseData['category'] = $categoryInfo;
            }

            return response()->json([
                'isSuccess' => true,
                'message' => 'Story List',
                'data' => $responseData,
            ], ResponseAlias::HTTP_OK);

        } catch (Exception $exception) {
            Log::error('Error fetching stories: ' . $exception->getMessage(), [
                'category_slug' => $categorySlug,
                'trace' => $exception->getTraceAsString()
            ]);

            return response()->json([
                'isSuccess' => false,
                'message' => 'Failed to fetch stories',
                'error' => app()->environment('production') ? 'Server error' : $exception->getMessage(),
                'data' => []
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get completed stories
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getCompletedStories(Request $request): JsonResponse
    {
        try {
            $perPage = $request->query('perPage', 18);
            $page = $request->query('page', 1);
            $search = $request->query('search', '');
            $sort = $request->query('sort', 'desc');

            $stories = Story::where('is_done', true)->with('categories');

            if ($search) {
                $stories->where('title', 'like', '%' . $search . '%');
            }

            if ($sort === 'asc' || $sort === 'desc') {
                $stories->orderBy('updated_at', $sort);
            }

            $stories = $stories->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Completed Story List',
                'data' => new StoryCollection($stories),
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
     * Filter stories based on the number of chapters
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function filterByChapterCount(Request $request): JsonResponse
    {
        try {
            // Validate the filter parameter
            $validator = Validator::make($request->all(), [
                'filter' => 'required|in:under_100,100_500,500_1000,above_1000',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'Invalid filter parameter',
                    'errors' => $validator->errors(),
                ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY);
            }

            $filter = $request->query('filter');
            $perPage = $request->query('perPage', 10);
            $page = $request->query('page', 1);
            $sort = $request->query('sort', 'desc');

            $stories = Story::withCount('chapters')
                           ->with('categories');

            switch ($filter) {
                case 'under_100':
                    $stories->having('chapters_count', '<', 100);
                    break;
                case '100_500':
                    $stories->having('chapters_count', '>=', 100)
                           ->having('chapters_count', '<=', 500);
                    break;
                case '500_1000':
                    $stories->having('chapters_count', '>=', 500)
                        ->having('chapters_count', '<=', 1000);
                    break;
                case 'above_1000':
                    $stories->having('chapters_count', '>', 1000);
                    break;
                default:
                    break;
            }

            if ($sort === 'asc' || $sort === 'desc') {
                $stories->orderBy('updated_at', $sort);
            } else {
                $stories->orderBy('updated_at', 'desc');
            }

            $stories = $stories->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'isSuccess' => true,
                'message' => 'Stories filtered by chapter count: ' . $filter,
                'data' => new StoryCollection($stories),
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
