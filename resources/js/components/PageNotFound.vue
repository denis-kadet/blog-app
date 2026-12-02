<template>
    <div class="container py-5 text-center">
        <p class="display-1 fw-bold text-secondary mb-0">404</p>
        <h1 class="h3 mt-3">Такой страницы нет</h1>
        <p class="text-secondary">
            Возможно, адрес изменился или в ссылке опечатка.
        </p>
        <router-link :to="{ name: 'PageHome' }" class="btn btn-dark mt-2">На главную</router-link>
    </div>
</template>

<script>
export default {
    name: 'PageNotFound',
    mounted() {
        document.title = 'Страница не найдена';
    },
};
</script>
