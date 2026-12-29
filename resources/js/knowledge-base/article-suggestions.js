const MIN_LENGTH = 3;
const DEBOUNCE_MS = 300;

export const shouldSuggestArticles = (term) => term.trim().length >= MIN_LENGTH;

export const initKnowledgeBaseSubjectSuggestions = (doc = document, win = window) => {
  doc.querySelectorAll('[data-kb-subject-suggest]').forEach((root) => {
    const subject = root.querySelector('#subject');
    const list = root.querySelector('[data-kb-subject-results]');
    const url = root.dataset.kbSuggestUrl;
    if (!subject || !list || !url) {
      return;
    }
    let timer;
    const clear = () => {
      list.replaceChildren();
      list.hidden = true;
    };
    const render = (articles) => {
      list.replaceChildren();
      (articles ?? []).forEach((article) => {
        const item = doc.createElement('li');
        const link = doc.createElement('a');
        link.href = article.url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = article.title;
        item.appendChild(link);
        list.appendChild(item);
      });
      list.hidden = (articles ?? []).length === 0;
    };
    const fetchSuggestions = async (term) => {
      const csrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
      const response = await win.fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrf,
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ q: term }),
      });
      if (!response.ok) {
        clear();

        return;
      }
      const payload = await response.json();
      render(payload.articles ?? []);
    };
    subject.addEventListener('input', () => {
      win.clearTimeout(timer);
      const term = subject.value;
      if (!shouldSuggestArticles(term)) {
        clear();

        return;
      }
      timer = win.setTimeout(() => fetchSuggestions(term.trim()), DEBOUNCE_MS);
    });
  });

  const helpRoot = doc.querySelector('[data-help-kb-search]');
  if (helpRoot) {
    const input = helpRoot.querySelector('input[type="search"]');
    const list = helpRoot.querySelector('[data-kb-subject-results]');
    const url = helpRoot.dataset.kbSuggestUrl;
    if (input && list && url) {
      let timer;
      input.addEventListener('input', () => {
        win.clearTimeout(timer);
        const term = input.value;
        if (!shouldSuggestArticles(term)) {
          list.replaceChildren();
          list.hidden = true;

          return;
        }
        timer = win.setTimeout(async () => {
          const csrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
          const response = await win.fetch(url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
              'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ q: term.trim() }),
          });
          if (!response.ok) {
            return;
          }
          const payload = await response.json();
          list.replaceChildren();
          (payload.articles ?? []).forEach((article) => {
            const item = doc.createElement('li');
            const link = doc.createElement('a');
            link.href = article.url;
            link.textContent = article.title;
            item.appendChild(link);
            list.appendChild(item);
          });
          list.hidden = (payload.articles ?? []).length === 0;
        }, DEBOUNCE_MS);
      });
    }
  }
};