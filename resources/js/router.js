import { createRouter, createWebHistory } from 'vue-router';

const router = createRouter({
    history: createWebHistory(),
    scrollBehavior(to, from, savedPosition) {
        // Возврат «назад» восстанавливает позицию, новый переход — наверх.
        if (savedPosition) {
            return savedPosition;
        }

        return { top: 0 };
    },
    routes: [
        {
            path: '/',
            name: 'PageHome',
            component: () => import('./components/PageHome.vue'),
        },
        {
            path: '/blog',
            name: 'PageBlog',
            component: () => import('./components/PageBlog.vue'),
        },
        {
            path: '/blog/:slug',
            name: 'PagePost',
            component: () => import('./components/PagePost.vue'),
        },
        {
            path: '/login',
            name: 'AuthLogin',
            component: () => import('./components/AuthLogin.vue'),
        },
        {
            path: '/logout',
            name: 'logout',
        },
        {
            path: '/singup',
            name: 'AuthSingup',
            component: () => import('./components/AuthSingup.vue'),
        },
        {
            path: '/users',
            name: 'PageUsers',
            component: () => import('./components/Users.vue'),
        },
        {
            path: '/contacts',
            name: 'PageContacts',
            component: () => import('./components/PageContacts.vue'),
        },
        {
            path: '/about',
            name: 'PageAbout',
            component: () => import('./components/PageAbout.vue'),
        },
        {
            path: '/team',
            name: 'PageTeam',
            component: () => import('./components/PageTeam.vue'),
        },
        {
            // Неизвестный адрес — показываем страницу «не найдено», а не пустой экран.
            path: '/:pathMatch(.*)*',
            name: 'NotFound',
            component: () => import('./components/PageNotFound.vue'),
        },
    ],
});

// сюда надо добавлять роуты, которым нужен доступ через middleware
// router.beforeEach((to, from) => {
//     const token = localStorage.getItem('api_token');
//     if (!token && to.name !== 'AuthLogin' && to.name !== 'AuthSingup') {
//         return { name: 'AuthLogin' };
//     }
// });

export default router;
