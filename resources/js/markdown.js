import { marked } from 'marked';
import DOMPurify from 'dompurify';

/**
 * Настройки рендера: заголовкам добавляем id, чтобы работали якоря,
 * а внешние ссылки открываются в новой вкладке.
 */
const renderer = new marked.Renderer();

renderer.link = function ({ href, title, tokens }) {
    const text = this.parser.parseInline(tokens);
    const isExternal = /^https?:\/\//i.test(href || '');

    return `<a href="${href}"${title ? ` title="${title}"` : ''}${isExternal ? ' target="_blank" rel="noopener noreferrer"' : ''}>${text}</a>`;
};

marked.setOptions({
    renderer,
    gfm: true,
    breaks: false,
});

/**
 * Рендерит Markdown в безопасный HTML.
 *
 * DOMPurify вырезает <script>, обработчики on* и прочие опасные конструкции,
 * поэтому свободный HTML в тексте статьи не станет XSS.
 */
export function renderMarkdown(text) {
    if (!text) {
        return '';
    }

    const html = marked.parse(String(text));

    return DOMPurify.sanitize(html, {
        ADD_ATTR: ['target', 'rel'],
    });
}

/**
 * Убирает markdown в чистый текст — для мета-описаний и превью.
 */
export function stripMarkdown(text) {
    if (!text) {
        return '';
    }

    return String(text)
        .replace(/```[\s\S]*?```/g, ' ')
        .replace(/!\[[^\]]*\]\([^)]*\)/g, ' ')
        .replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
        .replace(/^[#>*\-+\d.\s]+/gm, '')
        .replace(/[*_`~]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
}
