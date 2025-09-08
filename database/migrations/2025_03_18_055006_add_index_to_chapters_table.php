<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            // Thêm trường index để theo dõi thứ tự của chương
            $table->integer('index')->nullable()->after('story_id');

            // Thêm index để tối ưu hóa truy vấn
            $table->index(['story_id', 'index']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropIndex(['story_id', 'index']);
            $table->dropColumn('index');
        });
    }
};
