<template>
    <header class="py-3 border-bottom bg-white position-sticky top-0" style="z-index: 1030;">
        <div class="container">
            <nav class="navbar navbar-expand-md navbar-light p-0">
                <router-link :to="{ name: 'PageHome' }" class="navbar-brand fw-bold text-dark text-decoration-none">
                    &lt;denis<span class="text-secondary">/&gt;</span>
                </router-link>

                <button
                    class="navbar-toggler border-0"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNav"
                    aria-controls="mainNav"
                    aria-expanded="false"
                    aria-label="Меню"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div id="mainNav" class="collapse navbar-collapse">
                    <ul class="navbar-nav me-auto mb-2 mb-md-0">
                        <li class="nav-item">
                            <router-link class="nav-link" :to="{ name: 'PageHome' }">Главная</router-link>
                        </li>
                        <li class="nav-item">
                            <router-link class="nav-link" :to="{ name: 'PageAbout' }">Портфолио</router-link>
                        </li>
                        <li class="nav-item">
                            <router-link class="nav-link" :to="{ name: 'PageBlog' }">Блог</router-link>
                        </li>
                        <li class="nav-item">
                            <router-link class="nav-link" :to="{ name: 'PageContacts' }">Контакты</router-link>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-2">
                        <template v-if="!token">
                            <router-link
                                :to="{ name: 'AuthLogin' }"
                                class="btn btn-sm btn-outline-dark"
                            >
                                Вход
                            </router-link>
                            <router-link
                                :to="{ name: 'AuthSingup' }"
                                class="btn btn-sm btn-dark"
                            >
                                Регистрация
                            </router-link>
                        </template>

                        <div v-else class="dropdown">
                            <a
                                href="#"
                                class="d-flex align-items-center gap-2 text-decoration-none text-dark dropdown-toggle"
                                id="dropdownUser"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <img
                                    v-if="avatar"
                                    :src="avatar"
                                    alt="Профиль"
                                    class="rounded-circle object-fit-cover"
                                    width="32"
                                    height="32"
                                />
                                <span v-else class="rounded-circle bg-secondary d-inline-block" style="width: 32px; height: 32px;"></span>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="dropdownUser">
                                <li>
                                    <router-link class="dropdown-item" :to="{ name: 'PageUsers' }">
                                        Пользователи
                                    </router-link>
                                </li>
                                <li><hr class="dropdown-divider" /></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="#" @click.prevent="logout">
                                        Выход
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
        </div>
    </header>
</template>

<script>
import axios from 'axios';
import route from '../route';

export default {
    name: 'TheHeader',
    data() {
        return {
            token: null,
            avatar: null,
        };
    },
    watch: {
        // Вход и выход меняют адрес — перечитываем состояние навигации.
        $route() {
            this.syncAuth();
        },
    },
    methods: {
        /**
         * Читает токен и аватар из localStorage.
         */
        syncAuth() {
            this.token = localStorage.getItem('api_token');
            this.avatar = localStorage.getItem('user_avatar');
        },
        logout() {
            axios
                .post(route('logout'))
                .catch(() => {
                    // Даже если запрос не прошёл, локальную сессию сбрасываем.
                })
                .finally(() => {
                    localStorage.removeItem('api_token');
                    localStorage.removeItem('user_avatar');
                    delete axios.defaults.headers.common['Authorization'];

                    this.syncAuth();
                    this.$router.push({ name: 'PageHome' });
                });
        },
    },
    mounted() {
        this.syncAuth();
    },
};
</script>

<style scoped>
.nav-link {
    color: #495057;
}

.nav-link:hover,
.router-link-exact-active {
    color: #000 !important;
}

.router-link-exact-active {
    font-weight: 600;
}

/* На мобильных выпадающее меню не должно растягивать шапку. */
@media (max-width: 767.98px) {
    .navbar-collapse {
        padding-top: 0.75rem;
    }
}
</style>
