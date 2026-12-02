import axios from 'axios';
import _ from 'lodash';
import router from './router';

window._ = _;

/**
 * Bootstrap 5 требует явной инициализации при использовании ESM-сборки.
 * Подключаем бандл целиком — он сам навешивает обработчики на data-bs-* атрибуты.
 */
import 'bootstrap';

/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.withCredentials = true;

const apiToken = localStorage.getItem('api_token');
if (apiToken) {
    axios.defaults.headers.common['Authorization'] = `Bearer ${apiToken}`;
}

// если попытаться подсунуть левый токен, то его удаляем
window.axios.interceptors.response.use(
    (response) => response,
    (err) => {
        if (err.response && (err.response.status === 401 || err.response.status === 419)) {
            localStorage.removeItem('api_token');
            delete axios.defaults.headers.common['Authorization'];
            router.push({ name: 'AuthLogin' });
        }

        return Promise.reject(err);
    }
);

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel.
 */
// import Echo from 'laravel-echo';
// import Pusher from 'pusher-js';
//
// window.Pusher = Pusher;
//
// window.Echo = new Echo({
//     broadcaster: 'pusher',
//     key: import.meta.env.VITE_PUSHER_APP_KEY,
//     cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
//     forceTLS: true,
// });
