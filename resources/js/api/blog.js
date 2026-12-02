import axios from 'axios';
import route from '../route';

/**
 * Тонкий слой над API блога.
 *
 * Зачем: компонентам не нужно знать про тела ответов и параметры запросов,
 * а ошибки приводятся к одному виду.
 */

/**
 * Достаёт текст ошибки из ответа Laravel.
 */
export function errorMessage(error, fallback = 'Что-то пошло не так') {
    if (!error) {
        return fallback;
    }

    const data = error.response && error.response.data;

    if (!data) {
        return fallback;
    }

    if (typeof data.errors === 'string') {
        return data.errors;
    }

    if (data.errors && typeof data.errors === 'object') {
        const first = Object.values(data.errors)[0];

        if (Array.isArray(first) && first.length) {
            return first[0];
        }

        if (typeof first === 'string') {
            return first;
        }
    }

    return data.message || fallback;
}

/**
 * Список статей.
 *
 * @param {Object} params { q, tag, page, per_page, status }
 */
export async function fetchPosts(params = {}) {
    const response = await axios.get(route('posts.index'), {
        params: cleanParams(params),
    });

    return response.data.data || { items: [], pagination: null };
}

/**
 * Одна статья по слагу.
 */
export async function fetchPost(slug) {
    const response = await axios.get(route('posts.show', slug));

    return response.data.data;
}

/**
 * Теги с количеством статей.
 */
export async function fetchTags() {
    const response = await axios.get(route('tags.index'));

    return response.data.data || [];
}

/**
 * Убирает пустые параметры, чтобы не засорять URL и кеш.
 */
function cleanParams(params) {
    return Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== '' && value !== null && value !== undefined)
    );
}

export default {
    fetchPosts,
    fetchPost,
    fetchTags,
    errorMessage,
};
