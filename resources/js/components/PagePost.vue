<template>
    <div class="container py-5">
        <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-secondary" role="status">
                <span class="visually-hidden">Загрузка…</span>
            </div>
        </div>

        <div v-else-if="error" class="py-5">
            <div class="alert alert-warning" role="alert">{{ error }}</div>
            <router-link :to="{ name: 'PageBlog' }" class="btn btn-outline-dark btn-sm">
                ← Ко всем статьям
            </router-link>
        </div>

        <article v-else-if="post" class="mx-auto" style="max-width: 760px;">
            <router-link :to="{ name: 'PageBlog' }" class="small text-decoration-none text-secondary">
                ← Все статьи
            </router-link>

            <div v-if="post.tags && post.tags.length" class="mt-4 mb-3 d-flex flex-wrap gap-1">
                <router-link
                    v-for="tag in post.tags"
                    :key="tag.tag_id"
                    :to="{ name: 'PageBlog', query: { tag: tag.slug } }"
                    class="badge rounded-pill text-bg-light text-decoration-none fw-normal"
                >
                    {{ tag.name }}
                </router-link>
            </div>

            <h1 class="display-5 fw-bold mt-3">{{ post.title }}</h1>

            <div class="d-flex align-items-center flex-wrap gap-3 text-secondary small my-4 pb-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <img
                        v-if="post.author.avatar"
                        :src="post.author.avatar"
                        :alt="post.author.name"
                        class="rounded-circle"
                        width="32"
                        height="32"
                    />
                    <span>{{ post.author.name }}</span>
                </div>
                <span>{{ post.published_at_human }}</span>
                <span>{{ post.reading_time }} мин чтения</span>
                <span>{{ post.count_view }} просмотров</span>
            </div>

            <img
                v-if="post.cover"
                :src="post.cover"
                :alt="post.title"
                class="img-fluid rounded-3 mb-4 w-100"
            />

            <!-- HTML санитизирован в renderMarkdown (DOMPurify). -->
            <div class="post-content" v-html="html"></div>

            <footer class="mt-5 pt-4 border-top d-flex justify-content-between align-items-center">
                <router-link :to="{ name: 'PageBlog' }" class="btn btn-outline-dark btn-sm">
                    ← Все статьи
                </router-link>
                <a :href="shareUrl" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
                    Поделиться
                </a>
            </footer>
        </article>
    </div>
</template>

<script>
import { fetchPost, errorMessage } from '../api/blog';
import { renderMarkdown } from '../markdown';

export default {
    name: 'PagePost',
    data() {
        return {
            post: null,
            loading: true,
            error: null,
        };
    },
    computed: {
        html() {
            return renderMarkdown(this.post ? this.post.content : '');
        },
        /**
         * Ссылка «поделиться» — отдаёт текущий адрес страницы.
         */
        shareUrl() {
            const url = encodeURIComponent(window.location.href);

            return `https://t.me/share/url?url=${url}`;
        },
    },
    watch: {
        // Переход между статьями не пересоздаёт компонент — следим за slug.
        '$route.params.slug': {
            handler() {
                this.load();
            },
            immediate: true,
        },
    },
    methods: {
        async load() {
            this.loading = true;
            this.error = null;
            this.post = null;

            try {
                this.post = await fetchPost(this.$route.params.slug);

                // Заголовок вкладки браузера.
                document.title = `${this.post.title} — Блог`;
            } catch (e) {
                const status = e.response && e.response.status;

                this.error =
                    status === 404
                        ? 'Статья не найдена. Возможно, она удалена или ещё не опубликована.'
                        : status === 403
                          ? 'Эта статья ещё не опубликована.'
                          : errorMessage(e, 'Не удалось загрузить статью');
            } finally {
                this.loading = false;
            }
        },
    },
    unmounted() {
        document.title = 'Блог';
    },
};
</script>

<style lang="scss">
/* Стили не scoped: v-html вставляет разметку вне области компонента. */
.post-content {
    font-size: 1.075rem;
    line-height: 1.75;
    color: #212529;

    h2 {
        margin-top: 2.5rem;
        margin-bottom: 1rem;
        font-weight: 700;
    }

    h3 {
        margin-top: 2rem;
        margin-bottom: 0.75rem;
        font-weight: 600;
    }

    p {
        margin-bottom: 1.25rem;
    }

    ul,
    ol {
        margin-bottom: 1.25rem;
        padding-left: 1.5rem;
    }

    li {
        margin-bottom: 0.4rem;
    }

    blockquote {
        margin: 1.5rem 0;
        padding: 0.75rem 1.25rem;
        border-left: 4px solid #dee2e6;
        color: #6c757d;
        font-style: italic;
    }

    pre {
        margin-bottom: 1.5rem;
        padding: 1rem 1.25rem;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 0.5rem;
        overflow-x: auto;
        font-size: 0.9rem;
    }

    code {
        padding: 0.15rem 0.35rem;
        background: #f1f3f5;
        border-radius: 0.25rem;
        font-size: 0.9em;
    }

    pre code {
        padding: 0;
        background: none;
    }

    img {
        max-width: 100%;
        height: auto;
        border-radius: 0.5rem;
    }

    a {
        color: #0d6efd;
    }

    table {
        width: 100%;
        margin-bottom: 1.5rem;
        border-collapse: collapse;

        th,
        td {
            padding: 0.5rem 0.75rem;
            border: 1px solid #dee2e6;
        }
    }
}
</style>
