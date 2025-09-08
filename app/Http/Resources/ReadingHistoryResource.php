<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReadingHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'story' => [
                'id' => $this->story->id,
                'title' => $this->story->title,
                'slug' => $this->story->slug,
                'image' => $this->story->image,
            ],
            'chapter_slug' => $this->chapter_slug,
            'chapter_number' => $this->chapter_number,
            'last_read_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}