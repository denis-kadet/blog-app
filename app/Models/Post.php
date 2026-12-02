<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Post extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Черновик — видит только автор и администратор.
     */
    public const STATUS_DRAFT = 'draft';

    /**
     * Опубликованная статья — видна всем.
     */
    public const STATUS_PUBLISHED = 'published';

    /**
     * Допустимые значения поля status.
     */
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PUBLISHED];

    /**
     * fillable
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'excerpt',
        'cover',
        'content',
        'status',
        'published_at',
        'count_view',
    ];

    /**
     * hidden
     *
     * @var array
     */
    protected $hidden = [];

    /**
     * casts
     *
     * @var array
     */
    protected $casts = [
        'published_at' => 'datetime',
        'count_view' => 'integer',
    ];

    /**
     * Автор статьи.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Теги статьи.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'post_tag');
    }

    /**
     * Только опубликованные статьи (доступны гостям).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Только черновики.
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    /**
     * Поиск по заголовку, краткому описанию и тексту.
     *
     * SQLite/MariaDB — LIKE регистронезависим по умолчанию,
     * PostgreSQL — нет, поэтому для pgsql используем ILIKE.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $like = '%' . $term . '%';

        return $query->where(function (Builder $q) use ($like, $operator) {
            $q->where('title', $operator, $like)
                ->orWhere('excerpt', $operator, $like)
                ->orWhere('content', $operator, $like);
        });
    }

    /**
     * Фильтр по слагу тега.
     */
    public function scopeWithTag(Builder $query, ?string $tagSlug): Builder
    {
        $tagSlug = trim((string) $tagSlug);

        if ($tagSlug === '') {
            return $query;
        }

        return $query->whereHas('tags', fn (Builder $q) => $q->where('tags.slug', $tagSlug));
    }

    /**
     * Опубликована ли статья.
     */
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    /**
     * Ссылка на обложку (или null, если её нет).
     */
    public function coverUrl(): ?string
    {
        $cover = (string) $this->cover;

        if ($cover === '') {
            return null;
        }

        // Внешние ссылки отдаём как есть.
        if (preg_match('#^https?://#i', $cover)) {
            return $cover;
        }

        return '/storage/' . ltrim($cover, '/');
    }

    /**
     * Ссылка на аватар автора.
     */
    public function authorAvatarUrl(): ?string
    {
        $avatar = (string) optional($this->user)->avatar;

        if ($avatar === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $avatar)) {
            return $avatar;
        }

        // Старые записи хранят полный URL вида /storage/uploads/avatar/x.jpg.
        if (str_contains($avatar, '/storage/')) {
            return $avatar;
        }

        return '/storage/' . ltrim($avatar, '/');
    }

    /**
     * Имя автора для карточки статьи.
     */
    public function authorName(): string
    {
        $user = $this->user;

        if ($user === null) {
            return 'Автор';
        }

        $full = trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));

        return $full !== '' ? $full : ($user->nickname ?? 'Автор');
    }
}
