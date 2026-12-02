<template>
    <div class="container py-5">
        <header class="mb-5">
            <h1 class="display-6 fw-bold">Блог</h1>
            <p class="text-secondary mb-0">
                Заметки о разработке, дизайне и всём, что вокруг.
            </p>
        </header>

        <div class="row g-4">
            <!-- Фильтры -->
            <aside class="col-lg-3">
                <form class="mb-4" @submit.prevent="applySearch">
                    <label for="post-search" class="form-label small text-uppercase text-secondary">Поиск</label>
                    <div class="input-group">
                        <input
                            id="post-search"
                            v-model="search"
                            type="search"
                            class="form-control"
                            placeholder="Например, Laravel"
                        />
                        <button class="btn btn-dark" type="submit">Найти</button>
                    </div>
                </form>

                <div v-if="tags.length">
                    <p class="small text-uppercase text-secondary mb-2">Теги</p>
                    <div class="d-flex flex-wrap gap-1">
                        <button
                            class="btn btn-sm"
                            :class="!activeTag ? 'btn-dark' : 'btn-outline-secondary'"
                            @click="selectTag(null)"
                        >
                            Все
                        </button>
                        <button
                            v-for="tag in tags"
                            :key="tag.tag_id"
                            class="btn btn-sm"
                            :class="activeTag === tag.slug ? 'btn-dark' : 'btn-outline-secondary'"
                            @click="selectTag(tag.slug)"
                        >
                            {{ tag.name }}
                            <span class="opacity-50">{{ tag.posts_count }}</span>
                        </button>
                    </div>
                </div>
            </aside>

            <!-- Лента -->
            <div class="col-lg-9">
                <div v-if="loading" class="text-center py-5">
                    <div class="spinner-border text-secondary" role="status">
                        <span class="visually-hidden">Загрузка…</span>
                    </div>
                </div>

                <div v-else-if="error" class="alert alert-danger" role="alert">
                    {{ error }}
                </div>

                <div v-else-if="!posts.length" class="text-center py-5 text-secondary">
                    <p class="fs-5 mb-1">Ничего не нашлось</p>
                    <p class="small mb-3">Попробуйте другой запрос или сбросьте фильтры.</p>
                    <button class="btn btn-outline-dark btn-sm" @click="resetFilters">Сбросить</button>
                </div>

                <div v-else>
                    <div class="row g-4">
                        <div v-for="post in posts" :key="post.post_id" class="col-md-6 col-xl-4">
                            <post-card :post="post" />
                        </div>
                    </div>

                    <nav v-if="pagination && pagination.last_page > 1" class="mt-5" aria-label="Страницы">
                        <ul class="pagination justify-content-center">
                            <li class="page-item" :class="{ disabled: pagination.current_page <= 1 }">
                                <button class="page-link" @click="goToPage(pagination.current_page - 1)">
                                    Назад
                                </button>
                            </li>
                            <li
                                v-for="page in pages"
                                :key="page"
                                class="page-item"
                                :class="{ active: page === pagination.current_page }"
                            >
                                <button class="page-link" @click="goToPage(page)">{{ page }}</button>
                            </li>
                            <li
                                class="page-item"
                                :class="{ disabled: pagination.current_page >= pagination.last_page }"
                            >
                                <button class="page-link" @click="goToPage(pagination.current_page + 1)">
                                    Вперёд
                                </button>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import PostCard from './PostCard.vue';
import { fetchPosts, fetchTags, errorMessage } from '../api/blog';

export default {
    name: 'PageBlog',
    components: {
        PostCard,
    },
    data() {
        return {
            posts: [],
            tags: [],
            pagination: null,
            loading: true,
            error: null,
            search: '',
            activeTag: null,
        };
    },
    computed: {
        /**
         * Номер страницы для запроса — берётся из адресной строки.
         */
        currentPage() {
            return Math.max(1, parseInt(this.$route.query.page, 10) || 1);
        },
        /**
         * Компактный список страниц вокруг текущей.
         */
        pages() {
            if (!this.pagination) {
                return [];
            }

            const total = this.pagination.last_page;
            const current = this.pagination.current_page;
            const from = Math.max(1, current - 2);
            const to = Math.min(total, current + 2);
            const result = [];

            for (let i = from; i <= to; i++) {
                result.push(i);
            }

            return result;
        },
    },
    watch: {
        // Фильтры живут в URL — так ссылкой на подборку можно поделиться.
        '$route.query': {
            handler() {
                this.syncFromQuery();
                this.load();
            },
            immediate: true,
        },
    },
    methods: {
        syncFromQuery() {
            this.search = (this.$route.query.q || '').toString();
            this.activeTag = this.$route.query.tag ? this.$route.query.tag.toString() : null;
        },
        async load() {
            this.loading = true;
            this.error = null;

            try {
                const [posts, tags] = await Promise.all([
                    fetchPosts({
                        q: this.search,
                        tag: this.activeTag,
                        page: this.currentPage,
                        per_page: 9,
                    }),
                    fetchTags(),
                ]);

                this.posts = posts.items || [];
                this.pagination = posts.pagination || null;
                this.tags = tags;
            } catch (e) {
                this.error = errorMessage(e, 'Не удалось загрузить статьи');
            } finally {
                this.loading = false;
            }
        },
        applySearch() {
            this.updateQuery({ q: this.search || undefined, page: undefined });
        },
        selectTag(slug) {
            this.updateQuery({ tag: slug || undefined, page: undefined });
        },
        goToPage(page) {
            if (!this.pagination || page < 1 || page > this.pagination.last_page) {
                return;
            }

            this.updateQuery({ page: page === 1 ? undefined : page });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        resetFilters() {
            this.updateQuery({ q: undefined, tag: undefined, page: undefined });
        },
        /**
         * Меняет query-параметры, не создавая записей в истории при повторных кликах.
         */
        updateQuery(patch) {
            const next = { ...this.$route.query };

            Object.entries(patch).forEach(([key, value]) => {
                if (value === undefined || value === null || value === '') {
                    delete next[key];
                } else {
                    next[key] = value;
                }
            });

            this.$router.push({ name: 'PageBlog', query: next });
        },
    },
};
</script>

<style scoped>
.pagination .page-link {
    color: #212529;
}

.pagination .active .page-link {
    background-color: #212529;
    border-color: #212529;
}
</style>
