<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ReadingHistoryCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection->map(function ($item) {
                return [
                    'id' => $item->id,
                    'story' => [
                        'id' => $item->story->id,
                        'title' => $item->story->title,
                        'slug' => $item->story->slug,
                        'image' => $item->story->image,
                        'categories' => $item->story->categories->take(2)->map(function ($category) {
                            return [
                                'name' => $category->name,
                                'slug' => $category->slug,
                            ];
                        })->toArray(),
                    ],
                    'chapter_slug' => $item->chapter_slug,
                    'last_read_at' => $item->updated_at->format('Y-m-d H:i:s'),
                ];
            }),
            'pagination' => [
                'total' => $this->resource->total(),
                'count' => $this->resource->count(),
                'per_page' => $this->resource->perPage(),
                'current_page' => $this->resource->currentPage(),
                'total_pages' => $this->resource->lastPage()
            ],
        ];
    }
}
