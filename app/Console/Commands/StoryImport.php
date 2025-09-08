<?php

namespace App\Console\Commands;

use App\Models\Story;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class StoryImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'story:import {file : Đường dẫn tới file JSON chứa dữ liệu truyện}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import dữ liệu truyện từ file JSON vào database';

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
            $stories = json_decode($jsonContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error('Lỗi khi phân tích JSON: ' . json_last_error_msg());
                return 1;
            }

            $this->info('Đã tìm thấy ' . count($stories) . ' truyện trong file JSON');
            $bar = $this->output->createProgressBar(count($stories));

            $imported = 0;
            $updated = 0;
            $errors = 0;

            foreach ($stories as $storyData) {
                try {
                    // Kiểm tra nếu truyện đã tồn tại (dựa trên slug)
                    $existingStory = Story::where('slug', $storyData['slug'])->first();

                    if ($existingStory) {
                        // Giữ lại thông tin meta cũ, chỉ cập nhật/thêm các trường mới
                        $mergedMeta = $existingStory->meta ?? [];

                        // Ưu tiên giữ thông tin về chương cuối cùng đã cào nếu có trong dữ liệu mới
                        if (isset($storyData['meta']['last_chapter_url'])) {
                            $mergedMeta['last_chapter_url'] = $storyData['meta']['last_chapter_url'];
                            $mergedMeta['last_chapter_title'] = $storyData['meta']['last_chapter_title'] ?? null;
                        }

                        // Cập nhật các trường meta khác
                        if (isset($storyData['meta'])) {
                            foreach ($storyData['meta'] as $key => $value) {
                                // Không ghi đè lên last_chapter_id và total_chapters vì những trường này được quản lý bởi hệ thống
                                if (!in_array($key, ['last_chapter_id', 'last_chapter_index', 'total_chapters'])) {
                                    $mergedMeta[$key] = $value;
                                }
                            }
                        }

                        // Cập nhật truyện hiện có
                        $existingStory->update([
                            'title' => $storyData['title'],
                            'description' => $storyData['description'],
                            'image' => $storyData['image'],
                            'meta' => $mergedMeta,
                            'is_done' => $storyData['is_done']
                        ]);

                        $updated++;
                    } else {
                        // Tạo truyện mới
                        $story = Story::create([
                            'title' => $storyData['title'],
                            'slug' => $storyData['slug'],
                            'description' => $storyData['description'],
                            'image' => $storyData['image'],
                            'meta' => $storyData['meta'],
                            'likes' => $storyData['likes'] ?? 0,
                            'dislikes' => $storyData['dislikes'] ?? 0,
                            'views' => $storyData['views'] ?? 0,
                            'comments' => $storyData['comments'] ?? 0,
                            'follows' => $storyData['follows'] ?? 0,
                            'is_done' => $storyData['is_done'] ?? false
                        ]);

                        // Xử lý thể loại nếu có
                        if (isset($storyData['meta']['categories']) && is_array($storyData['meta']['categories'])) {
                            $categoryIds = [];

                            foreach ($storyData['meta']['categories'] as $categoryName) {
                                // Tìm hoặc tạo thể loại
                                $slug = $this->makeSlug($categoryName);
                                $category = Category::firstOrCreate(
                                    ['slug' => $slug],
                                    [
                                        'name' => $categoryName,
                                        'description' => 'Thể loại ' . $categoryName // Thêm mô tả mặc định
                                    ]
                                );

                                $categoryIds[] = $category->id;
                            }

                            // Gán thể loại cho truyện
                            if (!empty($categoryIds)) {
                                $story->categories()->sync($categoryIds);
                            }
                        }

                        $imported++;
                    }
                } catch (\Exception $e) {
                    Log::error("Lỗi khi import truyện '{$storyData['title']}': " . $e->getMessage());
                    $errors++;
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->info("Hoàn thành import dữ liệu:");
            $this->info("- Đã thêm mới: {$imported} truyện");
            $this->info("- Đã cập nhật: {$updated} truyện");
            $this->info("- Lỗi: {$errors} truyện");

            return 0;
        } catch (\Exception $e) {
            $this->error('Lỗi không mong muốn: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Tạo slug từ tên thể loại
     */
    private function makeSlug(string $text): string
    {
        // Loại bỏ ký tự utf8 đặc biệt
        $text = mb_strtolower($text, 'UTF-8');

        // Chuyển đổi ký tự tiếng Việt sang không dấu
        $vietnamese = [
            'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
            'è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ',
            'ì','í','ị','ỉ','ĩ',
            'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
            'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ',
            'ỳ','ý','ỵ','ỷ','ỹ',
            'đ'
        ];
        $latin = [
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'e','e','e','e','e','e','e','e','e','e','e',
            'i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u',
            'y','y','y','y','y',
            'd'
        ];

        $text = str_replace($vietnamese, $latin, $text);

        // Chuyển các ký tự không phải chữ cái, số thành dấu gạch ngang
        $text = preg_replace('/[^a-z0-9]+/i', '-', $text);

        // Loại bỏ các dấu gạch ngang dư thừa
        $text = trim($text, '-');
        $text = preg_replace('/-+/', '-', $text);

        if (empty($text)) {
            return 'n-a';
        }

        return $text;
    }
}
