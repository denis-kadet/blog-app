<template>
    <div class="container py-5">
        <header class="mb-5" style="max-width: 720px;">
            <h1 class="display-6 fw-bold">Портфолио</h1>
            <p class="lead text-secondary mb-0">
                Проекты, которые я делал: от лендингов до внутренних сервисов.
            </p>
        </header>

        <div class="row g-4">
            <div v-for="project in projects" :key="project.title" class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm project-card">
                    <div class="card-body d-flex flex-column p-4">
                        <p class="small text-uppercase text-secondary mb-2">{{ project.kind }}</p>
                        <h2 class="h5 fw-bold mb-3">{{ project.title }}</h2>
                        <p class="text-secondary small flex-grow-1">{{ project.description }}</p>

                        <div class="d-flex flex-wrap gap-1 mt-3">
                            <span
                                v-for="tech in project.stack"
                                :key="tech"
                                class="badge rounded-pill text-bg-light fw-normal"
                            >
                                {{ tech }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5 pt-4">
            <p class="text-secondary mb-3">Хотите похожий проект?</p>
            <router-link :to="{ name: 'PageContacts' }" class="btn btn-dark px-4">
                Обсудить задачу
            </router-link>
        </div>
    </div>
</template>

<script>
export default {
    name: 'PageAbout',
    data() {
        return {
            // Заменить на свои реальные проекты.
            projects: [
                {
                    kind: 'Веб-приложение',
                    title: 'Блог с админкой',
                    description:
                        'SPA на Vue 3 с REST API на Laravel: статьи в Markdown, теги, черновики, роли авторов.',
                    stack: ['Laravel 13', 'Vue 3', 'Vite', 'PostgreSQL'],
                },
                {
                    kind: 'Сайт-визитка',
                    title: 'Лендинг для мастерской',
                    description:
                        'Адаптивная посадочная страница с формой заявки и интеграцией с почтой.',
                    stack: ['Laravel', 'Bootstrap 5', 'SCSS'],
                },
                {
                    kind: 'Внутренний сервис',
                    title: 'Учёт заявок',
                    description:
                        'Панель для обработки обращений: роли, статусы, выгрузка в таблицы, уведомления.',
                    stack: ['Laravel', 'Sanctum', 'Redis', 'Horizon'],
                },
            ],
        };
    },
    mounted() {
        document.title = 'Портфолио';
    },
};
</script>

<style scoped>
.project-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.project-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.1) !important;
}
</style>
