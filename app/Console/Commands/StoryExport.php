<?php

namespace App\Console\Commands;

use App\Models\Story;
use Illuminate\Console\Command;

class StoryExport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'story:export {file : Đường dẫn tới file JSON để xuất dữ liệu truyện}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Xuất dữ liệu truyện từ database ra file JSON để phục vụ cho việc cào dữ liệu mới';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');

        $this->info("Đang xuất dữ liệu truyện ra file: {$filePath}");

        try {
            // Lấy tất cả truyện cùng với thông tin chương mới nhất
            $stories = Story::with(['chapters' => function($query) {
                $query->latest('id')->limit(1);
            }])->get();

            $exportData = [];

            foreach ($stories as $story) {
                $storyData = $story->toArray();

                // Thêm trường last_chapter_id và last_chapter_index vào meta
                if (!isset($storyData['meta'])) {
                    $storyData['meta'] = [];
                }

                // Lấy chương mới nhất nếu có
                $lastChapter = $story->chapters->first();
                if ($lastChapter) {
                    $storyData['meta']['last_chapter_id'] = $lastChapter->id;
                    $storyData['meta']['last_chapter_index'] = $lastChapter->index ?? 0;
                    $storyData['meta']['last_chapter_title'] = $lastChapter->title;
                    $storyData['meta']['last_chapter_url'] = isset($lastChapter->meta['source']) ? $lastChapter->meta['source'] : null;
                }

                // Đếm tổng số chương
                $storyData['meta']['total_chapters'] = $story->chapters()->count();

                $exportData[] = $storyData;
            }

            // Lưu dữ liệu ra file JSON
            file_put_contents($filePath, json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $this->info("Đã xuất thành công dữ liệu của " . count($exportData) . " truyện ra file.");

            return 0;
        } catch (\Exception $e) {
            $this->error('Lỗi khi xuất dữ liệu: ' . $e->getMessage());
            return 1;
        }
    }
}
