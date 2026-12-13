/*
 * Recuadro rotativo de la portada: portada → ofertas/servicios/fotos (ver App\Support\HeroSlides).
 * Fundido suave; se detiene con el mouse encima, con el foco dentro, fuera de pantalla,
 * con la pestaña oculta o si el visitante pidió menos movimiento. Deslizable en celular.
 */
(function () {
    'use strict';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function initSlider(root) {
        if (root.dataset.ready) return;
        root.dataset.ready = '1';

        const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
        const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
        const pauseBtn = root.querySelector('[data-hero-pause]');
        if (slides.length < 2) return;

        const interval = Math.max(4000, Number(root.dataset.interval) || 6000);
        let current = 0;
        let timer = null;
        let hovering = false;
        let focused = false;
        let visible = true;
        let stoppedByUser = reducedMotion.matches;

        const syncVideos = () => {
            slides.forEach((slide, index) => {
                const video = slide.querySelector('video');
                if (!video) return;
                if (index === current) {
                    if (video.currentSrc) video.play()?.catch?.(() => {});
                } else {
                    video.pause();
                }
            });
        };

        const show = (index) => {
            current = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const active = i === current;
                slide.classList.toggle('is-active', active);
                slide.toggleAttribute('inert', !active);
            });
            dots.forEach((dot, i) => dot.classList.toggle('is-active', i === current));
            syncVideos();
        };

        const shouldRun = () => !stoppedByUser && !hovering && !focused && visible && !document.hidden;

        const sync = () => {
            clearInterval(timer);
            timer = shouldRun() ? setInterval(() => show(current + 1), interval) : null;
            root.classList.toggle('is-paused', stoppedByUser);
            pauseBtn?.setAttribute('aria-label', stoppedByUser ? 'Reproducir imágenes' : 'Pausar imágenes');
        };

        dots.forEach((dot) => dot.addEventListener('click', () => {
            show(Number(dot.dataset.heroDot));
            sync();
        }));
        pauseBtn?.addEventListener('click', () => { stoppedByUser = !stoppedByUser; sync(); });

        root.addEventListener('mouseenter', () => { hovering = true; sync(); });
        root.addEventListener('mouseleave', () => { hovering = false; sync(); });
        root.addEventListener('focusin', () => { focused = true; sync(); });
        root.addEventListener('focusout', (event) => {
            if (!root.contains(event.relatedTarget)) { focused = false; sync(); }
        });

        let startX = null;
        root.addEventListener('touchstart', (event) => { startX = event.touches[0].clientX; }, { passive: true });
        root.addEventListener('touchend', (event) => {
            if (startX === null) return;
            const delta = event.changedTouches[0].clientX - startX;
            startX = null;
            if (Math.abs(delta) > 40) {
                show(current + (delta < 0 ? 1 : -1));
                sync();
            }
        }, { passive: true });

        document.addEventListener('visibilitychange', sync);
        reducedMotion.addEventListener?.('change', (event) => {
            if (event.matches) { stoppedByUser = true; sync(); }
        });
        new IntersectionObserver((entries) => {
            visible = entries.some((entry) => entry.isIntersecting);
            sync();
        }, { threshold: 0.3 }).observe(root);

        sync();
    }

    function init() {
        document.querySelectorAll('[data-hero-slider]').forEach(initSlider);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
