<?php

namespace App\Services;

use App\Models\ReadingHistory;
use App\Models\Story;
use App\Models\User;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReadingHistoryService
{
    /**
     * Record reading history for a user
     *
     * @param User $user
     * @param Story $story
     * @param int $chapterNumber
     * @param string $chapterSlug
     * @return void
     */
    public function recordHistory(User $user, Story $story, int $chapterNumber, string $chapterSlug): void
    {
        try {
            Log::info("Recording reading history", [
                'user_id' => $user->id,
                'story_id' => $story->id,
                'chapter_number' => $chapterNumber,
                'chapter_slug' => $chapterSlug
            ]);
    
            $history = ReadingHistory::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'story_id' => $story->id,
                ],
                [
                    'chapter_number' => $chapterNumber,
                    'chapter_slug' => $chapterSlug,
                ]
            );
    
            Log::info("Reading history recorded successfully", [
                'history_id' => $history->id,
                'created' => $history->wasRecentlyCreated
            ]);
        } catch (Exception $e) {
            Log::error("Failed to record reading history: " . $e->getMessage(), [
                'user_id' => $user->id,
                'story_id' => $story->id,
                'chapter_number' => $chapterNumber,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Get reading history for a user
     *
     * @param string $userId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getUserHistory(string $userId, int $perPage = 10): LengthAwarePaginator
    {

        $history = ReadingHistory::where('user_id', $userId)
        ->with(['story:id,title,slug,image', 'story.categories:id,name,slug'])
        ->orderBy('updated_at', 'desc')
        ->paginate($perPage);

        return $history;
    }
}