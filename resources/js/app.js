import { gsap } from 'gsap';

const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const has = (selector) => document.querySelector(selector);

function initCharacterCounters() {
    document.querySelectorAll('input[maxlength], textarea[maxlength]').forEach((field) => {
        if (field.type === 'hidden' || field.readOnly || field.disabled) return;

        const max = Number(field.getAttribute('maxlength'));
        if (!Number.isFinite(max) || max <= 0) return;

        const counter = document.createElement('p');
        counter.className = 'mt-1 text-right text-xs text-slate-400 tabular-nums';
        counter.setAttribute('aria-live', 'polite');

        const updateCount = () => {
            const length = field.value.length;
            counter.textContent = `${length.toLocaleString()} / ${max.toLocaleString()}`;
            const nearLimit = length >= max * 0.9;
            counter.classList.toggle('text-amber-600', nearLimit && length < max);
            counter.classList.toggle('text-red-600', length >= max);
            counter.classList.toggle('font-medium', length >= max);
            counter.classList.toggle('text-slate-400', !nearLimit);
        };

        field.insertAdjacentElement('afterend', counter);
        field.addEventListener('input', updateCount);
        updateCount();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCharacterCounters();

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