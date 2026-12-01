/**
 * MyAPES Account embed loader.
 * Mounts an iframe for data-myapes-form-embed and data-myapes-ticket-embed.
 * The script URL may be /embed/forms/loader.js or /embed/tickets/loader.js.
 */
(function () {
  'use strict';

  var SOURCES = {
    'myapes-ticket-embed': true,
    'myapes-form-embed': true
  };

  var MARKERS = ['/embed/forms/loader.js', '/embed/tickets/loader.js'];

  function scriptContext() {
    var scripts = document.getElementsByTagName('script');
    for (var i = 0; i < scripts.length; i++) {
      var src = scripts[i].src || '';
      for (var m = 0; m < MARKERS.length; m++) {
        var idx = src.indexOf(MARKERS[m]);
        if (idx !== -1) {
          return {
            root: src.slice(0, idx),
            prefix: MARKERS[m].replace(/\/loader\.js$/, '')
          };
        }
      }
    }
    return null;
  }

  function mount(el, ctx) {
    var key = el.getAttribute('data-public-key');
    if (!key || !ctx) return;

    var iframe = document.createElement('iframe');
    iframe.title = 'Open a ticket';
    iframe.setAttribute('loading', 'lazy');
    iframe.style.width = '100%';
    iframe.style.border = '0';
    iframe.style.minHeight = '320px';
    iframe.style.overflow = 'hidden';
    el.appendChild(iframe);

    var tokenUrl = ctx.root + ctx.prefix + '/' + encodeURIComponent(key) + '/token';
    fetch(tokenUrl, {
      method: 'GET',
      credentials: 'omit',
      headers: { Accept: 'application/json' }
    })
      .then(function (res) {
        if (!res.ok) throw new Error('token');
        return res.json();
      })
      .then(function (data) {
        var url = data.form_url + '?token=' + encodeURIComponent(data.token) +
          '&parent_origin=' + encodeURIComponent(window.location.origin);
        var theme = el.getAttribute('data-theme');
        if (theme) {
          url += '&theme=' + encodeURIComponent(theme);
        }
        iframe.src = url;
      })
      .catch(function () {
        el.textContent = 'This form could not be loaded.';
      });

    window.addEventListener('message', function (event) {
      var data = event.data;
      if (!data || !SOURCES[data.source]) return;
      if (iframe.contentWindow !== event.source) return;
      if (data.type === 'height' && typeof data.height === 'number') {
        iframe.style.height = Math.max(240, data.height) + 'px';
      }
      if (data.type === 'submitted') {
        el.dispatchEvent(new CustomEvent('myapes-form-submitted', { detail: data }));
        el.dispatchEvent(new CustomEvent('myapes-ticket-submitted', { detail: data }));
      }
    });
  }

  function boot() {
    var ctx = scriptContext();
    if (!ctx) return;
    var nodes = document.querySelectorAll('[data-myapes-form-embed][data-public-key], [data-myapes-ticket-embed][data-public-key]');
    for (var i = 0; i < nodes.length; i++) {
      if (!nodes[i].getAttribute('data-mounted')) {
        nodes[i].setAttribute('data-mounted', '1');
        mount(nodes[i], ctx);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();