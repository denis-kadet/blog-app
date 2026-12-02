<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function author(): User
    {
        return User::factory()->create(['admin' => false]);
    }

    private function makePost(array $attributes = []): Post
    {
        $post = new Post();

        $post->forceFill(array_merge([
            'user_id' => $this->author()->id,
            'title' => 'Заголовок статьи',
            'slug' => 'zagolovok-stati' . random_int(100, 999),
            'excerpt' => 'Краткое описание',
            'content' => 'Текст статьи, достаточно длинный для валидации.',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'count_view' => 0,
        ], $attributes))->save();

        return $post;
    }

    /*
    |--------------------------------------------------------------------------
    | Чтение ленты
    |--------------------------------------------------------------------------
    */

    public function test_guest_can_list_published_posts(): void
    {
        $this->makePost(['title' => 'Опубликованная']);

        $this->getJson('/api_v1/posts')
            ->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'items' => [['post_id', 'title', 'slug', 'excerpt', 'reading_time', 'author', 'tags']],
                    'pagination' => ['current_page', 'last_page', 'per_page', 'total'],
                ],
            ])
            ->assertJsonPath('data.pagination.total', 1);
    }

    public function test_guest_does_not_see_drafts_in_list(): void
    {
        $this->makePost(['status' => Post::STATUS_DRAFT, 'published_at' => null]);

        $this->getJson('/api_v1/posts')
            ->assertStatus(200)
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_list_does_not_expose_full_content(): void
    {
        $this->makePost();

        $response = $this->getJson('/api_v1/posts')->assertStatus(200);

        $this->assertArrayNotHasKey('content', $response->json('data.items.0'));
    }

    public function test_list_filters_by_tag(): void
    {
        $post = $this->makePost(['title' => 'Про Vue']);
        $tag = Tag::create(['name' => 'Vue', 'slug' => 'vue']);
        $post->tags()->sync([$tag->id]);

        $this->makePost(['title' => 'Про другое']);

        $this->getJson('/api_v1/posts?tag=vue')
            ->assertStatus(200)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.title', 'Про Vue');
    }

    public function test_list_searches_by_title(): void
    {
        $this->makePost(['title' => 'Про Markdown']);
        $this->makePost(['title' => 'Про Docker']);

        $this->getJson('/api_v1/posts?q=markdown')
            ->assertStatus(200)
            ->assertJsonPath('data.pagination.total', 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Просмотр статьи
    |--------------------------------------------------------------------------
    */

    public function test_guest_can_view_published_post_by_slug(): void
    {
        $post = $this->makePost(['slug' => 'moia-statia']);

        $this->getJson('/api_v1/posts/' . $post->slug)
            ->assertStatus(200)
            ->assertJsonPath('data.slug', 'moia-statia')
            ->assertJsonStructure(['data' => ['content', 'tags', 'author' => ['name', 'avatar']]]);
    }

    public function test_missing_post_returns_404(): void
    {
        $this->getJson('/api_v1/posts/net-takoi-stati')->assertStatus(404);
    }

    public function test_guest_cannot_view_draft(): void
    {
        $post = $this->makePost(['status' => Post::STATUS_DRAFT, 'published_at' => null]);

        $this->getJson('/api_v1/posts/' . $post->slug)->assertStatus(403);
    }

    public function test_author_can_view_own_draft(): void
    {
        $user = $this->author();
        $post = $this->makePost([
            'user_id' => $user->id,
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api_v1/posts/' . $post->slug)
            ->assertStatus(200);
    }

    public function test_view_counter_increments_once_per_visitor(): void
    {
        $post = $this->makePost(['count_view' => 5]);

        $this->getJson('/api_v1/posts/' . $post->slug)->assertStatus(200);
        $this->getJson('/api_v1/posts/' . $post->slug)->assertStatus(200);

        $this->assertSame(6, $post->fresh()->count_view);
    }

    /*
    |--------------------------------------------------------------------------
    | Создание
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_create_post(): void
    {
        $this->postJson('/api_v1/posts', [
            'title' => 'Новая статья',
            'content' => 'Достаточно длинный текст статьи.',
        ])->assertStatus(401);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_author_can_create_post(): void
    {
        $user = $this->author();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts', [
                'title' => 'Новая статья',
                'content' => 'Достаточно длинный текст статьи для прохождения валидации.',
                'tags' => ['Laravel', 'PHP'],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.title', 'Новая статья')
            ->assertJsonPath('data.status', Post::STATUS_DRAFT);

        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseCount('tags', 2);
    }

    public function test_slug_is_transliterated_and_unique(): void
    {
        $user = $this->author();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts', [
                'title' => 'Привет мир',
                'content' => 'Достаточно длинный текст статьи.',
            ])->assertStatus(201);

        $second = $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts', [
                'title' => 'Привет мир',
                'content' => 'Достаточно длинный текст статьи.',
            ])->assertStatus(201);

        $first = Post::query()->orderBy('id')->first();

        $this->assertSame('privet-mir', $first->slug);
        $this->assertSame('privet-mir-2', $second->json('data.slug'));
    }

    public function test_create_validates_required_fields(): void
    {
        $user = $this->author();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'content']);
    }

    public function test_create_rejects_too_many_tags(): void
    {
        $user = $this->author();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts', [
                'title' => 'Статья',
                'content' => 'Достаточно длинный текст статьи.',
                'tags' => range(1, 11),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tags');
    }

    /*
    |--------------------------------------------------------------------------
    | Редактирование и удаление
    |--------------------------------------------------------------------------
    */

    public function test_author_can_update_own_post(): void
    {
        $user = $this->author();
        $post = $this->makePost(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api_v1/posts/' . $post->slug, ['title' => 'Обновлённый заголовок'])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Обновлённый заголовок');

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Обновлённый заголовок']);
    }

    public function test_other_user_cannot_update_post(): void
    {
        $post = $this->makePost();
        $stranger = $this->author();

        $this->actingAs($stranger, 'sanctum')
            ->patchJson('/api_v1/posts/' . $post->slug, ['title' => 'Взлом'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('posts', ['title' => 'Взлом']);
    }

    public function test_admin_can_update_any_post(): void
    {
        $post = $this->makePost();
        $admin = User::factory()->create(['admin' => true]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api_v1/posts/' . $post->slug, ['title' => 'Правка админа'])
            ->assertStatus(200);
    }

    public function test_author_can_delete_own_post(): void
    {
        $user = $this->author();
        $post = $this->makePost(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api_v1/posts/' . $post->slug)
            ->assertStatus(204);

        // Мягкое удаление: запись остаётся в таблице.
        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_other_user_cannot_delete_post(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->author(), 'sanctum')
            ->deleteJson('/api_v1/posts/' . $post->slug)
            ->assertStatus(403);

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | Публикация
    |--------------------------------------------------------------------------
    */

    public function test_author_can_publish_draft(): void
    {
        $user = $this->author();
        $post = $this->makePost([
            'user_id' => $user->id,
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts/' . $post->slug . '/publish')
            ->assertStatus(200)
            ->assertJsonPath('data.status', Post::STATUS_PUBLISHED);

        $this->assertNotNull($post->fresh()->published_at);
    }

    public function test_publishing_twice_unpublishes(): void
    {
        $user = $this->author();
        $post = $this->makePost(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api_v1/posts/' . $post->slug . '/publish')
            ->assertStatus(200)
            ->assertJsonPath('data.status', Post::STATUS_DRAFT);

        $this->assertNull($post->fresh()->published_at);
    }

    public function test_guest_cannot_publish(): void
    {
        $post = $this->makePost();

        $this->postJson('/api_v1/posts/' . $post->slug . '/publish')
            ->assertStatus(401);
    }

    /*
    |--------------------------------------------------------------------------
    | Теги
    |--------------------------------------------------------------------------
    */

    public function test_tags_index_counts_only_published_posts(): void
    {
        $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);

        $published = $this->makePost(['title' => 'Опубликованная']);
        $published->tags()->sync([$tag->id]);

        $draft = $this->makePost(['status' => Post::STATUS_DRAFT, 'published_at' => null]);
        $draft->tags()->sync([$tag->id]);

        $this->getJson('/api_v1/tags')
            ->assertStatus(200)
            ->assertJsonPath('data.0.slug', 'laravel')
            ->assertJsonPath('data.0.posts_count', 1);
    }
}
