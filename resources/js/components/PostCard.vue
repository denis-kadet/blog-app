<template>
    <article class="card post-card h-100 border-0 shadow-sm">
        <router-link :to="{ name: 'PagePost', params: { slug: post.slug } }" class="post-card__cover d-block">
            <img v-if="post.cover" :src="post.cover" :alt="post.title" class="card-img-top" loading="lazy" />
            <div v-else class="post-card__placeholder d-flex align-items-center justify-content-center">
                <span class="fs-1 opacity-50">{{ initials }}</span>
            </div>
        </router-link>

        <div class="card-body d-flex flex-column">
            <div v-if="post.tags && post.tags.length" class="mb-2 d-flex flex-wrap gap-1">
                <router-link
                    v-for="tag in post.tags"
                    :key="tag.tag_id"
                    :to="{ name: 'PageBlog', query: { tag: tag.slug } }"
                    class="badge rounded-pill text-bg-light text-decoration-none fw-normal"
                >
                    {{ tag.name }}
                </router-link>
            </div>

            <h2 class="h5 card-title">
                <router-link
                    :to="{ name: 'PagePost', params: { slug: post.slug } }"
                    class="stretched-link text-decoration-none text-dark"
                >
                    {{ post.title }}
                </router-link>
            </h2>

            <p v-if="post.excerpt" class="card-text text-secondary small flex-grow-1">
                {{ post.excerpt }}
            </p>

            <div class="d-flex align-items-center justify-content-between mt-3 text-muted small">
                <span>{{ post.published_at_human }}</span>
                <span>
                    <i class="bi bi-clock"></i>
                    {{ post.reading_time }} мин
                </span>
            </div>
        </div>
    </article>
</template>

<script>
export default {
    name: 'PostCard',
    props: {
        post: {
            type: Object,
            required: true,
        },
    },
    computed: {
        /**
         * Первые буквы заголовка — заглушка обложки.
         */
        initials() {
            return (this.post.title || '')
                .split(/\s+/)
                .slice(0, 2)
                .map((word) => word.charAt(0).toUpperCase())
                .join('');
        },
    },
};
</script>

<style scoped>
.post-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    overflow: hidden;
}

.post-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.1) !important;
}

.post-card__cover img,
.post-card__placeholder {
    height: 180px;
    width: 100%;
    object-fit: cover;
}

.post-card__placeholder {
    background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
    color: #adb5bd;
}

/* Стрелка-ссылка растянута на всю карточку, но теги должны остаться кликабельными. */
.post-card .badge {
    position: relative;
    z-index: 2;
}
</style>
