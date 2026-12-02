<?php

namespace App\Http\Controllers\API\V1;

use Exception;
use App\Models\Post;
use App\Models\Tag;
use App\Services\PostService;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\TagResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\PostCollection;
use App\Http\Requests\API\V1\StorePostRequest;
use App\Http\Requests\API\V1\UpdatePostRequest;

class PostController extends Controller
{
    /**
     * Счётчик просмотров увеличивается не чаще раза в час на посетителя.
     */
    private const VIEW_WINDOW_MINUTES = 60;

    public function __construct(private readonly PostService $postService)
    {
    }

    /**
     * Лента статей. Гости и обычные пользователи видят только опубликованные,
     * черновики в списке показывает администратор.
     *
     * Параметры: q (поиск), tag (слаг тега), per_page (1..50), page.
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Post::class);

        $request = request();
        $user = $request->user();

        $perPage = (int) $request->integer('per_page', 9);
        $perPage = min(50, max(1, $perPage));

        $query = Post::query()->with(['user', 'tags']);

        // Черновики видят только администраторы.
        $includeDrafts = $request->boolean('drafts') && $user !== null && $user->isAdmin();
        $status = (string) $request->query('status', '');

        if ($includeDrafts && $status === Post::STATUS_DRAFT) {
            $query->draft();
        } elseif ($includeDrafts) {
            // Без фильтра администратор тоже видит только опубликованные,
            // чтобы лента не смешивала черновики с готовыми статьями.
            $query->published();
        } else {
            $query->published();
        }

        $posts = $query
            ->search($request->query('q'))
            ->withTag($request->query('tag'))
            ->orderByDesc('published_at')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'status' => 200,
            'data' => new PostCollection($posts),
        ], 200);
    }

    /**
     * Статья по слагу. Счётчик просмотров растёт для опубликованных статей.
     */
    public function show(Post $post): JsonResponse
    {
        $this->authorize('view', $post);

        $post->load(['user', 'tags']);

        if ($post->isPublished()) {
            $this->registerView($post);
        }

        return response()->json([
            'status' => 200,
            'data' => new PostResource($post),
        ], 200);
    }

    /**
     * Создание статьи. Обложка принимается как файл (multipart) или игнорируется.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $this->authorize('create', Post::class);

        try {
            $post = $this->postService->store(
                $request->validated() + ['cover' => $request->file('cover')],
                (int) $request->user()->id
            );
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'errors' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 201,
            'created' => 'success',
            'data' => new PostResource($post),
        ], 201);
    }

    /**
     * Редактирование статьи.
     */
    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        try {
            $data = $request->validated();

            if ($request->hasFile('cover')) {
                $data['cover'] = $request->file('cover');
            }

            $post = $this->postService->update($post, $data);
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'errors' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 200,
            'update' => 'success',
            'data' => new PostResource($post),
        ], 200);
    }

    /**
     * Меняет статус публикации: publish / unpublish.
     */
    public function publish(Post $post): JsonResponse
    {
        $this->authorize('publish', $post);

        $target = $post->isPublished() ? Post::STATUS_DRAFT : Post::STATUS_PUBLISHED;

        $post = $this->postService->setStatus($post, $target);

        return response()->json([
            'status' => 200,
            'update' => 'success',
            'data' => new PostResource($post),
        ], 200);
    }

    /**
     * Удаление статьи (мягкое, с удалением обложки).
     */
    public function destroy(Post $post): Response
    {
        $this->authorize('delete', $post);

        $this->postService->delete($post);

        return response(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Список тегов с количеством статей.
     */
    public function tags(): JsonResponse
    {
        $tags = Tag::query()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 200,
            'data' => TagResource::collection($tags),
        ], 200);
    }

    /**
     * Считает просмотр не чаще раза в час на посетителя.
     */
    private function registerView(Post $post): void
    {
        $visitor = request()->user()?->id ?? request()->ip();
        $key = 'post_view_' . $post->id . '_' . sha1((string) $visitor);

        if (cache()->add($key, true, now()->addMinutes(self::VIEW_WINDOW_MINUTES))) {
            $this->postService->incrementViews($post);
        }
    }
}
