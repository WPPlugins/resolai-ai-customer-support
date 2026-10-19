(function () {
    'use strict';

    // Loading state for buttons that send a request. The button keeps its exact size: its label stays
    // in place but hidden, and a spinner in the label's color shows on top. Used by WP Replai and the
    // Pro plugin: wpreplaiBusy(button, true) before the request, wpreplaiBusy(button, false) after.
    // Form submits that leave the page, and links marked data-wpreplai-busy, get it automatically.

    window.wpreplaiBusy = function (el, on) {
        if (!el) return;

        // Not disabled, so the button keeps its normal look. Repeat clicks and submits are blocked below.
        if (on) {
            el.style.setProperty('--wpreplai-busy-color', getComputedStyle(el).color);
            el.classList.add('wpreplai-is-busy');
            el.setAttribute('aria-busy', 'true');
            el.setAttribute('aria-disabled', 'true');
        } else {
            el.classList.remove('wpreplai-is-busy');
            el.removeAttribute('aria-busy');
            el.removeAttribute('aria-disabled');
        }
    };

    const busyButtonOf = form => form && (
        form.querySelector('.wpreplai-is-busy')
        || (form.id && document.querySelector('.wpreplai-is-busy[form="' + form.id + '"]'))
    );

    // While a button is loading, ignore more clicks on it (including Enter and Space) and more submits of its form
    document.addEventListener('click', e => {
        if (e.target.closest && e.target.closest('.wpreplai-is-busy')) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }, true);
    document.addEventListener('submit', e => {
        if (busyButtonOf(e.target)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }, true);

    // A form that really submits (nothing stopped it to send it in the background): the page is about to change
    document.addEventListener('submit', e => {
        const form = e.target;
        setTimeout(() => {
            if (e.defaultPrevented) return;
            const button = e.submitter
                || document.querySelector('[type="submit"][form="' + form.id + '"]')
                || form.querySelector('[type="submit"]');
            window.wpreplaiBusy(button, true);
        }, 0);
    });

    // Links that start something on the server, like connecting an account
    document.addEventListener('click', e => {
        const link = e.target.closest('a[data-wpreplai-busy]');
        if (link && !e.defaultPrevented && !e.metaKey && !e.ctrlKey && !e.shiftKey) window.wpreplaiBusy(link, true);
    });

    // Back to this page from the browser history: nothing is loading any more
    window.addEventListener('pageshow', e => {
        if (e.persisted) document.querySelectorAll('.wpreplai-is-busy').forEach(el => window.wpreplaiBusy(el, false));
    });
})();
