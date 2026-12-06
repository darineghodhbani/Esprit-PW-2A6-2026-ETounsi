/*
 * E-Tounsi — smooth scrolling (Lenis) and the one-page navigation.
 * 1. Lenis (darkroomengineering/lenis, MIT, lib/lenis) smooths wheel and
 *    trackpad scrolling. On pages with GSAP it runs on GSAP's ticker and
 *    feeds ScrollTrigger, so the street walk and the scroll share one clock
 *    and the scroll is smoothed once, not twice.
 * 2. In-page links (#administrations, #aide) glide to their section, which
 *    also works when you arrive from another page with the hash in the URL.
 * 3. The navbar marks the section you are reading.
 * Reduced motion or no Lenis: native scrolling, instant jumps.
 */
(() => {
    'use strict';

    const root = document.documentElement;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const offset = () => (document.querySelector('.site-header')?.getBoundingClientRect().bottom ?? 0) + 24;
    const sectionY = (el) => el.getBoundingClientRect().top + window.scrollY - offset();
    let lenis = null;

    /* ---------- 1. Lenis ---------- */
    const startLenis = () => {
        if (lenis || reduced || typeof window.Lenis !== 'function') return;
        const gsap = window.gsap;
        const ST = window.ScrollTrigger;
        lenis = new window.Lenis({
            lerp: 0.14,                // responsive: settles in ~0.35 s
            wheelMultiplier: 1,
            smoothWheel: true,
            syncTouch: false,          // phones keep their native momentum
            autoRaf: !gsap,
            prevent: (node) => node.closest?.('[data-lenis-prevent], .table-scroll, .dropdown-menu, .sidebar-wrapper') != null,
        });
        if (gsap) {
            if (ST) lenis.on('scroll', ST.update);
            gsap.ticker.add((time) => lenis.raf(time * 1000));
            gsap.ticker.lagSmoothing(0);
        }
        // the door glide locks the page: Lenis must let go too
        new MutationObserver(() => {
            if (root.classList.contains('scene-locked')) lenis.stop();
            else lenis.start();
        }).observe(root, { attributes: true, attributeFilter: ['class'] });
        window.ETScroll.lenis = lenis;
    };

    const glideTo = (y, done) => {
        const max = root.scrollHeight - window.innerHeight;
        y = Math.min(Math.max(y, 0), max);
        if (!lenis) {
            window.scrollTo({ top: y, behavior: reduced ? 'auto' : 'smooth' });
            if (done) setTimeout(done, reduced ? 0 : 700);
            return;
        }
        const dist = Math.abs(y - window.scrollY);
        lenis.scrollTo(y, {
            duration: Math.min(1.4, 0.6 + dist / 4000),
            easing: (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2),
            lock: true,
            onComplete: () => done?.(),
        });
    };
    const jumpTo = (y) => {
        if (lenis) lenis.scrollTo(y, { immediate: true, force: true });
        else window.scrollTo(0, y);
    };

    window.ETScroll = { to: glideTo, jump: jumpTo, lenis: null, init: () => startLenis() };

    /* ---------- 2. in-page links ---------- */
    const focusSection = (el) => (el.querySelector('h1, h2') ?? el).focus?.({ preventScroll: true });
    const pageOf = (href) => {
        try { return new URL(href, location.href).searchParams.get('page') ?? 'home'; } catch { return null; }
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const a = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!a || a.hasAttribute('data-scroll-services') || a.target) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname) return;
        if (pageOf(a.href) !== pageOf(location.href)) return;
        if (!document.body.classList.contains('page-home') && !url.hash) return;
        const el = url.hash ? document.getElementById(decodeURIComponent(url.hash.slice(1))) : null;
        if (url.hash && !el) return;
        event.preventDefault();
        document.getElementById('main-nav')?.setAttribute('data-collapsed', 'true');
        document.querySelector('[data-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        // l'adresse reste celle de l'accueil : rouvrir ou recharger le site repart du haut
        history.replaceState(null, '', location.pathname + location.search);
        glideTo(el ? sectionY(el) : 0, () => el && focusSection(el));
    });

    // arriving with #administrations or #aide: wait for the pinned street to
    // take its final height, then land on the section
    const hashTarget = () => {
        if (!/^#[a-z][a-z-]*$/.test(location.hash) || location.hash.startsWith('#stop-')) return null;
        return document.getElementById(location.hash.slice(1));
    };
    if (hashTarget()) {
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        window.addEventListener('load', () => {
            window.ScrollTrigger?.refresh();
            requestAnimationFrame(() => requestAnimationFrame(() => {
                const el = hashTarget();
                if (!el) return;
                jumpTo(sectionY(el));
                focusSection(el);
                // la section est atteinte : on retire #… de l'adresse pour que le prochain
                // chargement de l'accueil commence en haut, sur la rue
                history.replaceState(null, '', location.pathname + location.search);
            }));
        }, { once: true });
    } else if (document.body?.classList.contains('page-home') && !location.hash) {
        // L'accueil s'ouvre toujours en haut, même après un rechargement.
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        window.scrollTo(0, 0);
    }

    /* ---------- 3. navbar follows the reading position ---------- */
    const spyInit = () => {
        if (!document.body.classList.contains('page-home')) return;
        const links = [...document.querySelectorAll('[data-nav-section]')];
        const sections = links.map((a) => [a, a.dataset.navSection === 'top' ? null : document.getElementById(a.dataset.navSection)]);
        let ticking = false;
        const spy = () => {
            ticking = false;
            const line = window.scrollY + window.innerHeight * 0.38;
            let active = 'top';
            sections.forEach(([a, el]) => {
                if (el && el.getBoundingClientRect().top + window.scrollY <= line) active = a.dataset.navSection;
            });
            sections.forEach(([a]) => {
                if (a.dataset.navSection === active) a.setAttribute('aria-current', 'page');
                else a.removeAttribute('aria-current');
            });
        };
        window.addEventListener('scroll', () => {
            if (!ticking) { ticking = true; requestAnimationFrame(spy); }
        }, { passive: true });
        window.addEventListener('load', spy);
        spy();
    };

    // GSAP and the street load after this file: start once they are parsed
    const boot = () => { startLenis(); spyInit(); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
    else boot();
})();
