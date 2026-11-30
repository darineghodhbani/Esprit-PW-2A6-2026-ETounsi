/*
 * E-Tounsi — the moving light behind the glass.
 * A ShaderGradient-style animated gradient ("water plane" look: domain-warped
 * noise, soft 3D shading, film grain) in plain WebGL, so it needs no React,
 * no three.js and no build step. One fixed canvas per page, under everything.
 * - Rendered at half resolution (the gradient is soft) and capped at 30 fps.
 * - Sleeps while the street fills the screen, while the tab is hidden, and
 *   when nothing is visible behind the content.
 * - Reduced motion: a single still frame. No WebGL: the CSS light stays.
 */
(() => {
    'use strict';

    if (window.matchMedia('(prefers-reduced-transparency: reduce)').matches) return;
    if ((navigator.hardwareConcurrency ?? 4) <= 2) return;
    // the module page sits on its full-screen interior: there, the light lives
    // inside the services sheet only, tinted with the administration's colour
    const host = document.body?.classList.contains('page-module') ? document.querySelector('.module-page') : null;
    if (document.body?.classList.contains('page-module') && !host) return;

    const canvas = document.createElement('canvas');
    canvas.className = host ? 'ambient-gradient ambient-gradient--local' : 'ambient-gradient';
    canvas.setAttribute('aria-hidden', 'true');
    const gl = canvas.getContext('webgl', { antialias: false, alpha: false, depth: false, powerPreference: 'low-power' });
    if (!gl) return;

    const vert = `
attribute vec2 a;
void main() { gl_Position = vec4(a, 0.0, 1.0); }`;

    const frag = `
precision mediump float;
uniform vec2 uRes;
uniform float uTime;
uniform vec3 uAccent;
uniform float uAccentMix;

float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }
float noise(vec2 p) {
    vec2 i = floor(p), f = fract(p);
    vec2 u = f * f * (3.0 - 2.0 * f);
    return mix(mix(hash(i), hash(i + vec2(1.0, 0.0)), u.x),
               mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), u.x), u.y);
}
float fbm(vec2 p) {
    float v = 0.0, a = 0.5;
    for (int i = 0; i < 4; i++) { v += a * noise(p); p = p * 2.03 + 3.1; a *= 0.5; }
    return v;
}

void main() {
    vec2 uv = gl_FragCoord.xy / uRes;
    vec2 p = uv * vec2(uRes.x / uRes.y, 1.0) * 0.95;
    float s = uTime * 0.035;

    // domain warping: slow folds of light, like a lit water plane
    vec2 q = vec2(fbm(p + vec2(0.0, s)), fbm(p + vec2(5.2, 1.3) - s));
    vec2 w = vec2(fbm(p + 2.0 * q + vec2(1.7, 9.2) + s * 1.3),
                  fbm(p + 2.0 * q + vec2(8.3, 2.8) - s * 0.8));
    float f = fbm(p + 2.2 * w);

    // late-afternoon Tunis: cream, sand, terracotta, sky, olive
    vec3 cream = vec3(0.973, 0.941, 0.898);
    vec3 sand  = vec3(0.941, 0.851, 0.737);
    vec3 terra = vec3(0.918, 0.722, 0.635);
    vec3 sky   = vec3(0.729, 0.812, 0.890);
    vec3 olive = vec3(0.835, 0.859, 0.733);

    vec3 col = mix(cream, sand, smoothstep(0.28, 0.70, f));
    col = mix(col, terra, smoothstep(0.42, 0.80, w.x) * 0.88);
    col = mix(col, sky,   smoothstep(0.42, 0.78, q.y) * 0.80);
    col = mix(col, olive, smoothstep(0.50, 0.86, w.y) * 0.55);
    // the administration's own colour, folded into the light (module page only)
    col = mix(col, uAccent, smoothstep(0.38, 0.82, w.x * 0.6 + q.y * 0.5) * uAccentMix);

    // soft 3D shading from the slope of the field
    float lit = fbm(p + 2.2 * w + vec2(0.02, 0.02)) - f;
    col += lit * 2.0;
    col = mix(col, cream, 0.06);

    // film grain
    col += (hash(gl_FragCoord.xy + fract(uTime) * 61.0) - 0.5) * 0.022;
    gl_FragColor = vec4(col, 1.0);
}`;

    const shader = (type, src) => {
        const s = gl.createShader(type);
        gl.shaderSource(s, src);
        gl.compileShader(s);
        return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
    };
    const vs = shader(gl.VERTEX_SHADER, vert);
    const fs = shader(gl.FRAGMENT_SHADER, frag);
    if (!vs || !fs) return;
    const prog = gl.createProgram();
    gl.attachShader(prog, vs);
    gl.attachShader(prog, fs);
    gl.linkProgram(prog);
    if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return;
    gl.useProgram(prog);

    const buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    const loc = gl.getAttribLocation(prog, 'a');
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    const uRes = gl.getUniformLocation(prog, 'uRes');
    const uTime = gl.getUniformLocation(prog, 'uTime');
    const accent = (() => {
        const raw = host ? getComputedStyle(host).getPropertyValue('--module-accent').trim() : '';
        const m = /^#?([0-9a-f]{6})$/i.exec(raw);
        if (!m) return [0.79, 0.13, 0.22];
        const n = parseInt(m[1], 16);
        return [((n >> 16) & 255) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255];
    })();
    gl.uniform3f(gl.getUniformLocation(prog, 'uAccent'), accent[0], accent[1], accent[2]);
    gl.uniform1f(gl.getUniformLocation(prog, 'uAccentMix'), host ? 0.6 : 0);

    const SCALE = 0.5;
    const resize = () => {
        const box = host ? host.getBoundingClientRect() : null;
        const w = Math.max(1, Math.round((box ? box.width : window.innerWidth) * SCALE));
        const h = Math.max(1, Math.round((box ? box.height : window.innerHeight) * SCALE));
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
            gl.viewport(0, 0, w, h);
        }
        gl.uniform2f(uRes, w, h);
    };

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const seed = 40 + Math.random() * 200;   // a different light each visit
    let clock = 0;
    let last = 0;
    let raf = 0;
    let shown = false;

    const draw = () => {
        gl.uniform1f(uTime, seed + clock);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        if (!shown) {
            shown = true;
            canvas.classList.add('is-ready');
        }
    };

    // the street covers the whole screen: nothing to show behind it
    let offscreen = false;
    const hidden = () => document.hidden || offscreen ||
        (document.body.classList.contains('in-street') && !document.documentElement.classList.contains('scene-locked'));

    const loop = (now) => {
        raf = requestAnimationFrame(loop);
        if (!last) { last = now; if (!hidden()) draw(); return; }
        const dt = now - last;
        if (dt < 32) return;            // ~30 fps is plenty for slow light
        last = now;
        if (hidden()) return;
        clock += Math.min(dt, 100) / 1000;
        draw();
    };

    const start = () => {
        cancelAnimationFrame(raf);
        resize();
        if (reduced.matches) { draw(); return; }
        last = 0;
        raf = requestAnimationFrame(loop);
    };

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => { resize(); draw(); }, 120);
    });
    reduced.addEventListener?.('change', start);
    canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); cancelAnimationFrame(raf); canvas.remove(); });

    const mount = () => {
        if (host) {
            host.prepend(canvas);
            // sleep while the sheet is off screen, follow its size
            new IntersectionObserver(([entry]) => { offscreen = !entry.isIntersecting; }).observe(host);
            new ResizeObserver(() => { resize(); draw(); }).observe(host);
        } else {
            document.body.prepend(canvas);
        }
        start();
    };
    if (document.body) mount();
    else document.addEventListener('DOMContentLoaded', mount, { once: true });
})();
