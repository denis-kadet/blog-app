<template>
    <footer class="border-top mt-5 py-5 bg-white">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-5">
                    <p class="fw-bold mb-2">&lt;denis/&gt;</p>
                    <p class="text-secondary small mb-0">
                        Разработка сайтов и веб-приложений на Laravel и Vue.
                    </p>
                </div>

                <div class="col-md-3">
                    <p class="small text-uppercase text-secondary mb-3">Разделы</p>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <router-link class="link-secondary text-decoration-none" :to="{ name: 'PageHome' }">
                                Главная
                            </router-link>
                        </li>
                        <li class="mb-2">
                            <router-link class="link-secondary text-decoration-none" :to="{ name: 'PageAbout' }">
                                Портфолио
                            </router-link>
                        </li>
                        <li class="mb-2">
                            <router-link class="link-secondary text-decoration-none" :to="{ name: 'PageBlog' }">
                                Блог
                            </router-link>
                        </li>
                        <li class="mb-2">
                            <router-link class="link-secondary text-decoration-none" :to="{ name: 'PageContacts' }">
                                Контакты
                            </router-link>
                        </li>
                    </ul>
                </div>

                <div class="col-md-4">
                    <p class="small text-uppercase text-secondary mb-3">Связаться</p>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <a class="link-secondary text-decoration-none" href="mailto:max.nesh@yandex.ru">
                                max.nesh@yandex.ru
                            </a>
                        </li>
                        <li class="mb-2">
                            <a class="link-secondary text-decoration-none" href="tel:+79998068959">
                                +7 (999) 806-89-59
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-top mt-4 pt-4 d-flex flex-wrap justify-content-between text-secondary small">
                <span>© {{ year }} Все права защищены</span>
                <span>Сделано на Laravel + Vue</span>
            </div>
        </div>
    </footer>
</template>

<script>
export default {
    name: 'TheFooter',
    computed: {
        year() {
            return new Date().getFullYear();
        },
    },
};
</script>
