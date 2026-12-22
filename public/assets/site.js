// Storefront behaviour. Everything still works as plain forms and links without it.
(function () {
    const all = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const arrowIcon = '<svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>';

    const header = document.querySelector('.header');
    const shade = () => header?.classList.toggle('scrolled', scrollY > 8);
    addEventListener('scroll', shade, { passive: true });
    shade();

    // Phone menu: a drawer from the left. The page behind it is out of reach until it closes.
    const menu = document.querySelector('.menu-toggle');
    const nav = document.getElementById('nav');
    if (menu && nav) {
        const behind = all('.header-top, main, .footer, .wa-float');
        const isOpen = () => nav.classList.contains('open');
        const setMenu = (open) => {
            nav.classList.toggle('open', open);
            document.body.classList.toggle('menu-open', open);
            menu.setAttribute('aria-expanded', open);
            behind.forEach((el) => { el.inert = open; });
            (open ? nav.querySelector('.nav-close') : menu).focus({ preventScroll: true });
        };
        menu.addEventListener('click', () => setMenu(true));
        nav.querySelector('.nav-close').addEventListener('click', () => setMenu(false));
        document.querySelector('.nav-backdrop').addEventListener('click', () => setMenu(false));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen()) setMenu(false); });
        matchMedia('(min-width: 761px)').addEventListener('change', (e) => { if (e.matches && isOpen()) setMenu(false); });
        // Coming back with the browser's back button must not show the menu still open.
        addEventListener('pageshow', (e) => { if (e.persisted && isOpen()) setMenu(false); });
    }

    // Phone search: the icon opens the bar. It is not focused at once, so the product names can be seen typing.
    const searchToggle = document.querySelector('.search-toggle');
    if (searchToggle) {
        const setSearch = (open) => {
            header.classList.toggle('searching', open);
            searchToggle.setAttribute('aria-expanded', open);
            searchToggle.setAttribute('aria-label', open ? 'Close search' : 'Open search');
        };
        searchToggle.addEventListener('click', () => setSearch(!header.classList.contains('searching')));
        document.getElementById('site-search').addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { setSearch(false); searchToggle.focus(); }
        });
    }

    // Category menu: hover opens it (CSS); click and keyboard toggle it, outside click and Escape close it.
    all('.drop').forEach((drop) => {
        const button = drop.querySelector(':scope > button');
        const set = (open) => {
            drop.classList.toggle('open', open);
            button.setAttribute('aria-expanded', open);
        };
        button.addEventListener('click', () => set(!drop.classList.contains('open')));
        document.addEventListener('click', (e) => { if (!drop.contains(e.target)) set(false); });
        drop.addEventListener('focusout', (e) => { if (e.relatedTarget && !drop.contains(e.relatedTarget)) set(false); });
        drop.addEventListener('keydown', (e) => { if (e.key === 'Escape') { set(false); button.focus(); } });
    });

    // Banner slider. Without JS the track scrolls with snapping; here it becomes an endless
    // slide. Banners come in different shapes, so the frame takes the height of the one on show.
    all('[data-slider]').forEach((slider) => {
        const track = slider.querySelector('.hero-track');
        const originals = all('.hero-slide', track);
        const dots = all('.dots button', slider);
        const count = originals.length;
        const stage = document.createElement('div');
        const view = document.createElement('div');
        stage.className = 'hero-stage';
        view.className = 'hero-view';
        track.before(stage);
        stage.append(view);
        view.append(track);

        if (count > 1) {
            const first = originals[0].cloneNode(true);
            const last = originals[count - 1].cloneNode(true);
            [first, last].forEach((copy) => copy.setAttribute('aria-hidden', 'true'));
            track.append(first);
            track.prepend(last);
        }
        slider.classList.add('is-enhanced');
        const slides = all('.hero-slide', track);
        slides.forEach((slide) => { slide.querySelector('img').draggable = false; });
        let at = count > 1 ? 1 : 0;

        const fit = () => {
            const image = slides[at].querySelector('img');
            if (image.complete && image.naturalWidth) view.style.height = slides[at].offsetHeight + 'px';
        };
        const paint = () => {
            track.style.transform = 'translateX(' + (-100 * at) + '%)';
            slides.forEach((slide, i) => {
                slide.inert = i !== at;
                if (Math.abs(i - at) <= 1) slide.querySelector('img').loading = 'eager';
            });
            const shown = count > 1 ? (at - 1 + count) % count : 0;
            dots.forEach((dot, i) => dot.classList.toggle('on', i === shown));
            fit();
        };
        // When resting on a copy, jump unseen to the real slide it copies.
        const settle = () => {
            if (count < 2 || (at > 0 && at <= count)) return;
            at = at === 0 ? count : 1;
            slider.classList.add('no-anim');
            paint();
            void track.offsetWidth;
            slider.classList.remove('no-anim');
        };
        const go = (to) => { settle(); at = typeof to === 'function' ? to(at) : to; paint(); };

        slider.classList.add('no-anim');
        paint();
        void track.offsetWidth;
        slider.classList.remove('no-anim');
        slides.forEach((slide) => slide.querySelector('img').addEventListener('load', fit));
        addEventListener('resize', fit);
        track.addEventListener('transitionend', (e) => { if (e.target === track) settle(); });
        if (count < 2) return;

        [[-1, 'prev', 'Previous offer'], [1, 'next', 'Next offer']].forEach(([way, name, label]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'hero-arrow ' + name;
            button.setAttribute('aria-label', label);
            button.innerHTML = arrowIcon;
            button.addEventListener('click', () => go((i) => i + way));
            stage.append(button);
        });
        dots.forEach((dot, i) => dot.addEventListener('click', () => go(i + 1)));

        // The filling dot is the timer: when it is full, show the next banner.
        slider.addEventListener('animationend', (e) => { if (e.animationName === 'fill') go((i) => i + 1); });
        let hover = false;
        let onScreen = true;
        const pause = () => slider.classList.toggle('paused', hover || !onScreen || document.hidden);
        slider.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') { hover = true; pause(); } });
        slider.addEventListener('pointerleave', () => { hover = false; pause(); });
        slider.addEventListener('focusin', (e) => { if (e.target.matches(':focus-visible')) { hover = true; pause(); } });
        slider.addEventListener('focusout', () => { hover = false; pause(); });
        document.addEventListener('visibilitychange', pause);
        if ('IntersectionObserver' in window) {
            // A height change while the reader is further down would move the text they are on.
            new IntersectionObserver(([entry]) => { onScreen = entry.intersectionRatio > 0.3; pause(); }, { threshold: [0, 0.3, 1] }).observe(view);
        }

        let from = null;
        let swiped = false;
        view.addEventListener('pointerdown', (e) => { from = e.clientX; swiped = false; });
        view.addEventListener('pointercancel', () => { from = null; });
        view.addEventListener('pointerup', (e) => {
            if (from === null) return;
            const moved = e.clientX - from;
            from = null;
            if (Math.abs(moved) < 45) return;
            swiped = true;
            go((i) => i + (moved < 0 ? 1 : -1));
        });
        view.addEventListener('click', (e) => { if (swiped) { e.preventDefault(); swiped = false; } });
    });

    // Products beside the banner: one at a time, with arrows, dots and a slow auto-advance.
    all('[data-pslider]').forEach((box) => {
        const track = box.querySelector('.pslide-track');
        const slides = all('.pslide', box);
        const dots = all('.pslide-dots button', box);
        if (slides.length < 2) return;
        let at = 0;
        const show = (to) => {
            at = (to + slides.length) % slides.length;
            track.scrollTo({ left: at * track.clientWidth, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        };
        // The slide in view is the live one: keyboard and screen readers skip the others.
        const sync = () => {
            at = Math.round(track.scrollLeft / track.clientWidth);
            slides.forEach((slide, i) => { slide.inert = i !== at; slide.setAttribute('aria-hidden', i !== at); });
            dots.forEach((dot, i) => dot.classList.toggle('on', i === at));
        };
        let settle;
        track.addEventListener('scroll', () => { clearTimeout(settle); settle = setTimeout(sync, 80); }, { passive: true });
        box.querySelector('.pslide-btn.prev').addEventListener('click', () => show(at - 1));
        box.querySelector('.pslide-btn.next').addEventListener('click', () => show(at + 1));
        dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
        addEventListener('resize', () => { track.scrollLeft = at * track.clientWidth; });

        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        let hold = false;
        box.addEventListener('pointerenter', () => { hold = true; });
        box.addEventListener('pointerleave', () => { hold = false; });
        box.addEventListener('focusin', () => { hold = true; });
        box.addEventListener('focusout', () => { hold = false; });
        setInterval(() => { if (!hold && !document.hidden) show(at + 1); }, 4500);
    });

    all('[data-tabs]').forEach((box) => {
        const tabs = all('[role="tab"]', box);
        tabs.forEach((tab) => tab.addEventListener('click', () => tabs.forEach((other) => {
            other.setAttribute('aria-selected', other === tab);
            document.getElementById(other.getAttribute('aria-controls')).hidden = other !== tab;
        })));
    });

    // YouTube is only loaded when a video is opened.
    const modal = document.querySelector('.video-modal');
    if (modal) {
        const frame = modal.querySelector('.video-frame');
        const panel = modal.querySelector('.video-product');
        const shut = () => {
            if (calm) return modal.close();
            modal.classList.add('closing');
            setTimeout(() => { modal.close(); modal.classList.remove('closing'); }, 220);
        };
        all('[data-video]').forEach((button) => button.addEventListener('click', () => {
            const player = document.createElement('iframe');
            player.src = 'https://www.youtube.com/embed/' + button.dataset.video + '?autoplay=1';
            player.allow = 'autoplay; encrypted-media; picture-in-picture';
            player.title = button.getAttribute('aria-label');
            frame.replaceChildren(player);
            const card = button.parentElement.querySelector('template');
            panel.replaceChildren();
            if (card) panel.append(card.content.cloneNode(true));
            modal.showModal();
        }));
        modal.querySelector('button').addEventListener('click', shut);
        modal.addEventListener('click', (e) => { if (e.target === modal) shut(); });
        modal.addEventListener('cancel', (e) => { e.preventDefault(); shut(); });
        modal.addEventListener('close', () => frame.replaceChildren());
    }

    // Product page. It is a function because choosing a size swaps the page's content, and the new content needs all of this again.
    let relayout = null;
    let stickyWatch = null;
    addEventListener('resize', () => relayout?.());

    function initProduct() {
        relayout = null;
        stickyWatch?.disconnect();
        // Product images: swipe or use the arrows and thumbnails; a click opens them full screen, where another click zooms.
        const gallery = document.querySelector('[data-gallery]');
        const box = document.querySelector('.lightbox');
        if (gallery && box) {
            const track = gallery.querySelector('.gallery-track');
            const large = box.querySelector('.lb-track');
            const total = track.children.length;
            let current = 0;

            const slideTo = (view, index, smooth) => view.scrollTo({ left: index * view.clientWidth, behavior: smooth && !calm ? 'smooth' : 'instant' });
            const show = (index) => slideTo(box.open ? large : track, Math.max(0, Math.min(total - 1, index)), true);
            const unzoom = () => all('.lb-slide.zoomed', box).forEach((slide) => {
                slide.classList.remove('zoomed');
                slide.firstElementChild.style.width = '';
                slide.scrollTo(0, 0);
            });
            const mark = (index) => {
                current = index;
                all('[data-go]').forEach((thumb) => thumb.classList.toggle('on', Number(thumb.dataset.go) === index));
                all('.g-count').forEach((count) => { count.textContent = (index + 1) + ' / ' + total; });
                all('[data-step-image]').forEach((arrow) => { arrow.disabled = arrow.dataset.stepImage < 0 ? index === 0 : index === total - 1; });
                // Keeps the chosen thumbnail in the middle of its strip, without moving the page.
                all('.thumbs, .lb-thumbs').forEach((strip) => {
                    const thumb = strip.children[index];
                    if (thumb) strip.scrollTo({
                        left: thumb.offsetLeft - (strip.clientWidth - thumb.offsetWidth) / 2,
                        top: thumb.offsetTop - (strip.clientHeight - thumb.offsetHeight) / 2,
                        behavior: calm ? 'instant' : 'smooth',
                    });
                });
            };

            [track, large].forEach((view) => view.addEventListener('scroll', () => {
                if (!view.clientWidth || (view === track && box.open)) return;
                const index = Math.round(view.scrollLeft / view.clientWidth);
                if (index === current) return;
                unzoom();
                mark(index);
            }, { passive: true }));

            all('[data-go]').forEach((thumb) => thumb.addEventListener('click', () => show(Number(thumb.dataset.go))));
            all('[data-step-image]').forEach((arrow) => {
                arrow.hidden = false;
                arrow.addEventListener('click', () => show(current + Number(arrow.dataset.stepImage)));
            });
            all('.g-count', gallery).forEach((count) => { count.hidden = false; });
            mark(0);

            all('[data-open]', gallery).forEach((link) => link.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey) return;
                e.preventDefault();
                box.showModal();
                slideTo(large, Number(link.dataset.open), false);
                mark(Number(link.dataset.open));
            }));

            const shut = () => {
                if (calm) return box.close();
                box.classList.add('closing');
                setTimeout(() => { box.close(); box.classList.remove('closing'); }, 220);
            };
            box.querySelector('.lb-close').addEventListener('click', shut);
            box.addEventListener('cancel', (e) => { e.preventDefault(); shut(); });
            box.addEventListener('close', () => { unzoom(); slideTo(track, current, false); });
            box.addEventListener('keydown', (e) => {
                if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
                e.preventDefault();
                show(current + (e.key === 'ArrowLeft' ? -1 : 1));
            });
            relayout = () => slideTo(box.open ? large : track, current, false);

            all('.lb-slide', box).forEach((slide) => {
                const image = slide.firstElementChild;
                slide.addEventListener('click', (e) => {
                    if (e.target !== image) return shut(); // the dark space around the picture
                    if (slide.classList.contains('zoomed')) return unzoom();
                    const rect = image.getBoundingClientRect();
                    const x = (e.clientX - rect.left) / rect.width;
                    const y = (e.clientY - rect.top) / rect.height;
                    image.style.width = rect.width * 2.2 + 'px';
                    slide.classList.add('zoomed');
                    slide.scrollTo(x * slide.scrollWidth - slide.clientWidth / 2, y * slide.scrollHeight - slide.clientHeight / 2);
                });
                // A mouse looks around the zoomed picture by moving; fingers drag it.
                slide.addEventListener('pointermove', (e) => {
                    if (e.pointerType !== 'mouse' || !slide.classList.contains('zoomed')) return;
                    const rect = slide.getBoundingClientRect();
                    slide.scrollLeft = (e.clientX - rect.left) / rect.width * (slide.scrollWidth - slide.clientWidth);
                    slide.scrollTop = (e.clientY - rect.top) / rect.height * (slide.scrollHeight - slide.clientHeight);
                });
            });
        }

        // Pack choice updates the shown price. The server still decides what is charged.
        all('input[name="pack_id"]').forEach((input) => input.addEventListener('change', () => {
            all('[data-price]').filter((el) => el.tagName !== 'INPUT').forEach((el) => { el.textContent = input.dataset.price; });
            const mrp = document.querySelector('del[data-mrp]');
            if (mrp) { mrp.textContent = input.dataset.mrp; mrp.hidden = !input.dataset.mrp; }
            const off = document.querySelector('[data-off-chip]');
            if (off) { off.textContent = input.dataset.off; off.hidden = !input.dataset.off; }
        }));

        // Minus and plus beside a quantity field. Without them the field is typed into as before.
        all('[data-stepper]').forEach((box) => {
            const input = box.querySelector('input');
            const buttons = all('button', box);
            const sync = () => buttons.forEach((button) => {
                button.disabled = button.dataset.step < 0 ? +input.value <= +input.min : +input.value >= +input.max;
            });
            buttons.forEach((button) => {
                button.hidden = false;
                button.addEventListener('click', () => { if (button.dataset.step < 0) input.stepDown(); else input.stepUp(); sync(); });
            });
            input.addEventListener('input', sync);
            sync();
        });

        const sticky = document.querySelector('.sticky-buy');
        const buyForm = document.getElementById('buy-form');
        if (sticky && buyForm && 'IntersectionObserver' in window) {
            stickyWatch = new IntersectionObserver(([entry]) => {
                sticky.hidden = entry.isIntersecting || entry.boundingClientRect.top > 0;
            });
            stickyWatch.observe(buyForm.querySelector('.buy-row') || buyForm);
        }
    }
    initProduct();

    // Sizes: the chips are ordinary links. With JS the product is replaced under them without a reload.
    let shownPath = location.pathname;
    const showSize = (url) => {
        const root = document.getElementById('pdp-root');
        root.classList.add('swapping');

        return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((response) => (response.ok ? response.text() : Promise.reject(response.status)))
            .then((html) => {
                const next = new DOMParser().parseFromString(html, 'text/html');
                const fresh = next.getElementById('pdp-root');
                if (!fresh) return Promise.reject(new Error('not a product page'));
                root.innerHTML = fresh.innerHTML;
                document.title = next.title;
                ['meta[name="description"]', 'link[rel="canonical"]', '#ld-product'].forEach((selector) => {
                    const old = document.querySelector(selector);
                    const now = next.querySelector(selector);
                    if (old && now) old.replaceWith(now.cloneNode(true));
                });
                history.pushState(null, '', url);
                shownPath = location.pathname;
                initProduct();
                root.classList.remove('swapping');
                root.querySelector('a[data-variant][aria-current]')?.focus({ preventScroll: true });
            });
    };
    document.addEventListener('click', (e) => {
        const chip = e.target.closest('a[data-variant]');
        if (!chip || !document.getElementById('pdp-root') || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
        e.preventDefault();
        if (chip.hasAttribute('aria-current')) return;
        showSize(chip.href).catch(() => { location.href = chip.href; });
    });
    // Back and forward between sizes: the address changed, so load that page. A #hash change is left alone.
    addEventListener('popstate', () => { if (location.pathname !== shownPath) location.reload(); });

    all('input[name="payment_method"]').forEach((input) => input.addEventListener('change', () => {
        ['total', 'shipping', 'discount', 'cod', 'save'].forEach((key) => {
            all('[data-sum="' + key + '"]').forEach((cell) => {
                cell.textContent = input.dataset[key];
                if (key === 'save') cell.hidden = !input.dataset.save;
            });
        });
    }));

    all('[data-autosubmit]').forEach((input) => input.addEventListener('change', () => input.form.requestSubmit()));

    // Catalog filters: keep empty fields out of the address, and start folded on small screens.
    document.getElementById('catalog-filters')?.addEventListener('formdata', (e) => {
        [...e.formData].forEach(([name, value]) => { if (value === '') e.formData.delete(name); });
    });
    if (matchMedia('(max-width: 900px)').matches) all('details[data-fold]').forEach((panel) => { panel.open = false; });

    // Cart page: change quantities, remove and apply coupons without the page jumping. Without JS each form submits as usual.
    const cartMain = document.querySelector('.cart-page')?.closest('main');
    cartMain?.addEventListener('submit', async (e) => {
        const form = e.target;
        if (form.method !== 'post') return;
        e.preventDefault();
        if (cartMain.getAttribute('aria-busy') === 'true') return;
        cartMain.setAttribute('aria-busy', 'true');
        const key = form.querySelector('[name="key"]')?.value;
        const label = e.submitter?.getAttribute('aria-label');
        try {
            const response = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { Accept: 'text/html' } });
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!page.querySelector('.cart-page')) throw new Error();
            cartMain.innerHTML = page.querySelector('main').innerHTML;
            const link = document.querySelector('a[data-cart-open]');
            const fresh = page.querySelector('a[data-cart-open]');
            link.innerHTML = fresh.innerHTML;
            link.setAttribute('aria-label', fresh.getAttribute('aria-label'));
            // Keep the keyboard where it was, when that button is still there.
            const again = [...cartMain.querySelectorAll('[name="key"]')].filter((input) => input.value === key)
                .map((input) => input.form.querySelector('button')).find((button) => button.getAttribute('aria-label') === label);
            again?.focus({ preventScroll: true });
            cartMain.removeAttribute('aria-busy');
        } catch {
            // Show whatever the server has now rather than sending the change twice.
            location.assign(document.querySelector('a[data-cart-open]').href);
        }
    });

    // Previous and next buttons for sideways rows. Without JS the normal scrollbar stays.
    all('[data-row]').forEach((row) => {
        const rail = document.createElement('div');
        rail.className = 'rail rail-' + row.classList[0];
        row.before(rail);
        rail.append(row);
        const [prev, next] = [[-1, 'prev', 'Scroll back'], [1, 'next', 'Scroll forward']].map(([way, name, label]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'rail-btn ' + name;
            button.setAttribute('aria-label', label);
            button.innerHTML = arrowIcon;
            button.addEventListener('click', () => row.scrollBy({ left: way * row.clientWidth * 0.75, behavior: calm ? 'auto' : 'smooth' }));
            rail.append(button);
            return button;
        });
        const mark = () => {
            const scrolls = rail.classList.contains('is-scrolling');
            prev.disabled = row.scrollLeft <= 2;
            next.disabled = row.scrollLeft >= row.scrollWidth - row.clientWidth - 2;
            row.classList.toggle('can-back', scrolls && !prev.disabled);
            row.classList.toggle('can-more', scrolls && !next.disabled);
        };
        const fit = () => {
            // Measured without the room kept for the buttons, so a row that fits stays untouched.
            rail.classList.remove('is-scrolling');
            const scrolls = row.scrollWidth - row.clientWidth > 2;
            rail.classList.toggle('is-scrolling', scrolls);
            prev.hidden = next.hidden = !scrolls;
            mark();
        };
        row.addEventListener('scroll', mark, { passive: true });
        addEventListener('resize', fit);
        addEventListener('load', fit);
        document.fonts?.ready.then(fit);
        fit();
    });

    // Home blocks ease in as they are reached. Only those below the first screen are hidden.
    if (!calm && 'IntersectionObserver' in window) {
        const seen = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (!entry.isIntersecting && entry.boundingClientRect.top > 0) return;
            entry.target.classList.add('in');
            seen.unobserve(entry.target);
        }), { rootMargin: '0px 0px -60px' });
        all('.band > .wrap').filter((el) => el.getBoundingClientRect().top > innerHeight).forEach((el) => {
            el.classList.add('reveal');
            seen.observe(el);
        });
    }

    // Product matches while typing in the search box.
    all('form[data-suggest]').forEach((form) => {
        const input = form.querySelector('input[name="q"]');
        const list = document.createElement('div');
        list.className = 'suggest';
        list.hidden = true;
        form.append(list);
        let timer;
        let latest = 0;

        // Product names type themselves into the empty box, then make way for the next one.
        const hints = JSON.parse(form.dataset.hints || '[]');
        if (hints.length && !calm) {
            const plain = input.placeholder;
            let word = 0;
            let length = 0;
            let step = 1;
            const type = () => {
                if (document.activeElement === input || input.value) {
                    input.placeholder = plain;
                    return setTimeout(type, 500);
                }
                length += step;
                input.placeholder = 'Search for ' + hints[word].slice(0, length) + '|';
                let wait = step > 0 ? 85 : 35;
                if (step > 0 && length >= hints[word].length) { step = -1; wait = 1600; }
                else if (step < 0 && length <= 0) { step = 1; word = (word + 1) % hints.length; wait = 350; }
                setTimeout(type, wait);
            };
            setTimeout(type, 900);
        }

        const show = (items) => {
            list.replaceChildren(...items.map((item) => {
                const link = document.createElement('a');
                link.href = item.url;
                const image = document.createElement('img');
                image.alt = '';
                if (item.image) image.src = item.image;
                const name = document.createElement('span');
                name.textContent = item.name;
                const price = document.createElement('b');
                price.textContent = item.price;
                link.append(image, name, price);
                return link;
            }));
            if (!items.length) {
                const none = document.createElement('p');
                none.textContent = 'No matching products';
                list.append(none);
            }
            list.hidden = false;
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const term = input.value.trim();
            const request = ++latest;
            if (term.length < 2) { list.hidden = true; return; }
            timer = setTimeout(() => {
                fetch(form.dataset.suggest + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } })
                    .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
                    .then((items) => { if (request === latest) show(items); })
                    .catch(() => { list.hidden = true; });
            }, 200);
        });

        form.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { list.hidden = true; input.focus(); return; }
            if (list.hidden || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return;
            const links = all('a', list);
            if (!links.length) return;
            e.preventDefault();
            const at = links.indexOf(document.activeElement);
            const next = at + (e.key === 'ArrowDown' ? 1 : -1);
            (next < 0 ? input : links[Math.min(next, links.length - 1)]).focus();
        });
        document.addEventListener('click', (e) => { if (!form.contains(e.target)) list.hidden = true; });
    });

    // Cart drawer from the right. Without JS the icon still goes to the cart page, which is also
    // what happens on the cart and checkout pages, where a drawer would only repeat the page.
    const drawer = document.querySelector('.cart-drawer');
    const cartLink = document.querySelector('[data-cart-open]');
    if (drawer?.showModal && cartLink && location.pathname !== cartLink.pathname && !location.pathname.endsWith('/checkout')) {
        const body = drawer.querySelector('.drawer-body');
        const close = drawer.querySelector('.drawer-close');
        // The markup is rendered and escaped by the server.
        const render = (html) => {
            const at = body.querySelector('.drawer-scroll')?.scrollTop ?? 0;
            body.innerHTML = html;
            const count = Number(body.firstElementChild?.dataset.count ?? 0);
            drawer.querySelector('h2 span').textContent = count ? '(' + count + ')' : '';
            let badge = cartLink.querySelector('.count');
            if (!badge && count) {
                badge = document.createElement('span');
                badge.className = 'count';
                cartLink.append(badge);
            }
            if (badge) {
                badge.textContent = count;
                badge.hidden = !count;
            }
            cartLink.setAttribute('aria-label', 'Cart, ' + count + ' items');
            // Added to the cart: tell Meta, when the pixel is on (the server says what was added).
            const added = body.firstElementChild?.dataset.pixel;
            if (added && window.fbq) {
                const event = JSON.parse(added);
                window.fbq('track', event.name, event.data);
            }
            const scroller = body.querySelector('.drawer-scroll');
            if (scroller) scroller.scrollTop = at;
            if (drawer.open && !drawer.contains(document.activeElement)) close.focus({ preventScroll: true });
        };
        const load = (url, options) => fetch(url, { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' }, ...options })
            .then((response) => (response.ok ? response.text() : Promise.reject(response.status)))
            .then(render)
            .catch(() => { location.href = cartLink.href; });
        const shut = () => {
            if (calm) return drawer.close();
            drawer.classList.add('closing');
            setTimeout(() => { drawer.close(); drawer.classList.remove('closing'); }, 260);
        };
        const open = (url, options) => {
            body.innerHTML = '<p class="drawer-wait">Loading…</p>';
            drawer.showModal();
            load(url, options);
        };
        cartLink.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
            e.preventDefault();
            open(drawer.dataset.url);
        });
        // "Add to cart" anywhere on the page fills the drawer instead of leaving. "Buy now" still goes to checkout.
        document.addEventListener('submit', (e) => {
            const url = e.target.getAttribute('action');
            if (e.defaultPrevented || url !== drawer.dataset.add || e.submitter?.name === 'buy_now') return;
            e.preventDefault();
            const data = new FormData(e.target);
            data.set('drawer', '1');
            // Added from the video popup: close it, so the video does not play on behind the cart.
            document.querySelector('.video-modal[open]')?.close();
            open(url, { method: 'POST', body: data });
        });
        close.addEventListener('click', shut);
        drawer.addEventListener('click', (e) => { if (e.target === drawer) shut(); });
        drawer.addEventListener('cancel', (e) => { e.preventDefault(); shut(); });
        body.addEventListener('submit', (e) => {
            e.preventDefault();
            const data = new FormData(e.target);
            all('button', body).forEach((button) => { button.disabled = true; });
            load(e.target.action, { method: 'POST', body: data });
        });
        addEventListener('pageshow', (e) => { if (e.persisted && drawer.open) drawer.close(); });
    }

    // Home page offer: opens every time the page loads.
    const offer = document.querySelector('dialog.offer-pop');
    if (offer?.showModal) {
        const img = offer.querySelector('img');
        // Only once the picture is there, so an empty box never flashes up.
        img.loading = 'eager';
        if (img.complete && img.naturalWidth) offer.showModal();
        else img.addEventListener('load', () => offer.showModal(), { once: true });
        offer.querySelector('.offer-close').addEventListener('click', () => offer.close());
        offer.addEventListener('click', (e) => { if (e.target === offer) offer.close(); });
    }

    all('[data-print]').forEach((button) => button.addEventListener('click', () => print()));

    // Copy buttons stay hidden where the browser cannot copy.
    if (navigator.clipboard) all('[data-copy]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => navigator.clipboard.writeText(button.dataset.copy).then(() => { button.textContent = 'Copied'; }));
    });

    // Stops a double click from placing two orders.
    all('form[data-once]').forEach((form) => form.addEventListener('submit', () => {
        const button = form.querySelector('button:not([type="button"])');
        setTimeout(() => { button.disabled = true; button.textContent = 'Placing order…'; }, 0);
    }));
})();
