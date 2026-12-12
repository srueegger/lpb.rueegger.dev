// Asks for confirmation before submitting destructive forms (data-confirm="…").
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

// Freighter calculator: recalculates the ship counts when the loot share changes.
const formatNumber = (n) => n.toLocaleString('de-DE');
document.addEventListener('input', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.classList.contains('loot-percent')) {
        return;
    }
    const box = input.closest('.freighters');
    const percent = Math.min(100, Math.max(0, parseInt(input.value, 10) || 0));
    const loot = Math.floor(parseInt(box.dataset.total, 10) * percent / 100);
    box.querySelector('.loot-amount').textContent = formatNumber(loot);
    box.querySelectorAll('[data-capacity]').forEach((item) => {
        const count = Math.ceil(loot / parseInt(item.dataset.capacity, 10));
        const target = item.querySelector('.ship-count');
        const text = formatNumber(count);
        if (target.textContent !== text) {
            target.textContent = text;
            target.classList.remove('bump');
            void target.offsetWidth; // restart the animation
            target.classList.add('bump');
        }
    });
});

// Selects marked with data-autosubmit submit their form on change.
document.addEventListener('change', (event) => {
    const select = event.target;
    if (select instanceof HTMLSelectElement && select.hasAttribute('data-autosubmit')) {
        select.form?.submit();
    }
});

// Name suggestions for search fields marked with data-suggest. Coordinates get no suggestions.
const looksLikeCoordinates = (value) => /^[\d\s:.\/()]+$/.test(value);
document.querySelectorAll('input[data-suggest]').forEach((input) => {
    const host = input.closest('form');
    host.classList.add('suggest-host');
    const list = document.createElement('ul');
    list.className = 'suggest-list';
    list.hidden = true;
    host.appendChild(list);

    let timer = null;
    let lastQuery = '';
    let active = -1;
    let controller = null;

    const close = () => { list.hidden = true; active = -1; };
    const links = () => [...list.querySelectorAll('a')];
    const highlight = (index) => {
        const items = links();
        items.forEach((a, i) => a.classList.toggle('active', i === index));
        active = index;
    };

    const render = (items) => {
        list.replaceChildren();
        items.forEach((item) => {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = item.url;
            const type = document.createElement('span');
            type.className = 'suggest-type';
            type.textContent = item.type;
            const label = document.createElement('strong');
            label.textContent = item.label;
            a.append(type, label);
            if (item.diplomacy && item.diplomacy !== 'neutral') {
                const dip = document.createElement('span');
                dip.className = 'dip dip-' + item.diplomacy;
                dip.textContent = { ally: 'verbündet', nap: 'NAP', enemy: 'Feind' }[item.diplomacy] ?? item.diplomacy;
                a.append(dip);
            }
            if (item.detail) {
                const detail = document.createElement('span');
                detail.className = 'suggest-detail';
                detail.textContent = item.detail;
                a.append(detail);
            }
            li.append(a);
            list.append(li);
        });
        active = -1;
        list.hidden = items.length === 0;
    };

    const load = async (query) => {
        controller?.abort();
        controller = new AbortController();
        try {
            const response = await fetch('/search/suggest?q=' + encodeURIComponent(query), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (response.ok && input.value.trim() === query) {
                render(await response.json());
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                close();
            }
        }
    };

    input.addEventListener('input', () => {
        const query = input.value.trim();
        clearTimeout(timer);
        if (query.length < 2 || looksLikeCoordinates(query)) {
            lastQuery = '';
            close();
            return;
        }
        if (query === lastQuery) {
            return;
        }
        lastQuery = query;
        timer = setTimeout(() => load(query), 150);
    });

    input.addEventListener('keydown', (event) => {
        const items = links();
        if (list.hidden || items.length === 0) {
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            highlight((active + 1) % items.length);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            highlight((active - 1 + items.length) % items.length);
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            window.location.href = items[active].href;
        } else if (event.key === 'Escape') {
            close();
        }
    });

    input.addEventListener('focus', () => {
        if (links().length > 0 && input.value.trim() === lastQuery) {
            list.hidden = false;
        }
    });
    document.addEventListener('click', (event) => {
        if (!host.contains(event.target)) {
            close();
        }
    });
});

// Top bar shadow once the page is scrolled.
const topbar = document.querySelector('.topbar');
if (topbar) {
    const onScroll = () => topbar.classList.toggle('scrolled', window.scrollY > 4);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

// Success and info messages fade out after a few seconds.
document.querySelectorAll('.container > .flash-success, .container > .flash-info').forEach((flash) => {
    setTimeout(() => {
        flash.classList.add('is-leaving');
        flash.addEventListener('transitionend', () => flash.remove(), { once: true });
    }, 4500);
});

// Submit buttons show a spinner while the request runs (after a possible confirm dialog).
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
        return;
    }
    const button = event.submitter ?? form.querySelector('button[type="submit"]');
    if (button?.classList.contains('button')) {
        requestAnimationFrame(() => button.classList.add('is-loading'));
    }
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.button.is-loading').forEach((b) => b.classList.remove('is-loading'));
});

// Mobile menu: hamburger toggle, closes on Escape or when a link is chosen.
const menuToggle = document.querySelector('.menu-toggle');
if (menuToggle && topbar) {
    const setOpen = (open) => {
        topbar.classList.toggle('menu-open', open);
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.setAttribute('aria-label', open ? 'Menü schliessen' : 'Menü öffnen');
    };
    menuToggle.addEventListener('click', () => setOpen(!topbar.classList.contains('menu-open')));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && topbar.classList.contains('menu-open')) {
            setOpen(false);
            menuToggle.focus();
        }
    });
    document.querySelectorAll('#main-menu a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    window.matchMedia('(min-width: 721px)').addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
}

// Research steppers: − / + buttons and a live effect line ("+60 % Feuerkraft").
const updateEffect = (input) => {
    const effect = document.querySelector(`[data-effect-for="${input.id}"]`);
    if (!effect) {
        return;
    }
    const level = Math.max(0, parseInt(input.value, 10) || 0);
    effect.textContent = level > 0 ? `+${level * 10} % ${effect.dataset.unit}` : 'Kein Bonus';
    effect.classList.toggle('is-zero', level === 0);
};
document.querySelectorAll('.stepper input').forEach((input) => {
    updateEffect(input);
    input.addEventListener('input', () => updateEffect(input));
});
document.addEventListener('click', (event) => {
    const button = event.target.closest?.('.stepper-btn');
    if (!button) {
        return;
    }
    const input = document.getElementById(button.dataset.target);
    const min = parseInt(input.min, 10) || 0;
    const max = parseInt(input.max, 10) || 30;
    const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || 0) + parseInt(button.dataset.step, 10)));
    if (String(next) !== input.value) {
        input.value = String(next);
        input.classList.remove('bump');
        void input.offsetWidth;
        input.classList.add('bump');
        updateEffect(input);
    }
});

// Dialogs: buttons with data-open-dialog="id" open a <dialog>; close button, Escape and backdrop click close it.
const closeDialog = (dialog) => {
    if (!dialog.open || dialog.classList.contains('is-closing')) {
        return;
    }
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        dialog.close();
        return;
    }
    dialog.classList.add('is-closing');
    dialog.addEventListener('animationend', () => {
        dialog.classList.remove('is-closing');
        dialog.close();
    }, { once: true });
};
document.querySelectorAll('[data-open-dialog]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.openDialog);
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }
    button.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeDialog(dialog);
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-close-dialog]')) {
            closeDialog(dialog);
        }
    });
});
