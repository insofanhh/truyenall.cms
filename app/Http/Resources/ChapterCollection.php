<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ChapterCollection extends ResourceCollection
{
    public $story;

    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->collection->isEmpty()) {
            return [
                'story' => $this->story ? [
                    'title' => $this->story->title,
                    'slug' => $this->story->slug,
                    'description' => $this->story->description,
                    'image' => $this->story->image,
                    'isDone' => $this->story->is_done,
                    'categories' => $this->story->categories->map(function ($category) {
                        return [
                            'name' => $category->name,
                            'slug' => $category->slug,
                        ];
                    })->toArray(),
                ] : null,
                'list' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'total' => 1,
                ],
                'links' => [
                    'first' => "http://127.0.0.1:8000/api/v1/home/chapter/{$this->story->slug}?page=1",
                    'last' => "http://127.0.0.1:8000/api/v1/home/chapter/{$this->story->slug}?page=1",
                    'prev' => null,
                    'next' => null,
                ],
            ];
        }

        $story = $this->collection->first()->story;
        return [
            'story' => [
                'title' => $story->title,
                'slug' => $story->slug,
                'description' => $story->description,
                'image' => $story->image,
                'isDone' => $story->is_done,
                'categories' => $story->categories->map(function ($category) {
                    return [
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ];
                })->toArray(),
            ],
            'list' => $this->collection->transform(function ($chapter) {
                return [
                    'id' => $chapter->id,
                    'title' => $chapter->title,
                    'slug' => $chapter->slug,
                    'content' => $chapter->content,
                    'meta' => $chapter->meta,
                ];
            }),
            'meta' => [
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'total' => $this->total(),
            ],
            'links' => [
                'first' => $this->url(1),
                'last' => $this->url($this->lastPage()),
                'prev' => $this->previousPageUrl(),
                'next' => $this->nextPageUrl(),
            ],
        ];
    }
}
