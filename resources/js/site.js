/*
 * Muzzy World public site: animations and small interactive pieces.
 * Pages are swapped by Livewire's wire:navigate, so everything that touches
 * the page is set up again on "livewire:navigated". Clicks use delegation on
 * the document, so they are bound only once.
 */

const LEAFLET = {
    css: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css',
    cssIntegrity: 'sha384-c6Rcwz4e4CITMbu/NBmnNS8yN2sC3cUElMEMfP3vqqKFp7GOYaaBBCqmaWBjmkjb',
    js: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js',
    jsIntegrity: 'sha384-NElt3Op+9NBMCYaef5HxeJmU4Xeard/Lku8ek6hoPTvYkQPh3zLIrJP7KiRocsxO',
};

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let cleanups = [];

document.documentElement.classList.add('js');

/* ---------- Theme ---------- */

function applyTheme(mode) {
    const dark = mode === 'dark' || (mode !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
}

function toggleTheme() {
    const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';

    try {
        localStorage.setItem('flux.appearance', next);
    } catch {
        // Private mode: the choice just isn't remembered.
    }

    applyTheme(next);
}

/* ---------- Header and menu ---------- */

function setupHeader() {
    const header = document.querySelector('[data-header]');

    if (!header) {
        return;
    }

    let lastY = window.scrollY;

    const onScroll = () => {
        const y = window.scrollY;
        header.classList.toggle('is-scrolled', y > 40);
        header.classList.toggle('is-hidden', y > 400 && y > lastY && !document.body.classList.contains('menu-open'));
        lastY = y;
    };

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    cleanups.push(() => window.removeEventListener('scroll', onScroll));
}

function setMenu(open) {
    const menu = document.querySelector('[data-mobile-menu]');

    if (!menu) {
        return;
    }

    menu.classList.toggle('pointer-events-none', !open);
    menu.classList.toggle('opacity-0', !open);
    menu.querySelectorAll('[data-menu-item]').forEach((item, i) => {
        item.style.transitionDelay = open ? `${i * 60 + 100}ms` : '0ms';
        item.classList.toggle('translate-y-6', !open);
        item.classList.toggle('opacity-0', !open);
    });
    document.body.classList.toggle('menu-open', open);
    document.body.classList.toggle('overflow-hidden', open);
    document.querySelectorAll('[data-menu-toggle]').forEach((button) => button.setAttribute('aria-expanded', String(open)));
}

/* ---------- Scroll reveal, split headings and counters ---------- */

function splitHeadings() {
    document.querySelectorAll('[data-split]:not(.is-split)').forEach((el) => {
        const words = el.textContent.trim().split(/\s+/);
        el.setAttribute('aria-label', el.textContent.trim());
        el.innerHTML = words
            .map((word, i) => `<span class="split-word" aria-hidden="true"><span style="--i:${i}">${word}</span></span>`)
            .join(' ');
        el.classList.add('is-split');
    });
}

function countUp(el) {
    const target = parseFloat(el.dataset.count);
    const decimals = (el.dataset.count.split('.')[1] || '').length;
    const duration = 1800;
    const start = performance.now();

    const tick = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 4);
        el.textContent = (target * eased).toFixed(decimals);

        if (progress < 1) {
            requestAnimationFrame(tick);
        }
    };

    requestAnimationFrame(tick);
}

function setupReveal() {
    const targets = document.querySelectorAll('[data-reveal], [data-split], [data-count]');

    if (reduceMotion || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');

                if (entry.target.dataset.count) {
                    countUp(entry.target);
                }

                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -40px 0px' },
    );

    targets.forEach((el) => observer.observe(el));
    cleanups.push(() => observer.disconnect());
}

/* ---------- Parallax ---------- */

function setupParallax() {
    const items = [...document.querySelectorAll('[data-parallax]')];

    if (!items.length || reduceMotion) {
        return;
    }

    let ticking = false;

    const update = () => {
        const vh = window.innerHeight;
        items.forEach((el) => {
            const rect = el.getBoundingClientRect();

            if (rect.bottom < 0 || rect.top > vh) {
                return;
            }

            const speed = parseFloat(el.dataset.parallax) || 0.15;
            const offset = (rect.top + rect.height / 2 - vh / 2) * speed;
            el.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
        });
        ticking = false;
    };

    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    };

    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    cleanups.push(() => window.removeEventListener('scroll', onScroll));
}

/* ---------- Hero slideshow ---------- */

function setupSlideshow() {
    document.querySelectorAll('[data-slideshow]').forEach((show) => {
        const slides = [...show.querySelectorAll('.hero-slide')];
        const dots = [...show.querySelectorAll('[data-slide-dot]')];
        let index = 0;

        const go = (next) => {
            slides[index]?.classList.remove('is-active');
            dots[index]?.classList.remove('is-active');
            index = (next + slides.length) % slides.length;
            slides[index]?.classList.add('is-active');
            dots[index]?.classList.add('is-active');
        };

        go(0);

        if (slides.length < 2) {
            return;
        }

        let timer = setInterval(() => go(index + 1), 7000);

        dots.forEach((dot, i) =>
            dot.addEventListener('click', () => {
                clearInterval(timer);
                go(i);
                timer = setInterval(() => go(index + 1), 7000);
            }),
        );

        cleanups.push(() => clearInterval(timer));
    });
}

/* ---------- Testimonial slider ---------- */

function setupSliders() {
    document.querySelectorAll('[data-slider]').forEach((slider) => {
        const track = slider.querySelector('.slider-track');
        const slides = track ? [...track.children] : [];
        const dots = [...slider.querySelectorAll('[data-slider-dot]')];
        let index = 0;

        if (!track || slides.length < 2) {
            return;
        }

        const go = (next) => {
            index = (next + slides.length) % slides.length;
            track.style.transform = `translateX(-${index * 100}%)`;
            dots.forEach((dot, i) => dot.classList.toggle('is-active', i === index));
        };

        let timer = setInterval(() => go(index + 1), 6500);
        const restart = () => {
            clearInterval(timer);
            timer = setInterval(() => go(index + 1), 6500);
        };

        slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => {
            go(index - 1);
            restart();
        });
        slider.querySelector('[data-slider-next]')?.addEventListener('click', () => {
            go(index + 1);
            restart();
        });
        dots.forEach((dot, i) =>
            dot.addEventListener('click', () => {
                go(i);
                restart();
            }),
        );

        // Swipe on phones
        let startX = null;
        track.addEventListener('touchstart', (e) => (startX = e.touches[0].clientX), { passive: true });
        track.addEventListener('touchend', (e) => {
            if (startX === null) {
                return;
            }

            const diff = e.changedTouches[0].clientX - startX;

            if (Math.abs(diff) > 40) {
                go(index + (diff < 0 ? 1 : -1));
                restart();
            }

            startX = null;
        });

        go(0);
        cleanups.push(() => clearInterval(timer));
    });
}

/* ---------- Lightbox ---------- */

let lightboxItems = [];
let lightboxIndex = 0;

function lightboxShow(i) {
    const box = document.querySelector('[data-lightbox-root]');

    if (!box || !lightboxItems.length) {
        return;
    }

    lightboxIndex = (i + lightboxItems.length) % lightboxItems.length;
    const item = lightboxItems[lightboxIndex];
    const img = box.querySelector('img');
    img.src = item.href;
    img.alt = item.dataset.caption || '';
    box.querySelector('[data-lightbox-caption]').textContent = item.dataset.caption || '';
    box.querySelector('[data-lightbox-count]').textContent = `${lightboxIndex + 1} / ${lightboxItems.length}`;
    box.classList.add('is-open');
    document.body.classList.add('overflow-hidden');
}

function lightboxClose() {
    document.querySelector('[data-lightbox-root]')?.classList.remove('is-open');
    document.body.classList.remove('overflow-hidden');
}

/* ---------- Date pickers: check-out is always after check-in ---------- */

function setupDates() {
    document.querySelectorAll('[data-stay-form]').forEach((form) => {
        const checkIn = form.querySelector('[name="check_in"]');
        const checkOut = form.querySelector('[name="check_out"]');

        if (!checkIn || !checkOut) {
            return;
        }

        const sync = () => {
            if (!checkIn.value) {
                return;
            }

            const next = new Date(`${checkIn.value}T00:00:00`);
            next.setDate(next.getDate() + 1);
            const min = next.toISOString().slice(0, 10);
            checkOut.min = min;

            if (!checkOut.value || checkOut.value < min) {
                checkOut.value = min;
            }
        };

        checkIn.addEventListener('change', sync);
        sync();
    });
}

/* ---------- Map (Leaflet + OpenStreetMap, loaded only when needed) ---------- */

let leafletPromise = null;

function loadLeaflet() {
    if (window.L) {
        return Promise.resolve(window.L);
    }

    leafletPromise ??= new Promise((resolve, reject) => {
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = LEAFLET.css;
        css.integrity = LEAFLET.cssIntegrity;
        css.crossOrigin = 'anonymous';
        document.head.appendChild(css);

        const script = document.createElement('script');
        script.src = LEAFLET.js;
        script.integrity = LEAFLET.jsIntegrity;
        script.crossOrigin = 'anonymous';
        script.onload = () => resolve(window.L);
        script.onerror = reject;
        document.head.appendChild(script);
    });

    return leafletPromise;
}

function setupMaps() {
    const maps = document.querySelectorAll('[data-map]');

    if (!maps.length) {
        return;
    }

    const start = () =>
        loadLeaflet()
            .then((L) => {
                maps.forEach((el) => {
                    if (el.dataset.ready) {
                        return;
                    }

                    el.dataset.ready = '1';
                    const lat = parseFloat(el.dataset.lat);
                    const lng = parseFloat(el.dataset.lng);
                    const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 15);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    }).addTo(map);

                    const icon = L.divIcon({
                        className: '',
                        html: '<span style="display:grid;place-items:center;width:44px;height:44px;border-radius:9999px;background:#a90d27;color:#fff;font:600 18px var(--font-display);box-shadow:0 0 0 6px rgb(200 16 46 / .25),0 10px 25px rgb(0 0 0 / .35);border:2px solid #dde0e5">M</span>',
                        iconSize: [44, 44],
                        iconAnchor: [22, 22],
                    });

                    L.marker([lat, lng], { icon }).addTo(map).bindPopup(el.dataset.label || '');
                    cleanups.push(() => map.remove());
                });
            })
            .catch(() => maps.forEach((el) => el.classList.add('hidden')));

    // Wait until the map is close to the screen, so it doesn't slow the page down.
    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            observer.disconnect();
            start();
        }
    }, { rootMargin: '300px' });

    maps.forEach((el) => observer.observe(el));
    cleanups.push(() => observer.disconnect());
}

/* ---------- Gallery filter ---------- */

function filterGallery(button) {
    const group = button.closest('[data-gallery]');
    const category = button.dataset.filter;

    group.querySelectorAll('[data-filter]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
    group.querySelectorAll('[data-category]').forEach((item) => {
        const show = category === 'all' || item.dataset.category === category;
        item.classList.toggle('hidden', !show);
    });
}

/* ---------- Wire everything up ---------- */

document.addEventListener('click', (event) => {
    const target = event.target;

    if (target.closest('[data-theme-toggle]')) {
        toggleTheme();

        return;
    }

    if (target.closest('[data-menu-toggle]')) {
        setMenu(!document.body.classList.contains('menu-open'));

        return;
    }

    if (target.closest('[data-mobile-menu] a')) {
        setMenu(false);
    }

    const lightboxLink = target.closest('a[data-lightbox]');

    if (lightboxLink) {
        event.preventDefault();
        const group = lightboxLink.dataset.lightbox;
        lightboxItems = [...document.querySelectorAll(`a[data-lightbox="${group}"]`)].filter((a) => !a.closest('.hidden'));
        lightboxShow(lightboxItems.indexOf(lightboxLink));

        return;
    }

    if (target.closest('[data-lightbox-prev]')) {
        lightboxShow(lightboxIndex - 1);
    } else if (target.closest('[data-lightbox-next]')) {
        lightboxShow(lightboxIndex + 1);
    } else if (target.closest('[data-lightbox-close]') || target.matches('[data-lightbox-root]')) {
        lightboxClose();
    }

    const filter = target.closest('[data-filter]');

    if (filter) {
        filterGallery(filter);
    }
});

document.addEventListener('keydown', (event) => {
    const open = document.querySelector('[data-lightbox-root].is-open');

    if (event.key === 'Escape') {
        lightboxClose();
        setMenu(false);
    } else if (open && event.key === 'ArrowLeft') {
        lightboxShow(lightboxIndex - 1);
    } else if (open && event.key === 'ArrowRight') {
        lightboxShow(lightboxIndex + 1);
    }
});

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    let saved = null;

    try {
        saved = localStorage.getItem('flux.appearance');
    } catch {
        saved = null;
    }

    applyTheme(saved);
});

function init() {
    cleanups.forEach((fn) => fn());
    cleanups = [];
    setMenu(false);
    lightboxClose();
    splitHeadings();
    setupHeader();
    setupReveal();
    setupParallax();
    setupSlideshow();
    setupSliders();
    setupDates();
    setupMaps();
}

if (window.Livewire) {
    document.addEventListener('livewire:navigated', init);
} else {
    document.addEventListener('livewire:navigated', init);
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Livewire) {
            init();
        }
    });
}
