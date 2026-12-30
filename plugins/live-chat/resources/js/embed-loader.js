(function () {
    var script = document.currentScript;
    if (!script) {
        return;
    }

    var configUrl = new URL('/embed/chat/config', script.src);
    var widgetOrigin = configUrl.origin;
    var parentOrigin = window.location.origin;

    fetch(configUrl.toString(), { credentials: 'omit', headers: { Origin: parentOrigin } })
        .then(function (response) {
            if (!response.ok) {
                return null;
            }
            return response.json();
        })
        .then(function (config) {
            if (!config || !config.available) {
                return;
            }

            var style = document.createElement('style');
            style.setAttribute('data-myapes-chat-style', '');
            style.textContent = [
                '[data-myapes-chat-launcher]{position:fixed;right:1rem;bottom:1rem;z-index:2147483000;',
                'min-height:2.75rem;padding:0.65rem 1rem;border:1px solid #5a8589;border-radius:999px;',
                'background:#0f4c5c;color:#fff;font:600 1rem/1.3 "Nunito Sans",system-ui,sans-serif;cursor:pointer;}',
                '[data-myapes-chat-launcher]:focus-visible{outline:3px solid #f4b942;outline-offset:2px;}',
                '[data-myapes-chat-frame]{position:fixed;right:1rem;bottom:4.5rem;z-index:2147483000;',
                'width:min(22rem,calc(100vw - 2rem));height:min(40rem,calc(100vh - 5.5rem));border:0;',
                'border-radius:0.75rem;box-shadow:0 0.75rem 2rem rgba(15,40,48,0.28);background:#f4fbfb;}',
            ].join('');

            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-myapes-chat-launcher', '');
            button.setAttribute('aria-expanded', 'false');
            button.setAttribute('aria-controls', 'myapes-chat-frame');
            button.textContent = config.launcher_label || 'Chat with us';

            var frameUrl = new URL(config.frame_url, script.src);
            frameUrl.searchParams.set('parent_origin', parentOrigin);

            var frame = document.createElement('iframe');
            frame.id = 'myapes-chat-frame';
            frame.title = config.frame_title || 'Live chat';
            frame.src = frameUrl.toString();
            frame.hidden = true;
            frame.setAttribute('data-myapes-chat-frame', '');
            frame.setAttribute('tabindex', '0');

            function notifyVisible(visible) {
                if (!frame.contentWindow) {
                    return;
                }
                frame.contentWindow.postMessage(
                    { type: 'myapes-live-chat-visible', visible: visible },
                    widgetOrigin,
                );
            }

            function setOpen(open) {
                frame.hidden = !open;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
                notifyVisible(open);
                if (open) {
                    frame.focus();
                } else {
                    button.focus();
                }
            }

            button.addEventListener('click', function () {
                setOpen(frame.hidden);
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !frame.hidden) {
                    event.preventDefault();
                    setOpen(false);
                }
            });
            window.addEventListener('message', function (event) {
                if (event.origin !== widgetOrigin) {
                    return;
                }
                if (event.data && event.data.type === 'myapes-live-chat-close') {
                    setOpen(false);
                }
            });

            document.head.appendChild(style);
            document.body.appendChild(frame);
            document.body.appendChild(button);
        })
        .catch(function () {});
})();