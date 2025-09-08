<?php

namespace App\Console\Commands;

use App\Models\Story;
use App\Models\Chapter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ChapterImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chapter:import {file : Đường dẫn tới file JSON chứa dữ liệu chương}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import dữ liệu chương từ file JSON vào database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');

        if (!file_exists($filePath)) {
            $this->error("File không tồn tại: {$filePath}");
            return 1;
        }

        $this->info("Đang đọc dữ liệu từ file: {$filePath}");

        try {
            $jsonContent = file_get_contents($filePath);
            $chapters = json_decode($jsonContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error('Lỗi khi phân tích JSON: ' . json_last_error_msg());
                return 1;
            }

            $this->info('Đã tìm thấy ' . count($chapters) . ' chương trong file JSON');
            $bar = $this->output->createProgressBar(count($chapters));

            $imported = 0;
            $updated = 0;
            $errors = 0;

            foreach ($chapters as $chapterData) {
                try {
                    // Kiểm tra nếu không có story_id thì tìm ID dựa trên tiêu đề truyện
                    if (empty($chapterData['story_id']) || $chapterData['story_id'] == 0) {
                        if (!empty($chapterData['story_title'])) {
                            $story = Story::where('title', $chapterData['story_title'])->first();
                            if ($story) {
                                $chapterData['story_id'] = $story->id;
                            } else {
                                throw new \Exception("Không tìm thấy truyện với tiêu đề: {$chapterData['story_title']}");
                            }
                        } else {
                            throw new \Exception("Thiếu thông tin story_id hoặc story_title");
                        }
                    }

                    // Xóa trường story_title nếu có (vì không thuộc về bảng chapters)
                    if (isset($chapterData['story_title'])) {
                        unset($chapterData['story_title']);
                    }

                    // Xử lý trường index nếu không có
                    if (empty($chapterData['index'])) {
                        // Lấy index lớn nhất hiện tại của các chương thuộc truyện này
                        $maxIndex = Chapter::where('story_id', $chapterData['story_id'])->max('index') ?? 0;
                        // Gán giá trị index = max + 1
                        $chapterData['index'] = $maxIndex + 1;
                    }

                    // Kiểm tra nếu chương đã tồn tại (dựa trên slug)
                    $existingChapter = Chapter::where('slug', $chapterData['slug'])->first();

                    if ($existingChapter) {
                        // Cập nhật chương hiện có
                        $existingChapter->update([
                            'title' => $chapterData['title'],
                            'content' => $chapterData['content'],
                            'meta' => $chapterData['meta'] ?? null
                        ]);

                        $updated++;
                    } else {
                        // Tạo chương mới
                        Chapter::create([
                            'story_id' => $chapterData['story_id'],
                            'title' => $chapterData['title'],
                            'slug' => $chapterData['slug'],
                            'content' => $chapterData['content'],
                            'meta' => $chapterData['meta'] ?? null
                        ]);

                        $imported++;
                    }
                } catch (\Exception $e) {
                    Log::error("Lỗi khi import chương '{$chapterData['title']}': " . $e->getMessage());
                    $errors++;
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->info("Hoàn thành import dữ liệu chương:");
            $this->info("- Đã thêm mới: {$imported} chương");
            $this->info("- Đã cập nhật: {$updated} chương");
            $this->info("- Lỗi: {$errors} chương");

            return 0;
        } catch (\Exception $e) {
            $this->error('Lỗi không mong muốn: ' . $e->getMessage());
            return 1;
        }
    }
}
