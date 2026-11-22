(() => {
    const mobile = matchMedia('(max-width: 920px)');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const mounted = new WeakSet();

    function mount(root) {
        if (mounted.has(root)) return;
        const data = JSON.parse(root.querySelector('[data-sscw-content]').textContent);
        const wheel = root.querySelector('[data-wheel]');
        const card = root.querySelector('.sscw__card');
        const photo = root.querySelector('[data-photo]');
        const options = new Map([...root.querySelectorAll('[data-case]')].map(option => [
            Number(option.dataset.case), option,
        ]));
        const previous = root.querySelector('[data-previous]');
        const next = root.querySelector('[data-next]');
        const status = root.querySelector('[data-status]');
        const name = root.querySelector('[data-name]');
        const hint = root.querySelector('.sscw__hint');
        const deviceFilter = root.querySelector('[data-filter-select]');
        const desktopFilters = [...root.querySelectorAll('[data-filter]')];
        const fields = Object.fromEntries(['subtitle', 'summary', 'result-value', 'result-label', 'tags', 'count'].map(key => [
            key, root.querySelector('[data-' + key + ']'),
        ]));

        let choices = data.items;
        let selected = data.start;
        let displayedId = choices[selected].id;
        let imageRequest = 0;
        let copyAnimations = [];
        let scrollTimer;
        let wheelDelta = 0;
        let lastWheelTime = 0;
        let dragStart = null;
        let dragMoved = false;
        const wrap = index => ((index % choices.length) + choices.length) % choices.length;
        const constrain = index => mobile.matches ? Math.max(0, Math.min(index, choices.length - 1)) : wrap(index);

        mounted.add(root);
        root.classList.add('sscw--ready');
        root.querySelectorAll('.sscw__filters, .sscw__picker-controls').forEach(control => { control.hidden = false; });
        root.querySelector('[data-client-list]').setAttribute('role', 'presentation');
        wheel.tabIndex = 0;
        wheel.setAttribute('role', 'listbox');
        wheel.setAttribute('aria-label', 'Choose a client');
        wheel.setAttribute('aria-controls', name.id);

        for (const [id, option] of options) {
            const link = option.firstElementChild;
            option.setAttribute('role', 'presentation');
            link.id = name.id + '-choice-' + id;
            link.setAttribute('role', 'option');
            link.tabIndex = -1;
        }

        function paintWheel() {
            const active = choices[selected];
            const spacing = Number.parseFloat(getComputedStyle(wheel).getPropertyValue('--sscw-row')) || 72;
            const radius = spacing / (2 * Math.tan(Math.PI * 8 / 180));

            choices.forEach((item, index) => {
                const row = options.get(item.id);
                const link = row.firstElementChild;
                const offset = index - selected;
                const half = Math.floor(choices.length / 2);
                const relative = mobile.matches ? offset : wrap(offset + half) - half;
                const angle = relative * 16;
                const radians = angle * Math.PI / 180;
                const cos = Math.cos(radians);
                row.classList.toggle('is-selected', relative === 0);
                row.classList.toggle('is-distant', Math.abs(relative) > 5);
                row.style.setProperty('--sscw-y', radius * Math.sin(radians) + 'px');
                row.style.setProperty('--sscw-z', radius * (cos - 1) + 'px');
                row.style.setProperty('--sscw-x', (radius * (1 - cos) * 0.23) + 'px');
                row.style.setProperty('--sscw-rotate', -angle + 'deg');
                row.style.setProperty('--sscw-fade', Math.pow(Math.max(0, cos), 2.6));
                link.setAttribute('aria-selected', String(relative === 0));
            });
            wheel.setAttribute('aria-activedescendant', options.get(active.id).firstElementChild.id);
            previous.disabled = choices.length === 1 || (mobile.matches && selected === 0);
            next.disabled = choices.length === 1 || (mobile.matches && selected === choices.length - 1);
            fields.count.textContent = (selected + 1) + ' of ' + choices.length;
            hint.textContent = mobile.matches ? 'Swipe to explore' : 'Scroll, drag, or use the arrow keys';
        }

        function showImage(item) {
            const request = ++imageRequest;
            const source = item.image;
            if (!source.src) {
                photo.replaceChildren();
                return;
            }
            const image = new Image();
            image.alt = source.alt;
            image.decoding = 'async';
            image.style.objectFit = item.fit;
            image.style.objectPosition = item.crop_x + '% ' + item.crop_y + '%';
            image.sizes = '(max-width: 920px) 92vw, 55vw';
            if (source.srcset) image.srcset = source.srcset;
            image.src = source.src;

            image.decode().then(() => {
                if (request !== imageRequest) return;
                const old = photo.lastElementChild;
                if (!old || reducedMotion.matches) {
                    photo.replaceChildren(image);
                    return;
                }
                photo.replaceChildren(old, image);
                image.classList.add('sscw__fade-in');
                image.addEventListener('animationend', () => old.remove(), { once: true });
            }).catch(() => {
                if (request === imageRequest) photo.replaceChildren();
            });
        }

        function paintCard(announce) {
            const item = choices[selected];
            if (item.id === displayedId) return;
            displayedId = item.id;
            name.textContent = item.name;
            fields.subtitle.textContent = item.subtitle;
            fields.summary.textContent = item.summary;
            fields['result-value'].textContent = item.result;
            fields['result-label'].textContent = item.result_label;
            root.querySelector('[data-result]').hidden = !(data.showResults && item.result && item.result_label);
            fields.tags.textContent = item.services.map(key => data.labels[key]).filter(Boolean).join(' / ');
            card.querySelector('[data-link]').href = item.url;
            photo.href = item.url;
            photo.setAttribute('aria-label', item.name + ' case study');
            if (announce) status.textContent = item.name + ', ' + fields.count.textContent;
            showImage(item);

            copyAnimations.forEach(animation => animation.cancel());
            copyAnimations = mobile.matches && !reducedMotion.matches
                ? [fields.subtitle.parentElement, name].map(element => element.animate([
                    { opacity: 0.65, transform: 'translateY(4px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ], { duration: 260, easing: 'cubic-bezier(.2,.65,.3,1)' }))
                : [];
        }

        function centerMobile(behavior) {
            if (!mobile.matches) return;
            const active = options.get(choices[selected].id);
            const row = active.getBoundingClientRect();
            const viewport = wheel.getBoundingClientRect();
            const distance = row.left + row.width / 2 - viewport.left - wheel.clientWidth / 2;
            if (Math.abs(distance) < 1) return;
            wheel.scrollTo({ left: wheel.scrollLeft + distance, behavior });
        }

        function select(index, { center = true, instant = false, announce = true } = {}) {
            selected = constrain(index);
            paintWheel();
            paintCard(announce);
            if (center) centerMobile(instant || reducedMotion.matches ? 'auto' : 'smooth');
        }

        function filter(key) {
            const filtered = key === 'all' ? data.items : data.items.filter(item => item.services.includes(key));
            if (!filtered.length) return;
            const visibleIds = new Set(filtered.map(item => item.id));
            for (const [id, option] of options) option.hidden = !visibleIds.has(id);
            desktopFilters.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.filter === key)));
            if (deviceFilter) deviceFilter.value = key;
            choices = filtered;
            window.clearTimeout(scrollTimer);
            select(0, { instant: true });
        }

        desktopFilters.forEach(button => button.addEventListener('click', () => filter(button.dataset.filter)));
        deviceFilter?.addEventListener('change', () => filter(deviceFilter.value));
        previous.addEventListener('click', () => select(selected - 1));
        next.addEventListener('click', () => select(selected + 1));

        wheel.addEventListener('click', event => {
            const row = event.target.closest('[data-case]');
            if (!row) return;
            event.preventDefault();
            if (dragMoved) return;
            const index = choices.findIndex(item => item.id === Number(row.dataset.case));
            if (index !== -1) select(index);
        });
        wheel.addEventListener('keydown', event => {
            const destination = {
                ArrowLeft: selected - 1, ArrowUp: selected - 1, ArrowRight: selected + 1,
                ArrowDown: selected + 1, PageUp: selected - 4, PageDown: selected + 4,
                Home: 0, End: choices.length - 1,
            }[event.key];
            if (destination === undefined) return;
            event.preventDefault();
            select(destination);
        });

        wheel.addEventListener('wheel', event => {
            if (mobile.matches || choices.length === 1 || event.ctrlKey || !event.deltaY) return;
            const direction = Math.sign(event.deltaY);
            event.preventDefault();
            event.stopPropagation();
            const now = performance.now();
            if (now - lastWheelTime > 220 || Math.sign(wheelDelta) !== direction) wheelDelta = 0;
            lastWheelTime = now;
            wheelDelta += event.deltaY * (event.deltaMode === 1 ? 20 : 1);
            if (Math.abs(wheelDelta) < 58) return;
            wheelDelta = 0;
            select(selected + direction);
        }, { passive: false });

        wheel.addEventListener('pointerdown', event => {
            dragMoved = false;
            if (mobile.matches || event.button !== 0) return;
            dragStart = { id: event.pointerId, y: event.clientY, index: selected };
        });
        wheel.addEventListener('pointermove', event => {
            if (!dragStart || dragStart.id !== event.pointerId) return;
            const distance = dragStart.y - event.clientY;
            if (!dragMoved && Math.abs(distance) < 7) return;
            if (!dragMoved) {
                dragMoved = true;
                wheel.setPointerCapture(event.pointerId);
                wheel.classList.add('is-dragging');
            }
            const index = constrain(dragStart.index + Math.round(distance / 56));
            if (index !== selected) select(index, { announce: false });
        });
        const release = () => {
            dragStart = null;
            wheel.classList.remove('is-dragging');
        };
        wheel.addEventListener('pointerup', release);
        wheel.addEventListener('pointercancel', release);
        wheel.addEventListener('pointerleave', () => { if (!dragMoved) release(); });

        function settleMobileSelection() {
            if (!mobile.matches) return;
            const center = wheel.getBoundingClientRect().left + wheel.clientWidth / 2;
            let nearest = selected;
            let distance = Infinity;
            choices.forEach((item, index) => {
                const box = options.get(item.id).getBoundingClientRect();
                const offset = Math.abs(box.left + box.width / 2 - center);
                if (offset < distance) {
                    nearest = index;
                    distance = offset;
                }
            });
            if (nearest !== selected) select(nearest, { center: false });
        }

        if ('onscrollend' in wheel) {
            wheel.addEventListener('scrollend', settleMobileSelection);
        } else {
            wheel.addEventListener('scroll', () => {
                if (!mobile.matches) return;
                window.clearTimeout(scrollTimer);
                scrollTimer = window.setTimeout(settleMobileSelection, 100);
            }, { passive: true });
        }

        root.addEventListener('sscw-viewport-change', () => select(selected, { instant: true, announce: false }));
        select(selected, { instant: true, announce: false });

        const widget = root.closest('.elementor-widget-simple_simple_client_wheel');
        if (widget && typeof ResizeObserver === 'function') {
            // Elementor's mobile flex layout can size the widget shorter than its rendered contents.
            const observer = new ResizeObserver(([entry]) => {
                if (!root.isConnected) {
                    observer.disconnect();
                    return;
                }
                const height = entry.borderBoxSize?.[0]?.blockSize ?? root.offsetHeight;
                widget.style.setProperty('--sscw-content-height', Math.ceil(height) + 'px');
            });
            observer.observe(root);
        }
    }

    function boot() {
        document.querySelectorAll('[data-sscw]').forEach(mount);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
    else boot();

    mobile.addEventListener('change', () => {
        document.querySelectorAll('[data-sscw]').forEach(root => root.dispatchEvent(new Event('sscw-viewport-change')));
    });

    if (new URLSearchParams(location.search).has('elementor-preview')) {
        new MutationObserver(boot).observe(document.documentElement, { childList: true, subtree: true });
    }
})();
