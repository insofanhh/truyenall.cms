<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'image' => $this->image,
            'meta' => $this->meta,
            'likes' => $this->likes,
            'dislikes' => $this->dislikes,
            'views' => $this->views,
            'comments' => $this->comments,
            'follows' => $this->follows,
            'isDone' => $this->is_done,
            /**
             * @var array<CategoryResource>
             */
            'categories' => $this->whenLoaded('categories', function () {
                return $this->categories->pluck('name');
            }),
            'createdAt' => $this->created_at->toDateTimeString(),
            'updatedAt' => $this->updated_at->toDateTimeString(),
        ];
    }
}
