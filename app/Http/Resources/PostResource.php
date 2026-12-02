<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'post_id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'cover' => $this->coverUrl(),
            'content' => $this->when(
                // Полный текст нужен только на странице статьи.
                $this->shouldShowContent($request),
                fn () => $this->content
            ),
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'published_at_human' => $this->published_at?->translatedFormat('j F Y'),
            'reading_time' => $this->readingTime(),
            'count_view' => $this->count_view,
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'author' => [
                'user_id' => optional($this->user)->id,
                'name' => $this->authorName(),
                'nickname' => optional($this->user)->nickname,
                'avatar' => $this->authorAvatarUrl(),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Показывать ли полный текст. Список статей текст не отдаёт.
     */
    private function shouldShowContent($request): bool
    {
        $route = $request->route();

        return $route !== null && in_array($route->getName(), ['posts.show', 'posts.store', 'posts.update', 'posts.publish'], true);
    }

    /**
     * Примерное время чтения в минутах (200 слов в минуту).
     */
    private function readingTime(): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags((string) $this->content)), -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($words) / 200));
    }
}
