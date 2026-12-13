/*
 * Carrusel reutilizable (servicios en portada, novedades y ofertas).
 * Marcado: [data-carousel] > [data-carousel-track] > .carousel-slide
 * Opcional: [data-carousel-prev] [data-carousel-next] [data-carousel-pause] [data-carousel-dots]
 * Avanza solo cada data-carousel-interval ms; se detiene con el mouse encima, al tocarlo,
 * con el foco dentro, fuera de pantalla, con la pestaña oculta o si el visitante pidió menos movimiento.
 */
(function () {
    'use strict';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function initCarousel(root) {
        if (root.dataset.ready) return;
        root.dataset.ready = '1';

        const track = root.querySelector('[data-carousel-track]');
        if (!track) return;
        const slides = Array.from(track.children);
        if (slides.length === 0) return;

        const prevBtn = root.querySelector('[data-carousel-prev]');
        const nextBtn = root.querySelector('[data-carousel-next]');
        const pauseBtn = root.querySelector('[data-carousel-pause]');
        const dotsBox = root.querySelector('[data-carousel-dots]');
        const interval = Math.max(2500, Number(root.dataset.carouselInterval) || 5000);

        let timer = null;
        let hovering = false;
        let focused = false;
        let visible = false;
        let stoppedByUser = reducedMotion.matches;
        let resumeTimer = null;

        const slideStep = () => {
            const first = slides[0].getBoundingClientRect();
            const gap = parseFloat(getComputedStyle(track).columnGap || '0') || 0;
            return first.width + gap;
        };

        const atEnd = () => track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        const currentIndex = () => Math.round(track.scrollLeft / Math.max(1, slideStep()));
        const behavior = () => (reducedMotion.matches ? 'auto' : 'smooth');

        const goTo = (index) => {
            const clamped = Math.max(0, Math.min(index, slides.length - 1));
            track.scrollTo({ left: clamped * slideStep(), behavior: behavior() });
        };

        const next = () => (atEnd() ? goTo(0) : goTo(currentIndex() + 1));
        const prev = () => (track.scrollLeft <= 4 ? goTo(slides.length - 1) : goTo(currentIndex() - 1));

        const shouldRun = () => !stoppedByUser && !hovering && !focused && visible && !document.hidden;

        const sync = () => {
            clearInterval(timer);
            timer = shouldRun() ? setInterval(next, interval) : null;
            root.classList.toggle('is-paused', stoppedByUser);
            if (pauseBtn) {
                pauseBtn.setAttribute('aria-label', stoppedByUser ? 'Reproducir carrusel' : 'Pausar carrusel');
            }
        };

        // Una interacción manual pausa un momento y luego retoma (si no se pausó a propósito).
        const nudge = () => {
            clearInterval(timer);
            clearTimeout(resumeTimer);
            resumeTimer = setTimeout(sync, interval * 2);
        };

        prevBtn?.addEventListener('click', () => { prev(); nudge(); });
        nextBtn?.addEventListener('click', () => { next(); nudge(); });
        pauseBtn?.addEventListener('click', () => { stoppedByUser = !stoppedByUser; sync(); });

        root.addEventListener('mouseenter', () => { hovering = true; sync(); });
        root.addEventListener('mouseleave', () => { hovering = false; sync(); });
        root.addEventListener('focusin', () => { focused = true; sync(); });
        root.addEventListener('focusout', (event) => {
            if (!root.contains(event.relatedTarget)) { focused = false; sync(); }
        });
        track.addEventListener('touchstart', nudge, { passive: true });
        track.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowRight') { event.preventDefault(); next(); }
            if (event.key === 'ArrowLeft') { event.preventDefault(); prev(); }
        });

        document.addEventListener('visibilitychange', sync);
        reducedMotion.addEventListener?.('change', (event) => {
            if (event.matches) { stoppedByUser = true; sync(); }
        });

        new IntersectionObserver((entries) => {
            visible = entries.some((entry) => entry.isIntersecting);
            sync();
        }, { threshold: 0.3 }).observe(root);

        // Puntos de avance
        if (dotsBox && slides.length > 1) {
            const dots = slides.map((_, index) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'carousel-dot';
                dot.tabIndex = -1;
                dot.addEventListener('click', () => { goTo(index); nudge(); });
                dotsBox.appendChild(dot);
                return dot;
            });
            const paint = () => {
                const active = atEnd() ? slides.length - 1 : currentIndex();
                dots.forEach((dot, index) => dot.classList.toggle('is-active', index === active));
            };
            track.addEventListener('scroll', () => window.requestAnimationFrame(paint), { passive: true });
            paint();
        }

        if (!track.hasAttribute('tabindex')) track.tabIndex = 0;
        sync();
    }

    function init() {
        document.querySelectorAll('[data-carousel]').forEach(initCarousel);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
