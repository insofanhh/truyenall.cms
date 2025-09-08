<?php

namespace App\Console\Commands;

use App\Models\Story;
use App\Models\Chapter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ChapterUpdateInfo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chapter:update-info
                            {--story_id= : ID của truyện cần cập nhật, để trống để cập nhật tất cả}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cập nhật thông tin chương trong database, bao gồm index và meta';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $storyId = $this->option('story_id');

        if ($storyId) {
            $this->info("Đang cập nhật thông tin chương cho truyện ID: {$storyId}");
            // Cập nhật một truyện cụ thể
            $this->updateChaptersForStory($storyId);
        } else {
            $this->info("Đang cập nhật thông tin chương cho tất cả truyện...");
            // Cập nhật cho tất cả truyện
            $storyCount = Story::count();
            $bar = $this->output->createProgressBar($storyCount);

            Story::chunk(10, function ($stories) use ($bar) {
                foreach ($stories as $story) {
                    $this->updateChaptersForStory($story->id, false);
                    $bar->advance();
                }
            });

            $bar->finish();
            $this->newLine(2);
        }

        $this->info("Đã hoàn thành cập nhật thông tin chương!");
        return 0;
    }

    /**
     * Cập nhật thông tin cho tất cả chương của một truyện
     */
    private function updateChaptersForStory($storyId, $verbose = true)
    {
        // Lấy tất cả chương của truyện, sắp xếp theo ID
        $chapters = Chapter::where('story_id', $storyId)
            ->orderBy('id', 'asc')
            ->get();

        if ($chapters->isEmpty()) {
            if ($verbose) $this->info("Không tìm thấy chương nào cho truyện ID: {$storyId}");
            return;
        }

        if ($verbose) $this->info("Tìm thấy {$chapters->count()} chương cho truyện ID: {$storyId}");

        // Sắp xếp chương theo số thứ tự thực tế trước khi cập nhật index
        $sortedChapters = $chapters->sort(function ($a, $b) {
            $getChapterNumber = function ($title) {
                if (preg_match('/Chương\s+(\d+)/i', $title, $matches)) {
                    return (int) $matches[1];
                }
                return 0;
            };

            $aNum = $getChapterNumber($a->title);
            $bNum = $getChapterNumber($b->title);

            return $aNum - $bNum; // Sắp xếp tăng dần theo số chương
        });

        // Cập nhật index cho tất cả chương
        $index = 1;
        foreach ($sortedChapters as $chapter) {
            $chapter->index = $index++;
            $chapter->save();

            if ($verbose) $this->info("Đã cập nhật index {$chapter->index} cho chương: {$chapter->title}");
        }

        // Cập nhật thông tin chương mới nhất cho truyện (chương có số lớn nhất)
        $getChapterNumber = function ($title) {
            if (preg_match('/Chương\s+(\d+)/i', $title, $matches)) {
                return (int) $matches[1];
            }
            return 0;
        };

        // Tìm chương có số lớn nhất
        $lastChapter = $chapters->sortByDesc(function ($chapter) use ($getChapterNumber) {
            return $getChapterNumber($chapter->title);
        })->first();

        if ($lastChapter) {
            $story = Story::find($storyId);
            if ($story) {
                $meta = $story->meta ?: [];
                $meta['last_chapter_id'] = $lastChapter->id;
                $meta['last_chapter_index'] = $lastChapter->index;
                $meta['last_chapter_title'] = $lastChapter->title;
                $meta['last_chapter_url'] = isset($lastChapter->meta['source']) ? $lastChapter->meta['source'] : null;
                $meta['total_chapters'] = $chapters->count();

                $story->meta = $meta;
                $story->save();

                if ($verbose) $this->info("Đã cập nhật thông tin chương mới nhất cho truyện: {$story->title} (Chương {$getChapterNumber($lastChapter->title)})");
            }
        }
    }
}
