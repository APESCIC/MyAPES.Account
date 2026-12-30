(function () {
    var root = document.querySelector('[data-live-chat-console][data-live-chat-poll]');
    if (!root) {
        return;
    }

    var transcript = root.querySelector('[data-live-chat-console-transcript]');
    var pollUrl = root.getAttribute('data-live-chat-poll');
    var lastId = 0;
    if (transcript) {
        transcript.querySelectorAll('[data-message-id]').forEach(function (item) {
            lastId = Math.max(lastId, Number(item.getAttribute('data-message-id') || '0'));
        });
    }

    var saved = root.querySelector('[data-live-chat-saved-reply]');
    var reply = root.querySelector('[data-live-chat-reply]');
    if (saved && reply) {
        saved.addEventListener('change', function () {
            if (saved.value) {
                reply.value = saved.value;
                reply.focus();
            }
        });
    }

    function render(messages) {
        if (!transcript) {
            return;
        }
        messages.forEach(function (message) {
            if (message.id <= lastId) {
                return;
            }
            var item = document.createElement('li');
            item.setAttribute('data-message-id', String(message.id));
            if (message.visibility === 'internal') {
                item.setAttribute('data-internal', 'true');
                item.textContent = message.body;
            } else {
                item.textContent = message.body;
            }
            transcript.appendChild(item);
            lastId = message.id;
        });
    }

    function poll() {
        fetch(pollUrl + '?after_id=' + lastId, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(function (response) {
                return response.ok ? response.json() : { messages: [] };
            })
            .then(function (payload) {
                render(payload.messages || []);
            })
            .catch(function () {});
    }

    poll();
    window.setInterval(poll, 2000);
})();
