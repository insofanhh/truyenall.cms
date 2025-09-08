<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $inserts = [
            [
                'name' => 'Chưa phân loại',
                'slug' => 'chua-phan-loai',
                'description' => 'Danh sách truyện chưa phân loại',
                'meta' => json_encode([
                    'title' => 'Chưa phân loại',
                    'description' => 'Danh sách truyện chưa phân loại',
                    'keywords' => 'truyenall',
                    'image' => '',
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        Category::insert($inserts);
    }
}
