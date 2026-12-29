const MAX_RESULTS = 8;

export const buildArticleLinkHtml = (title, url) =>
    `<a href="${url.replaceAll('"', '&quot;')}">${title.replaceAll('<', '&lt;')}</a>`;

export const insertAtMessageField = (messageField, html) => {
    if (!messageField) {
        return;
    }

    const win = messageField.ownerDocument.defaultView;
    const editor = win?.tinymce?.get(messageField.id);
    if (editor) {
        editor.insertContent(html);
        editor.focus();

        return;
    }

    const start = messageField.selectionStart ?? messageField.value.length;
    const end = messageField.selectionEnd ?? messageField.value.length;
    const before = messageField.value.slice(0, start);
    const after = messageField.value.slice(end);
    messageField.value = `${before}${html}${after}`;
    messageField.focus();
};

export const initKnowledgeBaseInsertArticle = (doc = document, win = window) => {
    const root = doc.querySelector('[data-kb-insert-article]');
    if (!root) {
        return;
    }

    const messageField = doc.querySelector('textarea[name="message"]');
    const searchUrl = root.dataset.kbSearchUrl;
    const suggestUrl = root.dataset.kbSuggestUrl;
    const trigger = root.querySelector('[data-kb-insert-trigger]');
    const popover = root.querySelector('[data-kb-insert-popover]');
    const searchInput = root.querySelector('[data-kb-insert-search]');
    const results = root.querySelector('[data-kb-insert-results]');
    const empty = root.querySelector('[data-kb-insert-empty]');
    const suggestedList = root.querySelector('[data-kb-suggested-list]');
    let activeIndex = -1;
    let currentArticles = [];

    const closePopover = () => {
        popover.hidden = true;
        activeIndex = -1;
        trigger.focus();
    };

    const renderResults = (articles) => {
        currentArticles = articles.slice(0, MAX_RESULTS);
        results.replaceChildren();
        empty.hidden = currentArticles.length !== 0;
        currentArticles.forEach((article, index) => {
            const item = doc.createElement('li');
            item.setAttribute('role', 'option');
            item.tabIndex = -1;
            item.textContent = article.title;
            item.dataset.index = String(index);
            item.addEventListener('click', () => selectArticle(article));
            results.appendChild(item);
        });
    };

    const selectArticle = (article) => {
        insertAtMessageField(messageField, buildArticleLinkHtml(article.title, article.url));
        closePopover();
    };

    const fetchJson = async (url, options) => {
        const response = await win.fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            ...options,
        });
        if (!response.ok) {
            return { articles: [] };
        }

        return response.json();
    };

    const runSearch = async (term) => {
        if (term.trim().length < 2) {
            renderResults([]);

            return;
        }
        const url = new URL(searchUrl, win.location.origin);
        url.searchParams.set('q', term.trim());
        const payload = await fetchJson(url);
        renderResults(payload.articles ?? []);
    };

    const loadSuggestions = async () => {
        const term = root.dataset.kbSuggestQuery?.trim() ?? '';
        if (term === '') {
            suggestedList.replaceChildren();

            return;
        }
        const csrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const payload = await fetchJson(suggestUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ q: term }),
        });
        suggestedList.replaceChildren();
        (payload.articles ?? []).forEach((article) => {
            const item = doc.createElement('li');
            const link = doc.createElement('a');
            link.href = article.url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = article.title;
            item.appendChild(link);
            suggestedList.appendChild(item);
        });
    };

    trigger?.addEventListener('click', () => {
        popover.hidden = false;
        searchInput.value = '';
        renderResults([]);
        searchInput.focus();
    });

    searchInput?.addEventListener('input', () => {
        runSearch(searchInput.value);
    });

    searchInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closePopover();

            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            activeIndex = Math.min(activeIndex + 1, currentArticles.length - 1);
            results.querySelector(`[data-index="${activeIndex}"]`)?.focus();

            return;
        }
        if (event.key === 'ArrowUp') {
            event.preventDefault();
            activeIndex = Math.max(activeIndex - 1, 0);
            results.querySelector(`[data-index="${activeIndex}"]`)?.focus();

            return;
        }
        if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectArticle(currentArticles[activeIndex]);
        }
    });

    doc.addEventListener('click', (event) => {
        if (!popover.hidden && !root.contains(event.target)) {
            closePopover();
        }
    });

    loadSuggestions();
};