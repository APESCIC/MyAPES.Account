(function () {
    var close = document.querySelector('[data-live-chat-close]');
    if (close) {
        close.addEventListener('click', function () {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({ type: 'myapes-live-chat-close' }, '*');
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'myapes-live-chat-close' }, '*');
        }
    });

    var first = document.querySelector('[data-live-chat-first]');
    if (first && typeof first.focus === 'function') {
        first.focus();
    }

    var form = document.querySelector('[data-live-chat-start]');
    var transcript = document.querySelector('[data-live-chat-transcript]');
    if (!form || !transcript) {
        return;
    }

    var csrf = document.querySelector('meta[name="csrf-token"]');
    var state = {
        publicId: sessionStorage.getItem('myapes-live-chat-id') || '',
        token: sessionStorage.getItem('myapes-live-chat-token') || '',
        lastId: 0,
        timer: null,
    };

    function headers(json) {
        var result = {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : '',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (json) {
            result['Content-Type'] = 'application/json';
        }
        if (state.token) {
            result['X-Live-Chat-Token'] = state.token;
        }
        return result;
    }

    function remember() {
        sessionStorage.setItem('myapes-live-chat-id', state.publicId);
        sessionStorage.setItem('myapes-live-chat-token', state.token);
        sessionStorage.setItem('myapes-live-chat-after', String(state.lastId));
    }

    function render(messages) {
        messages.forEach(function (message) {
            if (message.id <= state.lastId) {
                return;
            }
            var item = document.createElement('li');
            item.setAttribute('data-message-id', String(message.id));
            item.textContent = message.body;
            transcript.appendChild(item);
            state.lastId = message.id;
        });
        remember();
    }

    function poll() {
        if (!state.publicId || !state.token) {
            return;
        }
        fetch('/embed/chat/conversations/' + encodeURIComponent(state.publicId) + '/messages?after_id=' + state.lastId, {
            credentials: 'same-origin',
            headers: headers(false),
        })
            .then(function (response) {
                return response.ok ? response.json() : { messages: [] };
            })
            .then(function (payload) {
                render(payload.messages || []);
            })
            .catch(function () {});
    }

    function hideSuggestions() {
        var suggestions = document.querySelector('[data-live-chat-suggestions]');
        if (suggestions) {
            suggestions.hidden = true;
        }
    }

    function startPolling() {
        if (state.timer) {
            return;
        }
        hideSuggestions();
        poll();
        state.timer = window.setInterval(poll, 2000);
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var data = new FormData(form);
        var message = String(data.get('message') || '').trim();
        if (!message) {
            return;
        }

        var request;
        if (!state.publicId) {
            request = fetch('/embed/chat/conversations', {
                method: 'POST',
                credentials: 'same-origin',
                headers: headers(true),
                body: JSON.stringify({
                    name: data.get('name'),
                    email: data.get('email'),
                    company: data.get('company'),
                    message: message,
                }),
            }).then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        throw new Error('start failed');
                    }
                    state.publicId = payload.public_id;
                    state.token = payload.token;
                    render(payload.messages || []);
                    remember();
                    startPolling();
                });
            });
        } else {
            request = fetch('/embed/chat/conversations/' + encodeURIComponent(state.publicId) + '/messages', {
                method: 'POST',
                credentials: 'same-origin',
                headers: headers(true),
                body: JSON.stringify({
                    message: message,
                    company: data.get('company'),
                }),
            }).then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        throw new Error('send failed');
                    }
                    if (payload.message) {
                        render([payload.message]);
                    }
                });
            });
        }

        request.then(function () {
            form.querySelector('[name="message"]').value = '';
        }).catch(function () {});
    });

    if (state.publicId && state.token) {
        startPolling();
    }
})();
