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

// Selects and checkboxes marked with data-autosubmit submit their form on change.
document.addEventListener('change', (event) => {
    const field = event.target;
    if ((field instanceof HTMLSelectElement || field instanceof HTMLInputElement) && field.hasAttribute('data-autosubmit')) {
        field.form?.submit();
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
                dip.textContent = { own: 'eigene Allianz', ally: 'verbündet', nap: 'NAP', enemy: 'Feind' }[item.diplomacy] ?? item.diplomacy;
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
    // Height of the sticky bar, so the galaxy map can fill exactly the rest of the screen.
    const setTopbarHeight = () => document.documentElement.style.setProperty('--topbar-h', `${topbar.offsetHeight}px`);
    setTopbarHeight();
    window.addEventListener('resize', setTopbarHeight);
    const onScroll = () => topbar.classList.toggle('scrolled', window.scrollY > 4);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

// Success and info messages fade out after a few seconds.
document.querySelectorAll('.container > .flash-success:not(.has-link), .container > .flash-info:not(.has-link)').forEach((flash) => {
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
    if (effect.dataset.effectKind === 'radius') {
        // Wiki: viewing radius = 7.5 + level × (55.5 − 7.5) / 19
        effect.textContent = `Sichtweite ${(7.5 + level * 48 / 19).toFixed(2).replace('.', ',')} Systeme`;
        return;
    }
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

// Galaxy map: live coordinates under the pointer, click opens the 16 positions of a system.
const mapWrap = document.querySelector('[data-map]');
if (mapWrap) {
    const svg = mapWrap.querySelector('svg');
    const cursor = svg.querySelector('.map-cursor');
    const tip = mapWrap.querySelector('.map-tip');
    const minCoord = parseInt(mapWrap.dataset.min, 10);
    const maxCoord = parseInt(mapWrap.dataset.max, 10);
    const inRange = (x, y) => x >= minCoord && y >= minCoord && x <= maxCoord && y <= maxCoord;

    // Scale the map to the height left below its top edge, so it never needs scrolling.
    const fitMap = () => {
        const top = svg.getBoundingClientRect().top + window.scrollY;
        const card = mapWrap.closest('.map-card');
        const below = card ? parseFloat(getComputedStyle(card).paddingBottom) + 14 : 14;
        mapWrap.style.setProperty('--map-avail', `${Math.max(360, window.innerHeight - top - below)}px`);
    };
    fitMap();
    window.addEventListener('resize', fitMap);

    // Show or hide read-in systems without players; the choice is remembered in this browser.
    const scannedToggle = document.querySelector('[data-toggle-scanned]');
    if (scannedToggle) {
        const apply = () => mapWrap.classList.toggle('hide-scanned', !scannedToggle.checked);
        scannedToggle.checked = localStorage.getItem('lpb-map-scanned') !== 'off';
        apply();
        scannedToggle.addEventListener('change', () => {
            localStorage.setItem('lpb-map-scanned', scannedToggle.checked ? 'on' : 'off');
            apply();
        });
    }
    const galaxy = mapWrap.dataset.galaxy;
    const data = JSON.parse(document.getElementById('map-data')?.textContent || '{}');
    const dialog = document.getElementById('system-dialog');
    const content = dialog.querySelector('.system-content');
    let current = null;

    const cellAt = (event) => {
        const point = svg.createSVGPoint();
        point.x = event.clientX;
        point.y = event.clientY;
        const local = point.matrixTransform(svg.getScreenCTM().inverse());
        const x = Math.floor(local.x);
        const y = Math.floor(local.y);
        return inRange(x, y) ? { x, y } : null;
    };

    const pad = (n) => String(n).padStart(2, '0');

    const showTip = (cell, event) => {
        const key = `${cell.x}:${cell.y}`;
        const info = data[key];
        tip.replaceChildren();
        const title = document.createElement('strong');
        title.textContent = `${pad(cell.x)}:${pad(cell.y)}`;
        tip.append(title);
        const lines = [];
        if (info?.hub) {
            lines.push(`Embassy Hub: ${info.hub}, kein Spieler`);
        }
        if (info?.me) {
            lines.push('Hier hast du einen Planeten');
        }
        if (info?.planets) {
            lines.push(`${info.planets} Planet${info.planets === 1 ? '' : 'en'}: ${info.players}`);
        }
        if (info?.alliances) {
            lines.push(`Allianzen: ${info.alliances}`);
        }
        (info?.anomalies || []).forEach((a) => lines.push(`Anomalie: ${a}`));
        if (info?.scan) {
            if (info.scan.npc) {
                lines.push('Marauder (NPC) gesichtet');
            }
            if (info.scan.free) {
                lines.push(`${info.scan.free} kolonisierbar`);
            }
            lines.push(`System eingelesen ${info.scan.age}`);
        }
        lines.forEach((text) => {
            const line = document.createElement('span');
            line.textContent = text;
            tip.append(line);
        });
        tip.hidden = false;
        const box = mapWrap.getBoundingClientRect();
        let left = event.clientX - box.left + mapWrap.scrollLeft + 14;
        let top = event.clientY - box.top + mapWrap.scrollTop + 14;
        const maxLeft = mapWrap.scrollLeft + mapWrap.clientWidth - tip.offsetWidth - 6;
        if (left > maxLeft) {
            left = event.clientX - box.left + mapWrap.scrollLeft - tip.offsetWidth - 14;
        }
        tip.style.transform = `translate(${Math.max(0, left)}px, ${Math.max(0, top)}px)`;
    };

    svg.addEventListener('pointermove', (event) => {
        const cell = cellAt(event);
        if (!cell) {
            cursor.setAttribute('visibility', 'hidden');
            tip.hidden = true;
            svg.style.cursor = 'default';
            return;
        }
        cursor.setAttribute('x', cell.x);
        cursor.setAttribute('y', cell.y);
        cursor.setAttribute('visibility', 'visible');
        svg.style.cursor = 'pointer';
        showTip(cell, event);
    });
    svg.addEventListener('pointerleave', () => {
        cursor.setAttribute('visibility', 'hidden');
        tip.hidden = true;
    });

    const openSystem = async (x, y) => {
        if (!inRange(x, y)) {
            return;
        }
        current = { x, y };
        if (!dialog.open) {
            dialog.showModal();
        }
        content.classList.add('is-loading');
        try {
            const response = await fetch(`/map/system?g=${encodeURIComponent(galaxy)}&x=${x}&y=${y}`, {
                headers: { Accept: 'text/html' },
            });
            if (!response.ok) {
                throw new Error(String(response.status));
            }
            if (current.x === x && current.y === y) {
                content.innerHTML = await response.text();
            }
        } catch (error) {
            content.innerHTML = '<div class="dialog-body"><p class="flash flash-error">Das System konnte nicht geladen werden. Bitte versuche es noch einmal.</p></div>';
        } finally {
            content.classList.remove('is-loading');
        }
        const input = document.getElementById('goto-system');
        if (input) {
            input.value = `${x}:${y}`;
        }
        const url = new URL(window.location.href);
        url.searchParams.set('system', `${x}:${y}`);
        history.replaceState(null, '', url);
    };

    svg.addEventListener('click', (event) => {
        if (mapWrap.classList.contains('is-selecting')) {
            return;
        }
        const cell = cellAt(event);
        if (cell) {
            openSystem(cell.x, cell.y);
        }
    });

    const parseSystem = (value) => {
        const match = String(value).trim().match(/^\(?\s*(\d{1,3})\s*[:.\/]\s*(\d{1,3})/);
        return match ? { x: parseInt(match[1], 10), y: parseInt(match[2], 10) } : null;
    };

    document.querySelector('[data-map-goto]')?.addEventListener('submit', (event) => {
        const target = parseSystem(event.target.elements.system.value);
        if (target) {
            event.preventDefault();
            openSystem(target.x, target.y);
        }
    });

    // A short message at the bottom of the screen that fades out on its own.
    const toast = (message, type = 'success') => {
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.setAttribute('role', 'status');
        el.textContent = message;
        document.body.append(el);
        requestAnimationFrame(() => el.classList.add('is-visible'));
        setTimeout(() => {
            el.classList.remove('is-visible');
            setTimeout(() => el.remove(), 400);
        }, Math.max(2600, message.length * 55));
    };

    // Show a system as read in just now (after confirming it as empty).
    const markScanned = (x, y) => {
        const key = `${x}:${y}`;
        data[key] = { ...(data[key] || { planets: 0, players: '', alliances: '', anomalies: [] }), scan: { age: 'gerade eben', free: 0, npc: false } };
        const existing = svg.querySelector(`.sys-scanned[data-cell="${key}"]`);
        if (existing) {
            existing.classList.remove('is-stale');
        } else if (!(data[key].planets > 0)) {
            const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            rect.setAttribute('x', x + 0.05);
            rect.setAttribute('y', y + 0.05);
            rect.setAttribute('width', 0.9);
            rect.setAttribute('height', 0.9);
            rect.setAttribute('rx', 0.15);
            rect.setAttribute('class', 'sys-scanned');
            rect.dataset.cell = key;
            svg.insertBefore(rect, svg.querySelector('.map-selection'));
        }
    };

    // Select many systems (click or drag a rectangle) and confirm them as empty in one go.
    const selectPanel = document.querySelector('[data-map-select]');
    const selectForm = selectPanel?.querySelector('[data-select-form]');
    const selectLayer = svg.querySelector('.map-selection');
    const selectBox = svg.querySelector('.map-select-box');
    const maxSelect = parseInt(mapWrap.dataset.maxSelect || '400', 10);
    const selected = new Set();
    let selecting = false;
    let drag = null;
    const selectable = (key) => !(data[key]?.planets > 0) && !data[key]?.hub;

    const renderSelection = () => {
        selectLayer.replaceChildren();
        selected.forEach((key) => {
            const [x, y] = key.split(':').map(Number);
            const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            rect.setAttribute('x', x + 0.1);
            rect.setAttribute('y', y + 0.1);
            rect.setAttribute('width', 0.8);
            rect.setAttribute('height', 0.8);
            rect.setAttribute('rx', 0.12);
            rect.setAttribute('class', 'sys-selected');
            selectLayer.append(rect);
        });
        const count = selected.size;
        const counter = selectForm.querySelector('[data-select-count]');
        counter.textContent = count === 0 ? 'Noch nichts ausgewählt'
            : count > maxSelect ? `${count} ausgewählt, höchstens ${maxSelect} auf einmal`
                : `${count} System${count === 1 ? '' : 'e'} ausgewählt`;
        counter.classList.toggle('is-over', count > maxSelect);
        selectForm.querySelector('button[type="submit"]').disabled = count === 0 || count > maxSelect;
    };

    const setSelecting = (on) => {
        selecting = on;
        selected.clear();
        drag = null;
        selectBox.setAttribute('visibility', 'hidden');
        mapWrap.classList.toggle('is-selecting', on);
        selectForm.hidden = !on;
        selectPanel.querySelector('[data-select-start]').hidden = on;
        renderSelection();
    };

    const dragRange = (a, b) => ({
        x1: Math.min(a.x, b.x), x2: Math.max(a.x, b.x), y1: Math.min(a.y, b.y), y2: Math.max(a.y, b.y),
    });

    if (selectPanel && selectForm) {
        selectPanel.querySelector('[data-select-start]').addEventListener('click', () => setSelecting(true));
        selectForm.querySelector('[data-select-cancel]').addEventListener('click', () => setSelecting(false));
        document.addEventListener('keydown', (event) => {
            if (selecting && event.key === 'Escape' && !dialog.open) {
                setSelecting(false);
            }
        });

        svg.addEventListener('pointerdown', (event) => {
            if (!selecting || event.button !== 0) {
                return;
            }
            const cell = cellAt(event);
            if (!cell) {
                return;
            }
            event.preventDefault();
            svg.setPointerCapture(event.pointerId);
            drag = { start: cell, end: cell, adding: !selected.has(`${cell.x}:${cell.y}`) };
        });
        svg.addEventListener('pointermove', (event) => {
            if (!drag) {
                return;
            }
            const cell = cellAt(event);
            if (cell) {
                drag.end = cell;
            }
            const r = dragRange(drag.start, drag.end);
            selectBox.setAttribute('x', r.x1);
            selectBox.setAttribute('y', r.y1);
            selectBox.setAttribute('width', r.x2 - r.x1 + 1);
            selectBox.setAttribute('height', r.y2 - r.y1 + 1);
            selectBox.classList.toggle('is-removing', !drag.adding);
            selectBox.setAttribute('visibility', 'visible');
        });
        const finishDrag = () => {
            if (!drag) {
                return;
            }
            const r = dragRange(drag.start, drag.end);
            for (let x = r.x1; x <= r.x2; x++) {
                for (let y = r.y1; y <= r.y2; y++) {
                    const key = `${x}:${y}`;
                    if (!drag.adding) {
                        selected.delete(key);
                    } else if (selectable(key)) {
                        selected.add(key);
                    }
                }
            }
            drag = null;
            selectBox.setAttribute('visibility', 'hidden');
            renderSelection();
        };
        svg.addEventListener('pointerup', finishDrag);
        svg.addEventListener('pointercancel', finishDrag);

        selectForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (selected.size === 0 || selected.size > maxSelect) {
                return;
            }
            const button = selectForm.querySelector('button[type="submit"]');
            button.disabled = true;
            button.textContent = 'Speichere …';
            selectForm.elements.systems.value = [...selected].join(',');
            try {
                const response = await fetch(selectForm.action, {
                    method: 'POST', body: new FormData(selectForm), headers: { Accept: 'application/json' },
                });
                const result = await response.json();
                if (!result.ok) {
                    toast(result.message, 'error');
                    return;
                }
                result.confirmed.forEach((key) => {
                    const [x, y] = key.split(':').map(Number);
                    markScanned(x, y);
                });
                setSelecting(false);
                toast(result.message, result.skipped.length > 0 ? 'info' : 'success');
            } catch (error) {
                toast('Speichern fehlgeschlagen. Bitte versuche es noch einmal.', 'error');
            } finally {
                button.textContent = 'Als leer bestätigen';
                button.disabled = selected.size === 0;
            }
        });
    }

    // Planet planner: fog outside the own sight range, suggested next planets with their range.
    const plannerSide = document.querySelector('[data-planner]');
    const plannerLayer = svg.querySelector('.map-planner');
    if (plannerSide && plannerLayer) {
        const panel = plannerSide.querySelector('[data-planner-panel]');
        const body = plannerSide.querySelector('[data-planner-body]');
        const startButton = plannerSide.querySelector('[data-planner-start]');
        const ns = 'http://www.w3.org/2000/svg';
        const node = (name, attrs, parent) => {
            const el = document.createElementNS(ns, name);
            Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
            parent.appendChild(el);
            return el;
        };
        const pad = (n) => String(n).padStart(2, '0');
        const fmt = (n) => String(n).replace('.', ',');
        const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

        const draw = (plan) => {
            plannerLayer.replaceChildren();
            const x0 = Number(plannerLayer.dataset.x);
            const y0 = Number(plannerLayer.dataset.y);
            const size = Number(plannerLayer.dataset.size);
            const defs = node('defs', {}, plannerLayer);
            const clip = node('clipPath', { id: 'planner-clip' }, defs);
            node('rect', { x: x0, y: y0, width: size, height: size }, clip);
            const mask = node('mask', { id: 'planner-mask', maskUnits: 'userSpaceOnUse', x: x0, y: y0, width: size, height: size }, defs);
            node('rect', { x: x0, y: y0, width: size, height: size, fill: '#fff' }, mask);
            plan.suggestions.forEach((s) => node('circle', { cx: s.x + 0.5, cy: s.y + 0.5, r: plan.radius, fill: '#8c8c8c' }, mask));
            plan.own.forEach((p) => node('circle', { cx: p.x + 0.5, cy: p.y + 0.5, r: plan.radius, fill: '#000' }, mask));
            node('rect', { x: x0, y: y0, width: size, height: size, class: 'planner-fog', mask: 'url(#planner-mask)' }, plannerLayer);

            const rings = node('g', { 'clip-path': 'url(#planner-clip)' }, plannerLayer);
            const seen = new Set();
            plan.own.forEach((p) => {
                const key = `${p.x}:${p.y}`;
                if (!seen.has(key)) {
                    seen.add(key);
                    node('circle', { cx: p.x + 0.5, cy: p.y + 0.5, r: plan.radius, class: 'planner-ring' }, rings);
                }
            });
            plan.suggestions.forEach((s) => node('circle', { cx: s.x + 0.5, cy: s.y + 0.5, r: plan.radius, class: 'planner-ring is-new' }, rings));
            plan.suggestions.forEach((s, i) => {
                const mark = node('g', { class: 'planner-mark', 'data-go': `${s.x}:${s.y}` }, plannerLayer);
                node('circle', { cx: s.x + 0.5, cy: s.y + 0.5, r: 1.55 }, mark);
                node('text', { x: s.x + 0.5, y: s.y + 0.5 }, mark).textContent = String(i + 1);
            });
        };

        const describe = (plan) => {
            const own = plan.own.length;
            const lines = [
                `<p>Astronomie ${plan.astronomy}: Sichtweite ${fmt(plan.radius)} Systeme um jeden Planeten.</p>`,
                `<p>${plan.planet_count} von ${plan.max_planets} Planeten (${esc(plan.branch)}), ${own} davon in dieser Galaxie.
                    Du siehst <strong>${fmt(plan.covered)} %</strong> der Karte.</p>`,
            ];
            if (own === 0) {
                lines.push('<p class="hint">Hier sind noch keine Planeten von dir bekannt. Lies die Systeme mit deinen Planeten ein, damit der Planer von ihnen ausgeht.</p>');
            }
            if (plan.suggestions.length === 0) {
                lines.push(plan.planet_count >= plan.max_planets
                    ? '<p>Du hast alle Planeten, die dein Zweig erlaubt.</p>'
                    : '<p>Du siehst schon die ganze Karte.</p>');
            } else {
                const items = plan.suggestions.map((s) => {
                    const note = s.free === null ? 'Positionen nicht bekannt' : `${s.free} freie Position${s.free === 1 ? '' : 'en'} bekannt`;
                    return `<li><button type="button" class="planner-go" data-go="${s.x}:${s.y}">System ${pad(s.x)}:${pad(s.y)}</button>
                        <span class="planner-gain">+${fmt(s.gain)} % → ${fmt(s.covered)} %</span>
                        <span class="planner-note">${note}</span></li>`;
                }).join('');
                lines.push(`<p class="planner-sub">Nächste Planeten, in dieser Reihenfolge:</p><ol class="planner-list">${items}</ol>`);
                if (plan.suggestions.length < plan.max_planets - plan.planet_count) {
                    lines.push('<p class="hint">Danach siehst du die ganze Karte, weitere Planeten bringen keine zusätzliche Sicht.</p>');
                }
                lines.push('<p class="hint">Systeme mit bekannten freien Positionen werden bevorzugt, wenn sie fast gleich viel bringen. Wie viele Kolonien du gerade gründen kannst, begrenzt zudem die Navigationstechnik (1 pro Stufe).</p>');
            }
            body.innerHTML = lines.join('');
        };

        const setPlanning = async (on) => {
            mapWrap.classList.toggle('is-planning', on);
            panel.hidden = !on;
            startButton.hidden = on;
            if (!on) {
                plannerLayer.replaceChildren();
                return;
            }
            if (selectForm && !selectForm.hidden) {
                selectForm.querySelector('[data-select-cancel]').click();
            }
            body.innerHTML = '<p class="muted">Rechne …</p>';
            try {
                const response = await fetch(`/map/planner?g=${encodeURIComponent(galaxy)}`, { headers: { Accept: 'application/json' } });
                const plan = await response.json();
                if (!plan.ok) {
                    body.innerHTML = `<p>${esc(plan.message)}</p><p><a href="/me">Zum Profil</a></p>`;
                    return;
                }
                draw(plan);
                describe(plan);
            } catch (error) {
                body.innerHTML = '<p>Der Planer konnte nicht rechnen. Bitte versuche es noch einmal.</p>';
            }
        };

        startButton.addEventListener('click', () => setPlanning(true));
        plannerSide.querySelector('[data-planner-close]').addEventListener('click', () => setPlanning(false));
        body.addEventListener('click', (event) => {
            const go = event.target.closest('[data-go]');
            if (go) {
                const [x, y] = go.dataset.go.split(':').map(Number);
                openSystem(x, y);
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && mapWrap.classList.contains('is-planning') && !dialog.open) {
                setPlanning(false);
            }
        });
    }

    // "Als leer bestätigen": save in the background, close the dialog and mark the system at once.
    dialog.addEventListener('submit', async (event) => {
        const form = event.target.closest('.mark-empty');
        if (!form) {
            return;
        }
        event.preventDefault();
        const x = parseInt(form.elements.x.value, 10);
        const y = parseInt(form.elements.y.value, 10);
        form.querySelector('button').disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' },
            });
            const result = await response.json();
            if (!result.ok) {
                toast(result.message, 'error');
                form.querySelector('button').disabled = false;
                return;
            }
            closeDialog(dialog);
            markScanned(x, y);
            toast(result.message);
        } catch (error) {
            toast('Speichern fehlgeschlagen. Bitte versuche es noch einmal.', 'error');
            form.querySelector('button').disabled = false;
        }
    });

    dialog.addEventListener('click', (event) => {
        const step = event.target.closest('[data-go]');
        if (step) {
            const target = parseSystem(step.dataset.go);
            if (target) {
                openSystem(target.x, target.y);
            }
            return;
        }
        if (event.target === dialog || event.target.closest('[data-close-dialog]')) {
            closeDialog(dialog);
        }
    });
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeDialog(dialog);
    });
    dialog.addEventListener('close', () => {
        const url = new URL(window.location.href);
        url.searchParams.delete('system');
        history.replaceState(null, '', url);
    });
    dialog.addEventListener('keydown', (event) => {
        if (!current || event.target.matches('input, select, textarea')) {
            return;
        }
        const moves = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
        const move = moves[event.key];
        if (move) {
            event.preventDefault();
            openSystem(current.x + move[0], current.y + move[1]);
        }
    });

    const initial = parseSystem(mapWrap.dataset.open || '');
    if (initial) {
        openSystem(initial.x, initial.y);
    }
}

// Tooltip in the site's style for every element with data-tip="…". One shared
// element in the top layer (popover), so table scrolling and dialogs never clip it.
(() => {
    const tip = document.createElement('div');
    tip.className = 'tooltip';
    tip.id = 'tooltip';
    tip.setAttribute('role', 'tooltip');
    const usesPopover = typeof tip.showPopover === 'function';
    if (usesPopover) {
        tip.popover = 'manual';
    }
    document.body.append(tip);
    let anchor = null;

    const hide = () => {
        if (!anchor) {
            return;
        }
        anchor.removeAttribute('aria-describedby');
        anchor = null;
        tip.classList.remove('is-visible');
        if (usesPopover && tip.matches(':popover-open')) {
            tip.hidePopover();
        }
    };

    const show = (el) => {
        const text = el.dataset.tip;
        if (!text || el === anchor) {
            return;
        }
        hide();
        anchor = el;
        tip.textContent = text;
        if (usesPopover) {
            tip.showPopover();
        }
        const box = el.getBoundingClientRect();
        const gap = 9;
        const width = tip.offsetWidth;
        const height = tip.offsetHeight;
        let left = box.left + box.width / 2 - width / 2;
        left = Math.max(6, Math.min(left, window.innerWidth - width - 6));
        let top = box.top - height - gap;
        const below = top < 6;
        if (below) {
            top = box.bottom + gap;
        }
        tip.classList.toggle('is-below', below);
        tip.style.left = `${Math.round(left)}px`;
        tip.style.top = `${Math.round(top)}px`;
        tip.style.setProperty('--arrow', `${Math.round(box.left + box.width / 2 - left)}px`);
        el.setAttribute('aria-describedby', tip.id);
        tip.classList.add('is-visible');
    };

    document.addEventListener('mouseover', (event) => {
        const el = event.target instanceof Element ? event.target.closest('[data-tip]') : null;
        if (el) {
            show(el);
        } else {
            hide();
        }
    });
    document.addEventListener('focusin', (event) => {
        const el = event.target instanceof Element ? event.target.closest('[data-tip]') : null;
        if (el && el.matches(':focus-visible')) {
            show(el);
        }
    });
    document.addEventListener('focusout', hide);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hide();
        }
    });
    window.addEventListener('scroll', hide, { capture: true, passive: true });
    window.addEventListener('resize', hide);
})();

// Copy buttons: data-copy="text". Inside a <summary> the click must not toggle the details.
document.addEventListener('click', async (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-copy]') : null;
    if (!button) {
        return;
    }
    event.preventDefault();
    event.stopPropagation();
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
    } catch {
        const area = document.createElement('textarea');
        area.value = button.dataset.copy;
        document.body.append(area);
        area.select();
        document.execCommand('copy');
        area.remove();
    }
    button.classList.add('is-copied');
    const hasText = button.textContent.trim() !== '';
    const oldText = button.textContent;
    const oldTip = button.dataset.tip;
    if (hasText) {
        button.textContent = 'Kopiert';
    }
    if (oldTip !== undefined) {
        button.dataset.tip = 'Kopiert';
        button.dispatchEvent(new MouseEvent('mouseover', { bubbles: true }));
    }
    setTimeout(() => {
        button.classList.remove('is-copied');
        if (hasText) {
            button.textContent = oldText;
        }
        if (oldTip !== undefined) {
            button.dataset.tip = oldTip;
        }
    }, 1400);
});

// "Alle aufklappen": opens or closes every <details> of a list.
document.querySelectorAll('[data-expand-all]').forEach((button) => {
    const list = document.getElementById(button.dataset.expandAll);
    if (!list) {
        return;
    }
    const rows = () => [...list.querySelectorAll(':scope > details')];
    const sync = () => {
        const allOpen = rows().every((d) => d.open);
        button.textContent = allOpen ? 'Alle zuklappen' : 'Alle aufklappen';
        button.setAttribute('aria-pressed', String(allOpen));
    };
    button.addEventListener('click', () => {
        const open = !rows().every((d) => d.open);
        rows().forEach((d) => { d.open = open; });
        sync();
    });
    list.addEventListener('toggle', sync, true);
});

// A link to #planet-… opens that planet row.
if (location.hash.startsWith('#planet-')) {
    const row = document.getElementById(location.hash.slice(1));
    if (row instanceof HTMLDetailsElement) {
        row.open = true;
    }
}
