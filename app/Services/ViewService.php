<?php

namespace App\Services;

use App\Models\Story;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class ViewService
{
    /**
     * Increment view count for a story
     * Uses optimized approach with caching
     *
     * @param int $storyId
     * @param string $visitorId IP or user identifier
     * @return void
     */
    public function incrementStoryView(int $storyId, string $visitorId): void
    {
        try {
            // Sanitize visitor ID to avoid cache key issues
            $safeVisitorId = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $visitorId);
            $cacheKey = "story_view:{$storyId}:{$safeVisitorId}";
            $expirationInSeconds = 3600;

            Log::debug("Checking view for story ID: {$storyId}, visitor: {$safeVisitorId}");

            // Only count view if this visitor hasn't viewed this story recently
            if (!Cache::has($cacheKey)) {
                Log::debug("New view recorded for story ID: {$storyId}");

                // Store in cache that this visitor viewed this story
                Cache::put($cacheKey, true, $expirationInSeconds);

                // Immediately increment view count in database
                // This is simpler and more reliable than batch processing
                DB::table('stories')
                    ->where('id', $storyId)
                    ->increment('views', 1);

                // Optional: For high traffic sites, you can still batch using a simple counter cache
                $this->batchIfNeeded($storyId);
            }
        } catch (Exception $e) {
            Log::error("Error recording view: " . $e->getMessage(), [
                'storyId' => $storyId,
                'visitorId' => $visitorId,
                'trace' => $e->getTraceAsString()
            ]);

            // Fallback - try to increment view directly
            try {
                DB::table('stories')
                    ->where('id', $storyId)
                    ->increment('views', 1);
            } catch (Exception $inner) {
                Log::error("Fallback view increment failed: " . $inner->getMessage());
            }
        }
    }

    /**
     * Batch processing for high traffic sites
     *
     * @param int $storyId
     * @return void
     */
    private function batchIfNeeded(int $storyId): void
    {
        try {
            // Use cache to track pending batch counts
            $batchKey = "story_view_batch:{$storyId}";
            $currentBatch = Cache::get($batchKey, 0);
            $newBatch = $currentBatch + 1;
            Cache::put($batchKey, $newBatch, 300); // 5 minutes

            // Process batch if we reach threshold or based on probability
            if ($newBatch >= 10 || random_int(1, 100) <= 5) {
                // Reset batch count
                $count = Cache::get($batchKey, 0);
                if ($count > 1) {
                    Cache::forget($batchKey);

                    // Add additional views (we already added 1, so add count-1)
                    if ($count > 1) {
                        DB::table('stories')
                            ->where('id', $storyId)
                            ->increment('views', $count - 1);
                    }
                }
            }
        } catch (Exception $e) {
            Log::error("Error in batch processing: " . $e->getMessage());
        }
    }
}
