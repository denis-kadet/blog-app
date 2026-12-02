<template>
    <div>
        <!-- Первый экран -->
        <section class="py-5 bg-light border-bottom">
            <div class="container py-md-5">
                <div class="row align-items-center g-5">
                    <div class="col-lg-7">
                        <p class="text-uppercase small fw-semibold text-secondary mb-3">
                            Разработка · Дизайн
                        </p>
                        <h1 class="display-4 fw-bold lh-sm mb-4">
                            Делаю сайты и&nbsp;веб-приложения,<br class="d-none d-lg-inline" />
                            которые не&nbsp;хочется переделывать
                        </h1>
                        <p class="lead text-secondary mb-4">
                            Laravel, Vue и&nbsp;чистый код. Собираю бэкенд, фронтенд и&nbsp;деплой — от&nbsp;прототипа
                            до&nbsp;продакшена.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <router-link :to="{ name: 'PageContacts' }" class="btn btn-dark btn-lg px-4">
                                Обсудить проект
                            </router-link>
                            <router-link :to="{ name: 'PageBlog' }" class="btn btn-outline-dark btn-lg px-4">
                                Читать блог
                            </router-link>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="p-4 bg-white rounded-4 shadow-sm">
                            <p class="small text-uppercase text-secondary mb-3">Чем могу помочь</p>
                            <ul class="list-unstyled mb-0">
                                <li v-for="item in services" :key="item" class="d-flex gap-3 mb-3">
                                    <span class="text-success">✓</span>
                                    <span>{{ item }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Последние статьи -->
        <section class="py-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <h2 class="h3 fw-bold mb-1">Из блога</h2>
                        <p class="text-secondary mb-0">Свежие заметки о разработке и не только</p>
                    </div>
                    <router-link
                        :to="{ name: 'PageBlog' }"
                        class="btn btn-sm btn-outline-dark flex-shrink-0"
                    >
                        Все статьи
                    </router-link>
                </div>

                <div v-if="loading" class="text-center py-5">
                    <div class="spinner-border text-secondary" role="status">
                        <span class="visually-hidden">Загрузка…</span>
                    </div>
                </div>

                <div v-else-if="!posts.length" class="alert alert-light border text-secondary">
                    Статей пока нет — но это ненадолго.
                </div>

                <div v-else class="row g-4">
                    <div v-for="post in posts" :key="post.post_id" class="col-md-6 col-lg-4">
                        <post-card :post="post" />
                    </div>
                </div>
            </div>
        </section>

        <!-- Призыв к действию -->
        <section class="py-5 bg-dark text-white">
            <div class="container text-center py-4">
                <h2 class="h3 fw-bold mb-2">Есть задача?</h2>
                <p class="text-white-50 mb-4">
                    Расскажите, что нужно сделать — отвечу в течение дня.
                </p>
                <router-link :to="{ name: 'PageContacts' }" class="btn btn-light btn-lg px-4">
                    Написать мне
                </router-link>
            </div>
        </section>
    </div>
</template>

<script>
import PostCard from './PostCard.vue';
import { fetchPosts } from '../api/blog';

export default {
    name: 'PageHome',
    components: {
        PostCard,
    },
    data() {
        return {
            posts: [],
            loading: true,
            services: [
                'Лендинги и сайты-визитки под ключ',
                'SPA на Vue 3 + REST API на Laravel',
                'Вёрстка из макета и адаптив',
                'Обновление и ускорение существующих проектов',
            ],
        };
    },
    async mounted() {
        document.title = 'Разработка сайтов и веб-приложений';

        try {
            const posts = await fetchPosts({ per_page: 3 });

            this.posts = posts.items || [];
        } catch (e) {
            // Главная должна открываться даже при недоступном API.
            this.posts = [];
        } finally {
            this.loading = false;
        }
    },
};
</script>
