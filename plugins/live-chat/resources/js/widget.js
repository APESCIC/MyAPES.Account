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
    var closedBanner = document.querySelector('[data-live-chat-closed]');
    if (!form || !transcript) {
        return;
    }

    var submitField = document.querySelector('[data-live-chat-submit-token]');
    var state = {
        publicId: sessionStorage.getItem('myapes-live-chat-id') || '',
        token: sessionStorage.getItem('myapes-live-chat-token') || '',
        lastId: 0,
        timer: null,
        visible: true,
        closed: false,
    };

    function headers(json) {
        var result = {
            Accept: 'application/json',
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

    function showClosed(message) {
        state.closed = true;
        stopPolling();
        form.hidden = true;
        if (closedBanner) {
            closedBanner.hidden = false;
            if (message) {
                closedBanner.textContent = message;
            }
        }
    }

    function showError(message) {
        if (!closedBanner || state.closed) {
            return;
        }
        closedBanner.hidden = false;
        closedBanner.textContent = message || 'Something went wrong. Please try again.';
    }

    function poll() {
        if (!state.publicId || !state.token || !state.visible || state.closed) {
            return;
        }
        fetch('/embed/chat/conversations/' + encodeURIComponent(state.publicId) + '/messages?after_id=' + state.lastId, {
            credentials: 'omit',
            headers: headers(false),
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    if (payload.status === 'closed') {
                        showClosed();
                        return null;
                    }
                    return response.ok ? payload : { messages: [] };
                });
            })
            .then(function (payload) {
                if (payload) {
                    render(payload.messages || []);
                }
            })
            .catch(function () {});
    }

    function hideSuggestions() {
        var suggestions = document.querySelector('[data-live-chat-suggestions]');
        if (suggestions) {
            suggestions.hidden = true;
        }
    }

    function stopPolling() {
        if (state.timer) {
            window.clearInterval(state.timer);
            state.timer = null;
        }
    }

    function startPolling() {
        if (state.timer || state.closed) {
            return;
        }
        hideSuggestions();
        poll();
        state.timer = window.setInterval(poll, 2000);
    }

    window.addEventListener('message', function (event) {
        if (!event.data || event.data.type !== 'myapes-live-chat-visible') {
            return;
        }
        state.visible = Boolean(event.data.visible);
        if (state.visible && state.publicId && state.token) {
            poll();
            startPolling();
        } else {
            stopPolling();
        }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (state.closed) {
            return;
        }
        var data = new FormData(form);
        var message = String(data.get('message') || '').trim();
        if (!message) {
            return;
        }

        var request;
        if (!state.publicId) {
            request = fetch('/embed/chat/conversations', {
                method: 'POST',
                credentials: 'omit',
                headers: headers(true),
                body: JSON.stringify({
                    name: data.get('name'),
                    email: data.get('email'),
                    company: data.get('company'),
                    message: message,
                    parent_origin: data.get('parent_origin') || '',
                    embed_submit_token: submitField ? submitField.value : '',
                }),
            }).then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        throw new Error(payload.message || 'start failed');
                    }
                    state.publicId = payload.public_id;
                    state.token = payload.token;
                    render(payload.messages || []);
                    remember();
                    if (state.visible) {
                        startPolling();
                    }
                });
            });
        } else {
            request = fetch('/embed/chat/conversations/' + encodeURIComponent(state.publicId) + '/messages', {
                method: 'POST',
                credentials: 'omit',
                headers: headers(true),
                body: JSON.stringify({
                    message: message,
                    company: data.get('company'),
                }),
            }).then(function (response) {
                return response.json().then(function (payload) {
                    if (response.status === 409) {
                        showClosed(payload.message);
                        throw new Error('closed');
                    }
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
            if (closedBanner && !state.closed) {
                closedBanner.hidden = true;
            }
            form.querySelector('[name="message"]').value = '';
        }).catch(function (error) {
            if (error && error.message === 'closed') {
                return;
            }
            showError(error && error.message ? error.message : '');
        });
    });

    if (state.publicId && state.token && state.visible) {
        startPolling();
    }
})();