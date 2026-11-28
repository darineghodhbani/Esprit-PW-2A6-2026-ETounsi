/*
 * E-Tounsi — La rue des administrations.
 * 1. Scroll-driven walk: the street is pinned and the camera moves from the
 *    establishing shot to one stop per administration (3 parallax layers).
 * 2. Door entry: HD facade, doors open, the camera passes through the doorway
 *    while the interior counter-zooms, then hands off to the module page
 *    (cross-document View Transition shares the interior image).
 * The hotspots, stop CTAs and rail stay real links: without JS, with a
 * modifier key or with reduced motion they navigate normally.
 * State machine (unchanged contract): street → loading → approaching →
 * threshold → interior → handoff, plus returning and error.
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-portal]');
    if (!root || typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;
    gsap.registerPlugin(ScrollToPlugin, ScrollTrigger);

    const readJson = (selector) => {
        try { return JSON.parse(root.querySelector(selector)?.textContent ?? 'null'); }
        catch { return null; }
    };
    const modules = (readJson('[data-administrations]') ?? []).filter((m) =>
        m && typeof m.id === 'string' && typeof m.publicPath === 'string' &&
        typeof m.interior === 'string' && typeof m.facade === 'string' &&
        m.stop && Number.isFinite(m.stop.u) && Number.isFinite(m.stop.v) && Number.isFinite(m.stop.scale) &&
        m.door && ['x0', 'x1', 'y0', 'y1'].every((k) => Number.isFinite(m.door[k])) &&
        m.hotspot && Number.isFinite(m.hotspot.u) && Number.isFinite(m.hotspot.v));
    if (!modules.length) return;
    const i18n = readJson('[data-scene-i18n]') ?? {};

    const $ = (sel, scope = root) => scope.querySelector(sel);
    const $$ = (sel, scope = root) => [...scope.querySelectorAll(sel)];
    const street = $('[data-street]');
    const camera = $('[data-camera]');
    const layers = {
        back: $('.street-layer--back'),
        mid: $('.street-layer--mid'),
        front: $('.street-layer--front'),
    };
    const intro = $('[data-scene-intro]');
    const cards = new Map($$('[data-stop]').map((el) => [el.dataset.stop, el]));
    const glows = new Map($$('[data-glow]').map((el) => [el.dataset.glow, el]));
    const railLinks = new Map($$('[data-rail-stop]').map((el) => [el.dataset.railStop, el]));
    const rail = $('[data-rail]');
    const scene = $('[data-camera-viewport]');
    const stage = $('[data-door-stage]');
    const facade = $('[data-facade]');
    const facadeImg = $('[data-facade-img]');
    const facadeAvif = $('[data-facade-avif]');
    const leaves = $('[data-leaves]');
    const leafL = $('[data-leaf="l"]');
    const leafR = $('[data-leaf="r"]');
    const interiorImg = $('[data-interior]');
    const interiorAvif = $('[data-interior-avif]');
    const welcome = $('[data-welcome]');
    const welcomeTitle = $('[data-welcome-title]');
    const handoff = $('[data-handoff]');
    const handoffLabel = $('[data-handoff-label]');
    const status = $('[data-scene-status]');
    const rtl = document.documentElement.dir === 'rtl';

    /* ---------- state machine ---------- */
    const machine = {
        state: 'street',
        transitions: {
            street: ['loading', 'returning'],
            loading: ['approaching', 'returning', 'error'],
            approaching: ['threshold', 'returning', 'error'],
            threshold: ['interior', 'returning', 'error'],
            interior: ['handoff', 'returning', 'error'],
            handoff: ['returning', 'error'],
            returning: ['street'],
            error: ['returning', 'loading'],
        },
        move(to) {
            if (to === this.state) return;
            if (!this.transitions[this.state].includes(to)) throw new Error(`Transition invalide : ${this.state} → ${to}`);
            this.state = to;
        },
    };
    const move = (state) => {
        machine.move(state);
        root.dataset.sceneState = state;
        root.setAttribute('aria-busy', String(['loading', 'approaching', 'threshold'].includes(state)));
    };

    const quality = { reduced: false, compact: false };

    /* ---------- camera ---------- */
    const IMG_RATIO = 5120 / 2859;
    const N = modules.length;
    const view = { w: 0, h: 0, bw: 0, bh: 0 };
    const cam = { pos: 0, push: 1, pushU: 0.5, pushV: 0.5 };
    const keyframes = () => [
        { u: 0.5, v: 0.5, s: 1 },
        ...modules.map((m) => ({ u: m.stop.u, v: m.stop.v, s: m.stop.scale * (quality.compact ? 1.3 : 1) })),
    ];
    let frames = keyframes();

    const measure = () => {
        view.w = street.clientWidth;
        view.h = street.clientHeight;
        view.bw = Math.max(view.w, view.h * IMG_RATIO);
        view.bh = view.bw / IMG_RATIO;
        camera.style.width = `${view.bw}px`;
        camera.style.height = `${view.bh}px`;
        frames = keyframes();
    };

    const anchor = () => quality.compact
        ? { x: 0.5, y: 0.34 }
        : { x: rtl ? 0.36 : 0.64, y: 0.52 };

    const clamp = (val, min, max) => Math.min(Math.max(val, min), max);
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    const HOLD = 0.16;

    const cameraAt = (pos) => {
        const i = clamp(Math.floor(pos), 0, N - 1);
        const raw = clamp(pos - i, 0, 1);
        const t = ease(clamp((raw - HOLD) / (1 - 2 * HOLD), 0, 1));
        const a = frames[i];
        const b = frames[i + 1];
        const s = a.s * Math.pow(b.s / a.s, t);
        const u = a.u + (b.u - a.u) * t;
        const v = a.v + (b.v - a.v) * t;
        const an = anchor();
        const w = i === 0 ? t : 1;           // anchor slides in after the hero shot
        return { u, v, s, ax: 0.5 + (an.x - 0.5) * w, ay: 0.5 + (an.y - 0.5) * w };
    };

    const render = () => {
        const c = cameraAt(cam.pos);
        let s = c.s;
        let tx = clamp(c.ax * view.w - c.u * view.bw * s, view.w - view.bw * s, 0);
        let ty = clamp(c.ay * view.h - c.v * view.bh * s, view.h - view.bh * s, 0);
        if (cam.push !== 1) {
            // extra dolly toward the active doorway
            const px = tx + cam.pushU * view.bw * s;
            const py = ty + cam.pushV * view.bh * s;
            tx = px + (tx - px) * cam.push;
            ty = py + (ty - py) * cam.push;
            s *= cam.push;
        }
        camera.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${s})`;
        camera.style.setProperty('--cam-s', s.toFixed(3));   // keeps hotspots a constant size
        // parallax inside the plane: the medina lags, the passers-by lead
        const drift = (c.u - 0.5) * view.bw;
        layers.back.style.transform = `translate3d(${drift * 0.025}px, ${(c.s - 1) * view.bh * 0.006}px, 0) scale(${1 + (c.s - 1) * 0.01})`;
        layers.front.style.transform = `translate3d(${-drift * 0.03}px, ${-(c.s - 1) * view.bh * 0.008}px, 0)`;
    };

    /* ---------- stops, rail, hero ---------- */
    let active = -2;
    const setActive = (index) => {
        if (index === active) return;
        active = index;
        modules.forEach((m, i) => {
            const on = i === index;
            const card = cards.get(m.id);
            if (card) { card.classList.toggle('is-active', on); card.inert = !on; }
            glows.get(m.id)?.classList.toggle('is-lit', on);
            const link = railLinks.get(m.id);
            if (link) { if (on) link.setAttribute('aria-current', 'step'); else link.removeAttribute('aria-current'); }
        });
        root.dataset.stop = index >= 0 ? modules[index].id : '';
        glassTick(true);
    };

    const onWalk = (progress) => {
        cam.pos = progress * N;
        render();
        const nearest = Math.round(cam.pos);
        setActive(nearest >= 1 && Math.abs(cam.pos - nearest) < 0.3 ? nearest - 1 : -1);
        if (intro) {
            const k = clamp(cam.pos / 0.42, 0, 1);
            intro.style.opacity = String(1 - k);
            intro.style.transform = `translate3d(0, ${-k * 28}px, 0)`;
            intro.style.visibility = k >= 1 ? 'hidden' : '';
        }
        rail?.style.setProperty('--walk', String(clamp((cam.pos - 1) / (N - 1), 0, 1)));
        root.classList.toggle('is-walking', cam.pos > 0.3);
        document.body.classList.toggle('in-street', !walk || window.scrollY <= walk.end + 4);
        glassTick();
    };

    let walk;
    const stopScroll = (index) => (walk ? walk.start + ((index + 1) / N) * (walk.end - walk.start) : 0);

    const goToStop = (index, instant = false) => new Promise((resolve) => {
        if (!walk) { resolve(); return; }
        const y = stopScroll(index);
        if (instant || Math.abs(window.scrollY - y) < 2) {
            window.scrollTo(0, y);
            ScrollTrigger.update();
            resolve();
            return;
        }
        gsap.to(window, {
            duration: clamp(Math.abs(window.scrollY - y) / 2400, 0.6, 1.5),
            ease: 'power2.inOut',
            scrollTo: { y, autoKill: false },
            onComplete: resolve,
        });
    });

    /* ---------- Liquid Glass feed ---------- */
    let glassTimer;
    let glassLast = 0;
    const glassTick = (force = false) => {
        if (!window.ETGlass) return;
        const now = performance.now();
        if (force || now - glassLast > 110) {
            glassLast = now;
            window.ETGlass.refresh();
        }
        clearTimeout(glassTimer);
        glassTimer = setTimeout(() => window.ETGlass?.refresh(), 140);   // settle frame
    };
    // Paints what sits behind the glass: the street layers, or the door scene.
    const paintBackdrop = (ctx, w, h) => {
        const draw = (img) => {
            if (!img || !img.complete || !img.naturalWidth) return;
            const r = img.getBoundingClientRect();
            if (!r.width || r.right < 0 || r.left > w) return;
            ctx.drawImage(img, r.left, r.top, r.width, r.height);
        };
        ctx.fillStyle = '#e9d9c4';
        ctx.fillRect(0, 0, w, h);
        if (!scene.hidden) {
            draw(interiorImg);
            if (Number(gsap.getProperty(facade, 'opacity')) > 0.05) { draw(facadeImg); draw(leafL); draw(leafR); }
            return;
        }
        if (street.getBoundingClientRect().bottom <= 0) return;
        draw(layers.back.querySelector('img'));
        draw(layers.mid.querySelector('img'));
        draw(layers.front.querySelector('img'));
    };

    /* ---------- door entry ---------- */
    let runId = 0;
    let execution;
    let entry;
    let previousFocus;

    const loadImage = (img, src, signal) => new Promise((resolve, reject) => {
        const cleanup = () => {
            clearTimeout(timer);
            img.removeEventListener('load', done);
            img.removeEventListener('error', failed);
            signal.removeEventListener('abort', abort);
        };
        const done = () => { cleanup(); resolve(img); };
        const failed = () => { cleanup(); reject(new Error('Image indisponible')); };
        const abort = () => { cleanup(); reject(new DOMException('Annulé', 'AbortError')); };
        const timer = setTimeout(failed, 9000);
        img.addEventListener('load', done);
        img.addEventListener('error', failed);
        signal.addEventListener('abort', abort, { once: true });
        if (img.getAttribute('src') === src && img.complete && img.naturalWidth) { done(); return; }
        img.src = src;
    });

    const fitFacade = (m) => {
        const ratio = 2688 / 1520;
        const fw = Math.max(view.w, view.h * ratio);
        const fh = fw / ratio;
        const left = (view.w - fw) / 2;
        const top = (view.h - fh) / 2;
        Object.assign(facade.style, { width: `${fw}px`, height: `${fh}px`, left: `${left}px`, top: `${top}px` });
        Object.assign(leaves.style, {
            left: `${m.door.x0 * 100}%`, top: `${m.door.y0 * 100}%`,
            width: `${(m.door.x1 - m.door.x0) * 100}%`, height: `${(m.door.y1 - m.door.y0) * 100}%`,
        });
        return {
            left, top,
            door: {
                x: left + ((m.door.x0 + m.door.x1) / 2) * fw,
                y: top + ((m.door.y0 + m.door.y1) / 2) * fh,
                w: (m.door.x1 - m.door.x0) * fw,
                h: (m.door.y1 - m.door.y0) * fh,
            },
        };
    };

    const lockScroll = (on) => document.documentElement.classList.toggle('scene-locked', on);

    const clearScene = () => {
        entry?.kill();
        entry = undefined;
        scene.hidden = true;
        welcome.hidden = true;
        gsap.set([stage, facade, leafL, leafR, interiorImg, welcome, scene], { clearProps: 'all' });
        Object.assign(facade.style, { width: '', height: '', left: '', top: '' });
        interiorImg.style.removeProperty('view-transition-name');
        cam.push = 1;
        render();
    };

    const stopExecution = () => {
        runId += 1;
        execution?.abort();
        execution = undefined;
    };

    const fail = () => {
        clearScene();
        lockScroll(false);
        move('error');
        status.textContent = i18n.error ?? 'La visite n’a pas pu se charger.';
    };

    const select = async (module, origin) => {
        if (!['street', 'error'].includes(machine.state)) return;
        stopExecution();
        const id = runId;
        const controller = new AbortController();
        execution = controller;
        previousFocus = origin;
        move('loading');
        status.textContent = (i18n.loading ?? 'Préparation de la visite · {label}…').replace('{label}', module.label);
        handoff.href = module.publicPath;
        handoffLabel.textContent = module.cta;
        welcomeTitle.textContent = module.welcome;

        const small = view.w <= 1100 || quality.compact;
        const facBase = `${module.facade}-hole${small ? '-1280' : ''}`;
        const intBase = `${module.interior}${small ? '-1280' : ''}`;
        facadeAvif.srcset = `${facBase}.avif`;
        interiorAvif.srcset = `${intBase}.avif`;
        try {
            await Promise.all([
                goToStop(modules.indexOf(module)),
                loadImage(facadeImg, `${facBase}.webp`, controller.signal),
                loadImage(interiorImg, `${intBase}.webp`, controller.signal),
                loadImage(leafL, `${module.facade}-door-l.webp`, controller.signal),
                loadImage(leafR, `${module.facade}-door-r.webp`, controller.signal),
            ]);
            await Promise.all([facadeImg, interiorImg].map((img) => img.decode?.().catch(() => {})));
            if (id !== runId) return;
        } catch (error) {
            if (id !== runId || error?.name === 'AbortError') return;
            fail();
            return;
        }

        lockScroll(true);
        move('approaching');
        status.textContent = (i18n.entering ?? '{label}').replace('{label}', module.label);
        cam.pushU = module.hotspot.u;
        cam.pushV = module.hotspot.v;
        const geo = fitFacade(module);
        scene.hidden = false;
        gsap.set(facade, {
            autoAlpha: 0, scale: 0.86, x: 0, y: 0,
            transformOrigin: `${geo.door.x - geo.left}px ${geo.door.y - geo.top}px`,
        });
        gsap.set(interiorImg, { scale: 1.28, transformOrigin: '50% 52%' });
        gsap.set([leafL, leafR], { rotationY: 0 });
        gsap.set(welcome, { autoAlpha: 0, y: 18 });

        const fill = Math.max(view.w / geo.door.w, view.h / geo.door.h) * 1.2;
        const dx = view.w / 2 - geo.door.x;
        const dy = view.h / 2 - geo.door.y;
        const sp = quality.compact ? 0.62 : 1;

        entry = gsap.timeline({ defaults: { ease: 'power2.inOut' }, onUpdate: () => glassTick() });
        entry
            .addLabel('approach')
            .to(cam, { push: 1.55, duration: 0.95 * sp, ease: 'power2.in', onUpdate: render }, 'approach')
            .to(facade, { autoAlpha: 1, scale: 1, duration: 0.7 * sp, ease: 'power3.out' }, `approach+=${0.4 * sp}`)
            .call(() => { if (id === runId && machine.state === 'approaching') move('threshold'); }, null, `approach+=${0.95 * sp}`)
            .addLabel('doors', `approach+=${1.0 * sp}`)
            .to(leafL, { rotationY: -104, duration: 0.8 * sp, ease: 'power3.inOut' }, 'doors')
            .to(leafR, { rotationY: 104, duration: 0.8 * sp, ease: 'power3.inOut' }, 'doors+=0.05')
            .to(facade, { scale: 1.07, duration: 0.75 * sp, ease: 'sine.inOut' }, 'doors')
            .addLabel('through', `doors+=${0.55 * sp}`)
            .to(facade, { scale: fill, x: dx, y: dy, duration: 1.25 * sp, ease: 'expo.inOut' }, 'through')
            .to(facade, { filter: 'blur(6px) brightness(1.12)', duration: 0.5 * sp, ease: 'sine.in' }, `through+=${0.75 * sp}`)
            .to(interiorImg, { scale: 1, duration: 1.45 * sp, ease: 'expo.out' }, `through+=${0.15 * sp}`)
            .set(facade, { autoAlpha: 0 })
            .call(() => {
                if (id !== runId) return;
                if (machine.state === 'threshold') move('interior');
                status.textContent = '';
                welcome.hidden = false;
            })
            .to(welcome, { autoAlpha: 1, y: 0, duration: 0.55, ease: 'expo.out' })
            .call(() => {
                if (id !== runId) return;
                glassTick(true);
                handoff.focus({ preventScroll: true });
            });
    };

    const reset = (focus = false) => {
        if (['street', 'returning'].includes(machine.state)) return;
        stopExecution();
        move('returning');
        status.textContent = '';
        const finish = () => {
            clearScene();
            lockScroll(false);
            move('street');
            glassTick(true);
            if (focus) previousFocus?.focus?.({ preventScroll: true });
        };
        if (entry && entry.progress() > 0 && !quality.reduced) {
            welcome.hidden = false;
            gsap.to(welcome, { autoAlpha: 0, y: 12, duration: 0.22 });
            entry.eventCallback('onReverseComplete', finish);
            entry.timeScale(1.8).reverse();
        } else {
            finish();
        }
    };

    /* ---------- events ---------- */
    root.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        const railStop = target.closest('[data-rail-stop]');
        if (railStop && walk) {
            event.preventDefault();
            const index = modules.findIndex((m) => m.id === railStop.dataset.railStop);
            goToStop(index).then(() => {
                cards.get(modules[index].id)?.querySelector('[data-enter]')?.focus({ preventScroll: true });
            });
            return;
        }

        const trigger = target.closest('[data-enter], [data-hotspot]');
        if (trigger) {
            if (quality.reduced || !walk) return;   // plain navigation
            const module = modules.find((m) => m.id === (trigger.dataset.enter ?? trigger.dataset.hotspot));
            if (!module) return;
            event.preventDefault();
            void select(module, trigger);
            return;
        }

        if (target.closest('[data-handoff]')) {
            interiorImg.style.setProperty('view-transition-name', 'interior');
            if (machine.state === 'interior') move('handoff');
            return;                                  // the browser navigates
        }
        if (target.closest('[data-return]')) {
            event.preventDefault();
            reset(true);
            return;
        }
        const skip = target.closest('[data-scroll-services]');
        if (skip) {
            const title = document.querySelector('#services-title');
            if (!title) return;
            event.preventDefault();
            gsap.to(window, {
                duration: quality.reduced ? 0 : 1.1, ease: 'power2.inOut',
                scrollTo: { y: '#services', offsetY: 96, autoKill: true },
                onComplete: () => title.focus({ preventScroll: true }),
            });
        }
    });

    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !['street', 'returning'].includes(machine.state)) reset(true);
    });

    // back/forward cache: never come back to a half-finished entry
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted || machine.state === 'street') return;
        stopExecution();
        clearScene();
        lockScroll(false);
        machine.state = 'street';
        root.dataset.sceneState = 'street';
        root.setAttribute('aria-busy', 'false');
    });

    /* ---------- setup ---------- */
    const build = () => {
        walk?.kill();
        walk = undefined;
        measure();
        if (quality.reduced) {
            root.classList.add('is-static');
            onWalk(0);
            return;
        }
        root.classList.remove('is-static');
        walk = ScrollTrigger.create({
            trigger: street,
            start: 'top top',
            end: () => `+=${N * window.innerHeight * (quality.compact ? 0.85 : 1.05)}`,
            pin: true,
            scrub: quality.compact ? 0.3 : 0.55,
            anticipatePin: 1,
            invalidateOnRefresh: true,
            snap: {
                snapTo: Array.from({ length: N + 1 }, (_, i) => i / N),
                duration: { min: 0.35, max: 0.9 }, delay: 0.1, ease: 'power2.inOut',
            },
            onUpdate: (self) => onWalk(self.progress),
            onRefresh: (self) => { measure(); onWalk(self.progress); },
            onSnapComplete: () => glassTick(true),
        });
        onWalk(walk.progress);
    };

    const media = gsap.matchMedia();
    media.add(
        { all: 'all', compact: '(max-width: 700px)', reduce: '(prefers-reduced-motion: reduce)' },
        (context) => {
            quality.compact = Boolean(context.conditions?.compact);
            quality.reduced = Boolean(context.conditions?.reduce);
            if (machine.state !== 'street') reset(false);
            build();
            return () => { walk?.kill(); walk = undefined; };
        },
    );

    let resizeTimer;
    let lastWidth = window.innerWidth;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            // mobile URL-bar height changes must not cancel an entry
            if (Math.abs(window.innerWidth - lastWidth) < 1 && machine.state !== 'street') return;
            lastWidth = window.innerWidth;
            if (machine.state !== 'street') reset(false);
            measure();
            render();
            ScrollTrigger.refresh();
        }, 150);
    });

    // arriving back from a module page: land on that building
    const fromHash = location.hash.match(/^#stop-([a-z]+)$/);
    if (fromHash) {
        const index = modules.findIndex((m) => m.id === fromHash[1]);
        if (index >= 0) requestAnimationFrame(() => requestAnimationFrame(() => goToStop(index, true)));
    }

    window.ETGlass?.setBackdrop(paintBackdrop);
    root.dataset.enhanced = 'true';
})();
