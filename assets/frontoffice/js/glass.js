/*
 * E-Tounsi — Liquid Glass.
 * Real WebGL glass (vendored liquid-glass-js: refraction, blur, rim light,
 * nested glass) behind a handful of controls that sit over imagery:
 *   [data-glass]          host element (link, button, panel, nav) → Container
 *   [data-glass-nested]   control inside a host → nested glass Button that
 *                         refracts the host's own glass
 * The real <a>/<button> stays the focusable control; the glass canvas is an
 * aria-hidden layer behind it. Without WebGL, on small screens, or with
 * reduced motion/transparency, the CSS glass in glass.css is all you get.
 *
 * The page supplies what is behind the glass with ETGlass.setBackdrop(fn),
 * fn(ctx, width, height) painting the current viewport; by default the
 * images marked [data-glass-backdrop] are painted.
 */
(() => {
    'use strict';

    const noop = () => {};
    const api = { refresh: noop, setBackdrop: noop, enabled: false };
    window.ETGlass = api;

    const mq = (q) => window.matchMedia(q).matches;
    const webgl = (() => {
        try { return Boolean(document.createElement('canvas').getContext('webgl')); }
        catch { return false; }
    })();
    if (!webgl || typeof Container === 'undefined' || typeof Button === 'undefined' ||
        mq('(max-width: 700px)') || mq('(prefers-reduced-motion: reduce)') ||
        mq('(prefers-reduced-transparency: reduce)')) return;

    const hosts = [...document.querySelectorAll('[data-glass]')].slice(0, 9);   // WebGL context budget
    if (!hosts.length) return;

    Container.viewportMode = true;
    window.glassControls = {
        edgeIntensity: 0.012, rimIntensity: 0.06, baseIntensity: 0.012,
        edgeDistance: 0.15, rimDistance: 0.8, baseDistance: 0.1,
        cornerBoost: 0.025, rippleEffect: 0.08, blurRadius: 7,
    };

    const backdrop = document.createElement('canvas');
    const ctx = backdrop.getContext('2d', { alpha: false });
    const defaultPainter = (c, w, h) => {
        c.fillStyle = '#e9d9c4';
        c.fillRect(0, 0, w, h);
        document.querySelectorAll('[data-glass-backdrop]').forEach((img) => {
            if (!img.complete || !img.naturalWidth) return;
            const r = img.getBoundingClientRect();
            // emulate object-fit: cover
            const scale = Math.max(r.width / img.naturalWidth, r.height / img.naturalHeight);
            const dw = img.naturalWidth * scale;
            const dh = img.naturalHeight * scale;
            c.drawImage(img, r.left + (r.width - dw) / 2, r.top + (r.height - dh) / 2, dw, dh);
        });
    };
    let painter = defaultPainter;
    const glass = [];      // { host, container, nested: [{ el, button }] }
    let mounted = false;

    const paint = () => {
        const w = Math.max(1, Math.round(window.innerWidth));
        const h = Math.max(1, Math.round(window.innerHeight));
        if (backdrop.width !== w || backdrop.height !== h) { backdrop.width = w; backdrop.height = h; }
        try { painter(ctx, w, h); } catch { defaultPainter(ctx, w, h); }
    };

    const tint = (host) => Number(host.dataset.glassTint ?? (host.matches('.glass-pill--solid') ? 0.34 : 0.16));

    const placeNested = (host, el, button) => {
        const hr = host.getBoundingClientRect();
        const r = el.getBoundingClientRect();
        Object.assign(button.element.style, {
            position: 'absolute', margin: '0',
            left: `${r.left - hr.left}px`, top: `${r.top - hr.top}px`,
            width: `${r.width}px`, height: `${r.height}px`,
            minWidth: '0', minHeight: '0', maxWidth: 'none', maxHeight: 'none',
        });
        button.updateSizeFromDOM();
    };

    const mount = () => {
        if (mounted) return;
        mounted = true;
        paint();
        Container.pageSnapshot = backdrop;
        hosts.forEach((host) => {
            const radius = parseFloat(getComputedStyle(host).borderTopLeftRadius) || 24;
            const container = new Container({
                type: host.dataset.glassType || 'rounded',
                borderRadius: radius,
                tintOpacity: tint(host),
            });
            container.element.classList.add('liquid-layer');
            container.element.setAttribute('aria-hidden', 'true');
            host.classList.add('has-liquid');
            host.prepend(container.element);
            container.updateSizeFromDOM();
            const nested = [...host.querySelectorAll('[data-glass-nested]')].slice(0, 3).map((el) => {
                const size = el.getBoundingClientRect().height || 40;
                const button = new Button({ text: ' ', size: size / 2, type: 'rounded', tintOpacity: 0.22 });
                button.element.classList.add('liquid-nested');
                container.addChild(button);
                placeNested(host, el, button);
                el.classList.add('has-liquid');
                return { el, button };
            });
            glass.push({ host, container, nested, w: 0, h: 0 });
        });
        api.enabled = true;
    };

    // Le verre WebGL apparaît en fondu une fois ses premières images dessinées,
    // au lieu de surgir d'un coup par-dessus le verre CSS (qui reste jusque-là).
    const reveal = () => { if (mounted) document.documentElement.classList.add('liquid-on', 'liquid-ready'); };

    // Juste avant de quitter la page, le navigateur photographie l'ancienne page
    // pour la transition : on rend le verre CSS à la place des canevas WebGL,
    // sinon un rectangle flou reste affiché par-dessus la page suivante.
    // Les contextes WebGL sont aussi libérés : sans cela, la carte graphique
    // garde la dernière image du verre affichée quelques instants sur la page suivante.
    // Au retour arrière, le verre CSS (identique au repos) prend le relais.
    const release = () => {
        if (!mounted) return;
        mounted = false;
        api.enabled = false;
        document.documentElement.classList.remove('liquid-on', 'liquid-ready');
        glass.forEach((g) => {
            [g.container, ...g.nested.map((n) => n.button)].forEach((inst) => {
                try { inst.gl_refs?.gl?.getExtension('WEBGL_lose_context')?.loseContext(); } catch { /* déjà perdu */ }
            });
            g.container.element.remove();
            g.host.style.transition = 'none';   // la capture doit montrer le verre CSS tout de suite
            g.host.classList.remove('has-liquid');
            g.nested.forEach(({ el }) => el.classList.remove('has-liquid'));
        });
        glass.length = 0;
    };
    window.addEventListener('pageswap', release);
    window.addEventListener('pagehide', release);

    const upload = (instance) => {
        const refs = instance.gl_refs;
        if (!instance.webglInitialized || !refs?.gl || !refs.texture || instance.isNestedGlass) return;
        const gl = refs.gl;
        gl.bindTexture(gl.TEXTURE_2D, refs.texture);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, backdrop);
        gl.uniform2f(refs.textureSizeLoc, backdrop.width, backdrop.height);
        instance.render?.();
    };

    let frame = 0;
    api.refresh = () => {
        if (!mounted || frame) return;
        frame = requestAnimationFrame(() => {
            frame = 0;
            paint();
            glass.forEach((g) => {
                const r = g.host.getBoundingClientRect();
                const visible = r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < window.innerHeight;
                g.container.element.style.visibility = visible ? '' : 'hidden';
                if (!visible) return;
                if (Math.abs(r.width - g.w) > 0.5 || Math.abs(r.height - g.h) > 0.5) {
                    g.w = r.width; g.h = r.height;
                    g.container.updateSizeFromDOM();
                    g.nested.forEach(({ el, button }) => placeNested(g.host, el, button));
                }
                upload(g.container);
                // nested glass samples the parent's canvas on the next frame; its
                // texture is (re)allocated at the parent's current size first
                requestAnimationFrame(() => g.nested.forEach(({ button }) => {
                    const refs = button.gl_refs;
                    const parentCanvas = g.container.canvas;
                    if (!button.webglInitialized || !refs?.gl || !parentCanvas.width) return;
                    const gl = refs.gl;
                    gl.bindTexture(gl.TEXTURE_2D, refs.texture);
                    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, parentCanvas);
                    if (refs.textureSizeLoc) gl.uniform2f(refs.textureSizeLoc, parentCanvas.width, parentCanvas.height);
                    if (refs.containerSizeLoc) gl.uniform2f(refs.containerSizeLoc, parentCanvas.width, parentCanvas.height);
                    button.render?.();
                }));
            });
        });
    };

    api.setBackdrop = (fn) => {
        if (typeof fn === 'function') painter = fn;
        mount();
        api.refresh();
    };

    // pages without a custom painter use [data-glass-backdrop] images
    const start = () => setTimeout(() => { if (!mounted) api.setBackdrop(null); }, 0);
    if (document.readyState === 'complete') start();
    else window.addEventListener('load', start, { once: true });

    window.addEventListener('scroll', () => api.refresh(), { passive: true });
    window.addEventListener('resize', () => api.refresh());
    document.addEventListener('visibilitychange', () => { if (!document.hidden) api.refresh(); });
    // first frames: wait for the shaders, which are created asynchronously
    [120, 400, 900, 1800].forEach((t) => setTimeout(() => api.refresh(), t));
    setTimeout(() => requestAnimationFrame(reveal), 450);
})();
