import { gsap } from 'gsap';

const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const has = (selector) => document.querySelector(selector);

document.addEventListener('DOMContentLoaded', () => {
    // One entrance sequence per page
    if (!reduce) {
        if (has('[data-anim]')) {
            gsap.from('[data-anim]', {
                opacity: 0,
                y: 24,
                duration: 0.7,
                ease: 'power3.out',
                stagger: 0.08,
                clearProps: 'transform',
            });
        }

        if (has('[data-bar]')) {
            gsap.from('[data-bar]', {
                scaleX: 0,
                transformOrigin: 'left center',
                duration: 1,
                ease: 'power3.out',
                stagger: 0.1,
                delay: 0.4,
            });
        }

        if (has('[data-float]')) {
            gsap.to('[data-float]', { y: -14, duration: 3.2, ease: 'sine.inOut', repeat: -1, yoyo: true });
        }
    }

    // Count-up numbers
    document.querySelectorAll('[data-count]').forEach((el) => {
        const end = Number(el.dataset.count) || 0;
        el.textContent = end.toLocaleString();
        if (reduce || end === 0) return;

        const counter = { value: 0 };
        gsap.to(counter, {
            value: end,
            duration: 1.2,
            ease: 'power2.out',
            onUpdate: () => {
                el.textContent = Math.round(counter.value).toLocaleString();
            },
        });
    });

    // Mobile drawer (below the lg breakpoint)
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    if (!sidebar || !overlay) return;

    const openBtn = document.getElementById('menu-open');
    const closeBtn = document.getElementById('menu-close');

    gsap.matchMedia().add('(max-width: 1023px)', () => {
        gsap.set(sidebar, { x: 0, xPercent: -100, autoAlpha: 0 });
        gsap.set(overlay, { autoAlpha: 0 });

        const open = () => {
            gsap.to(sidebar, { xPercent: 0, autoAlpha: 1, duration: reduce ? 0 : 0.45, ease: 'power3.out' });
            gsap.to(overlay, { autoAlpha: 1, duration: reduce ? 0 : 0.3 });
        };
        const close = () => {
            gsap.to(sidebar, { xPercent: -100, autoAlpha: 0, duration: reduce ? 0 : 0.35, ease: 'power3.in' });
            gsap.to(overlay, { autoAlpha: 0, duration: reduce ? 0 : 0.3 });
        };

        openBtn?.addEventListener('click', open);
        closeBtn?.addEventListener('click', close);
        overlay.addEventListener('click', close);

        return () => {
            openBtn?.removeEventListener('click', open);
            closeBtn?.removeEventListener('click', close);
            overlay.removeEventListener('click', close);
            gsap.set([sidebar, overlay], { clearProps: 'all' });
        };
    });
});