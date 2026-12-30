(function () {
    var script = document.currentScript;
    if (!script) {
        return;
    }

    var configUrl = new URL('/embed/chat/config', script.src);

    fetch(configUrl.toString(), { credentials: 'omit' })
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

            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-myapes-chat-launcher', '');
            button.setAttribute('aria-expanded', 'false');
            button.textContent = 'Chat with us';
            button.style.position = 'fixed';
            button.style.right = '1rem';
            button.style.bottom = '1rem';
            button.style.zIndex = '2147483000';

            var frame = document.createElement('iframe');
            frame.title = 'Live chat';
            frame.src = config.frame_url;
            frame.hidden = true;
            frame.setAttribute('data-myapes-chat-frame', '');
            frame.style.position = 'fixed';
            frame.style.right = '1rem';
            frame.style.bottom = '4.5rem';
            frame.style.width = '22rem';
            frame.style.height = '28rem';
            frame.style.border = '0';
            frame.style.zIndex = '2147483000';

            function setOpen(open) {
                frame.hidden = !open;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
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
                    setOpen(false);
                }
            });

            document.body.appendChild(frame);
            document.body.appendChild(button);
        })
        .catch(function () {});
})();
