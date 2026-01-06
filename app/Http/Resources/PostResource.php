<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'relationships' => [
                'user' => new UserResource($this->whenLoaded('user')),
                'category' => new CategoryResource($this->whenLoaded('category')),
            ],
            'links' => [
                'self' => route('api.v1.posts.show', $this->resource),
            ],
        ];
    }
}
