/* Videos de ambiente (portada / servicio) y galería con visor a pantalla completa. Sin dependencias. */
(function () {
    'use strict';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const saveData = Boolean(navigator.connection && navigator.connection.saveData);

    /* ── Video de ambiente ─────────────────────────────── */
    function initAmbientVideo(wrapper) {
        if (wrapper.dataset.ready) return;
        wrapper.dataset.ready = '1';

        if (reducedMotion.matches || saveData) return; // se queda la foto

        const video = wrapper.querySelector('video');
        const source = video && video.querySelector('source[data-src]');
        const toggle = wrapper.querySelector('[data-ambient-video-toggle]');
        if (!video || !source) return;

        let loaded = false;
        let pausedByUser = false;

        const play = () => {
            const attempt = video.play();
            if (attempt && typeof attempt.catch === 'function') attempt.catch(() => {});
        };

        const load = () => {
            if (loaded) return;
            loaded = true;
            source.src = source.dataset.src;
            video.load();
            video.addEventListener('playing', () => {
                wrapper.classList.add('is-playing');
                if (toggle) toggle.hidden = false;
            }, { once: true });
            video.addEventListener('error', () => wrapper.classList.remove('is-playing'), { once: true });
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    load();
                    if (!pausedByUser) play();
                } else if (loaded) {
                    video.pause();
                }
            });
        }, { threshold: 0.25 });
        observer.observe(wrapper);

        if (toggle) {
            toggle.addEventListener('click', () => {
                pausedByUser = !video.paused;
                if (pausedByUser) {
                    video.pause();
                } else {
                    play();
                }
                wrapper.classList.toggle('is-paused', pausedByUser);
                toggle.setAttribute('aria-label', pausedByUser ? 'Reproducir video' : 'Pausar video');
            });
        }

        reducedMotion.addEventListener?.('change', (event) => {
            if (event.matches) video.pause();
        });
    }

    /* ── Galería + visor ───────────────────────────────── */
    function initGallery(root) {
        if (root.dataset.ready) return;
        root.dataset.ready = '1';

        const thumbs = Array.from(root.querySelectorAll('[data-gallery-open]'));
        const dialog = root.querySelector('[data-gallery-dialog]');
        if (!thumbs.length || !dialog || typeof dialog.showModal !== 'function') return;

        const image = dialog.querySelector('[data-gallery-image]');
        const caption = dialog.querySelector('[data-gallery-caption]');
        const count = dialog.querySelector('[data-gallery-count]');
        let current = 0;
        let opener = null;

        const show = (index) => {
            current = (index + thumbs.length) % thumbs.length;
            const thumb = thumbs[current];
            const text = thumb.dataset.caption || '';
            dialog.classList.remove('is-switching');
            void dialog.offsetWidth; // reinicia la transición
            dialog.classList.add('is-switching');
            image.src = thumb.dataset.src;
            image.alt = text || thumb.querySelector('img')?.alt || '';
            caption.textContent = text;
            caption.hidden = text === '';
            count.textContent = thumbs.length > 1 ? `${current + 1} / ${thumbs.length}` : '';
        };

        const close = () => dialog.close();

        thumbs.forEach((thumb, index) => {
            thumb.addEventListener('click', () => {
                opener = thumb;
                show(index);
                dialog.showModal();
                document.documentElement.classList.add('lightbox-open');
            });
        });

        dialog.querySelector('[data-gallery-close]')?.addEventListener('click', close);
        dialog.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(current - 1));
        dialog.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(current + 1));

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) close(); // clic en el fondo
        });

        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') show(current - 1);
            if (event.key === 'ArrowRight') show(current + 1);
        });

        dialog.addEventListener('close', () => {
            document.documentElement.classList.remove('lightbox-open');
            opener?.focus();
        });

        // Deslizar con el dedo en celular
        let startX = null;
        dialog.addEventListener('touchstart', (event) => {
            startX = event.touches[0].clientX;
        }, { passive: true });
        dialog.addEventListener('touchend', (event) => {
            if (startX === null) return;
            const delta = event.changedTouches[0].clientX - startX;
            startX = null;
            if (Math.abs(delta) > 50) show(current + (delta < 0 ? 1 : -1));
        }, { passive: true });
    }

    function init() {
        document.querySelectorAll('[data-ambient-video]').forEach(initAmbientVideo);
        document.querySelectorAll('[data-gallery]').forEach(initGallery);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
