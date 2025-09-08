<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class CrawlStories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'story:crawl 
                            {--limit=30 : Số lượng truyện tối đa cần cào} 
                            {--pages=2 : Số trang cần cào}
                            {--chapters=5 : Số chương tối đa cần cào cho mỗi truyện, 0 để không cào chương, -1 để cào tất cả chương}
                            {--all-chapters : Cào tất cả các chương cho mỗi truyện}
                            {--update-chapter-info : Cập nhật thông tin chương trong truyện}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cào dữ liệu truyện và chương từ truyenfull.vision và lưu vào database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limit = $this->option('limit');
        $pages = $this->option('pages');
        $chapters = $this->option('chapters');
        $allChapters = $this->option('all-chapters');
        $updateChapterInfo = $this->option('update-chapter-info');

        // Nếu có tùy chọn --all-chapters, đặt chapters = -1
        if ($allChapters) {
            $chapters = -1;
        }

        $this->info("Bắt đầu cào dữ liệu truyện từ truyenfull.vision...");
        $this->info("Số trang cần cào: $pages");
        $this->info("Số lượng truyện tối đa: $limit");
        
        if ($chapters == -1 || $allChapters) {
            $this->info("Sẽ cào tất cả các chương cho mỗi truyện");
        } else {
            $this->info("Số chương tối đa mỗi truyện: $chapters" . ($chapters <= 0 ? " (không cào chương)" : ""));
        }

        // Đường dẫn tới script Node.js
        $scriptPath = base_path('scripts/crawl_truyenfull.js');

        // Kiểm tra nếu script tồn tại
        if (!file_exists($scriptPath)) {
            $this->error("Không tìm thấy script cào dữ liệu: $scriptPath");
            return 1;
        }

        // Tạo và chạy process
        $processArgs = [
            'node', 
            $scriptPath, 
            "--limit={$limit}",
            "--pages={$pages}",
            "--chapters={$chapters}"
        ];

        // Thêm tùy chọn --all-chapters nếu cần
        if ($allChapters) {
            $processArgs[] = "--all-chapters";
        }

        // Thêm tùy chọn --update-chapter-info nếu cần
        if ($updateChapterInfo) {
            $processArgs[] = "--update-chapter-info";
        }

        $process = new Process($processArgs);

        // Hiển thị output theo từng dòng
        $process->setTimeout(null); // Không giới hạn thời gian chạy
        
        try {
            $this->info("Đang chạy script cào dữ liệu...");
            
            $process->run(function ($type, $buffer) {
                // Hiển thị output từ script
                $this->output->write($buffer);
            });
            
            if (!$process->isSuccessful()) {
                throw new \Exception("Script trả về mã lỗi: " . $process->getExitCode());
            }
            
            $this->info("Hoàn thành cào dữ liệu truyện và chương!");
            return 0;
        } catch (\Exception $e) {
            $this->error("Lỗi khi chạy script: " . $e->getMessage());
            return 1;
        }
    }
}
