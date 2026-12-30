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
})();
