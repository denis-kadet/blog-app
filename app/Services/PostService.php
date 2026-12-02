<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PostService
{
    /**
     * Каталог для обложек статей на диске "public".
     */
    public const COVER_DIRECTORY = 'uploads/covers';

    /**
     * Создаёт статью вместе с тегами.
     *
     * @param  array<string, mixed>  $data  провалидированные данные
     */
    public function store(array $data, int $userId): Post
    {
        return DB::transaction(function () use ($data, $userId) {
            $post = new Post();

            $post->user_id = $userId;
            $post->title = $data['title'];
            $post->slug = $this->uniqueSlug($data['slug'] ?? $data['title']);
            $post->content = $data['content'];
            $post->excerpt = $data['excerpt'] ?? $this->makeExcerpt($data['content']);
            $post->status = $data['status'] ?? Post::STATUS_DRAFT;
            $post->published_at = $this->resolvePublishedAt($post->status, $data['published_at'] ?? null);

            if (isset($data['cover']) && $data['cover'] instanceof UploadedFile) {
                $post->cover = $this->storeCover($data['cover']);
            }

            $post->save();

            $post->tags()->sync($this->resolveTagIds($data['tags'] ?? []));

            return $post->load(['user', 'tags']);
        });
    }

    /**
     * Обновляет статью. Теги меняются только если они переданы.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Post $post, array $data): Post
    {
        return DB::transaction(function () use ($post, $data) {
            if (array_key_exists('title', $data)) {
                $post->title = $data['title'];
            }

            if (array_key_exists('slug', $data) && filled($data['slug'])) {
                $post->slug = $this->uniqueSlug($data['slug'], $post->id);
            } elseif (array_key_exists('title', $data)) {
                // Заголовок поменялся, а слаг не передали — пересобираем из заголовка.
                $post->slug = $this->uniqueSlug($data['title'], $post->id);
            }

            if (array_key_exists('content', $data)) {
                $post->content = $data['content'];

                // Краткое описание не передали — пересобираем из нового текста.
                if (!array_key_exists('excerpt', $data)) {
                    $post->excerpt = $this->makeExcerpt($data['content']);
                }
            }

            if (array_key_exists('excerpt', $data)) {
                $post->excerpt = $data['excerpt'] ?: $this->makeExcerpt($post->content);
            }

            if (isset($data['cover']) && $data['cover'] instanceof UploadedFile) {
                $this->deleteCover($post->cover);
                $post->cover = $this->storeCover($data['cover']);
            }

            if (array_key_exists('status', $data)) {
                $post->status = $data['status'];
                $post->published_at = $this->resolvePublishedAt(
                    $post->status,
                    $data['published_at'] ?? $post->published_at
                );
            } elseif (array_key_exists('published_at', $data)) {
                $post->published_at = $this->resolvePublishedAt($post->status, $data['published_at']);
            }

            $post->save();

            if (array_key_exists('tags', $data)) {
                $post->tags()->sync($this->resolveTagIds($data['tags'] ?? []));
            }

            return $post->load(['user', 'tags']);
        });
    }

    /**
     * Меняет статус публикации.
     */
    public function setStatus(Post $post, string $status): Post
    {
        return $this->update($post, ['status' => $status]);
    }

    /**
     * Увеличивает счётчик просмотров, не трогая updated_at.
     */
    public function incrementViews(Post $post): void
    {
        // increment() сам пишет в БД, поэтому отключать timestamps не нужно.
        Post::withoutTimestamps(fn () => $post->increment('count_view'));
    }

    /**
     * Удаляет статью вместе с обложкой.
     */
    public function delete(Post $post): void
    {
        $this->deleteCover($post->cover);

        $post->delete();
    }

    /**
     * Сохраняет обложку на диск "public" и возвращает относительный путь.
     */
    public function storeCover(UploadedFile $cover): string
    {
        return $cover->store(self::COVER_DIRECTORY, 'public');
    }

    /**
     * Удаляет файл обложки с диска "public". Внешние ссылки не трогаем.
     */
    public function deleteCover(?string $path): void
    {
        if (empty($path) || preg_match('#^https?://#i', $path)) {
            return;
        }

        $path = preg_replace('#^.*/storage/#', '', $path);

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Подбирает свободный слаг. $ignoreId — статья, которую редактируем.
     */
    public function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);

        if ($base === '') {
            $base = 'post';
        }

        // 200 символов — ограничение колонки slug.
        $base = Str::limit($base, 180, '');

        $slug = $base;
        $i = 2;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    /**
     * Переводит список тегов (имена или slug'и) в id, создавая отсутствующие.
     *
     * @param  array<int, mixed>  $tags
     * @return array<int, int>
     */
    public function resolveTagIds(array $tags): array
    {
        $ids = [];

        foreach ($tags as $tag) {
            // Принимаем и строку, и объект вида {name: "..."}.
            $name = is_array($tag) ? ($tag['name'] ?? '') : $tag;
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $name = Str::limit($name, 50, '');
            $slug = Str::limit(Str::slug($name) ?: 'tag', 60, '');

            $model = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );

            $ids[] = $model->id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Пересобирает краткое описание из markdown-текста.
     */
    public function makeExcerpt(string $content): string
    {
        // Убираем markdown-разметку, чтобы в превью был чистый текст.
        $text = preg_replace('/```.*?```/s', ' ', $content);
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', (string) $text);
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', (string) $text);
        $text = preg_replace('/^[#>*\-\+\d\.\s]+/m', '', (string) $text);
        $text = preg_replace('/[*_`~]/', '', (string) $text);
        $text = trim(preg_replace('/\s+/', ' ', (string) $text));

        return Str::limit($text, 300);
    }

    /**
     * Проверяет, занят ли слаг.
     */
    private function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Post::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    /**
     * Определяет дату публикации в зависимости от статуса.
     */
    private function resolvePublishedAt(string $status, mixed $publishedAt = null): ?\Illuminate\Support\Carbon
    {
        if ($status !== Post::STATUS_PUBLISHED) {
            return null;
        }

        if ($publishedAt !== null && $publishedAt !== '') {
            return \Illuminate\Support\Carbon::parse($publishedAt);
        }

        // Публикуем «сейчас», если дату не указали.
        return now();
    }
}
