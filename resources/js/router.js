import { createRouter, createWebHistory } from 'vue-router';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/',
            name: 'PageHome',
            component: () => import('./components/PageHome.vue'),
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
