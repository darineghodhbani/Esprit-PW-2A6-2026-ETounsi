# E-Tounsi: front-office redesign ("La Rue des Administrations")

## Context

E-Tounsi is a PHP 8 MVC app (no framework, vanilla JS, GSAP 3 already vendored). It brings 5 Tunisian public administrations into one citizen portal: CNAM, Transport, Recette des Finances, La Poste and Municipalité. The back end and features work. The front end does not hold up.

What I saw running it locally (`php -S 127.0.0.1:8081`, DB `etounsi` present):
- **Home** (`app/Views/frontoffice/home.php` + `assets/frontoffice/js/portal.js`) is one 1678×937 street image with 5 hotspots. A click scales that flat raster up to 6.5–10× and then crossfades to an interior. The zoom turns to mush, the "Préparation de la visite…" status stays on screen, the interior is cut off by a cream band, and nothing tells a story as you scroll.
- **Module page** (`module.php`) shows a dark box over a blurred interior, which disconnects it from the street.
- **Workspace pages** (Poste/CNAM/Finances/Transport, `layout.php` + module `menu.php`) look like generic templates. Example: the Bureaux page has a stray, misaligned second heading.
- The assets are good in spirit: a warm Tunisian street, consistent interiors, Manrope, Lora and Noto Sans Arabic, and per-module accent colours in `app/modules.php`.

**Goal:** a premium, scroll-driven walk down one administrative street. Each of the 5 buildings gets its own moment. Clicking one makes the camera pass through its doorway into the interior, with no cut, and that carries into the module page. The rest of the front office follows the same design system. **No functional change** is allowed.

User decisions: (1) **pinned horizontal walk** along the street, (2) **generate a new HD image set**, (3) **whole front office**, FR and AR/RTL.

---

## Hard rules (functionality freeze)

Never edit: `app/Controllers/*`, `app/Models/*`, `app/routes.php`, `index.php`, `config*.php`, `app/security.php`, `app/poste.php`, `app/GoogleSignIn.php`, `database/*`, back office.

In views, keep every `<form>` `action`/`method`, every `name=` attribute, the hidden `csrf` inputs, the PHP loops and conditionals, every `$erreurs`/`$old` echo, links and `href`s, and every class or `data-*` that `assets/frontoffice/js/validation.js` and `main.js` query. Audit those selectors first and list them in `docs/frontend-contract.md`.

Allowed: CSS, new or rewritten front JS (`portal.js`), wrapper markup and classes in views, new **presentation-only** keys in `app/modules.php` (asset paths and door coordinates; never remove existing keys), new `lang/*.php` strings for UI copy, and new images.

Safety net, step 0: `git init` plus a baseline commit (the folder is not a repo today). Then verify at the end with `git diff --stat -- app/Controllers app/Models app/routes.php index.php`, which must be empty.

---

## Direction

**World:** "Late-afternoon Tunis". Limestone, Sidi Bou Saïd blue shutters, zellige tile, brass and terracotta, low warm sun. Editorial and calm, not touristy. Type: Manrope (UI), Lora italic (display accents) and Noto Sans Arabic (RTL), all already self-hosted. Colour: warm stone surfaces, ink `#17283d`, Tunisian red `#c92039` used sparingly, and the existing 5 module accents.

Mode per surface (impeccable): home = **Experience/Persuade**; module entry = **Persuade**; workspace pages, forms and auth = **Operate** (restraint, scanability, the brand in the details).

### 1. Home: the street walk (`home.php`, `home.css`, rewrite `portal.js`)

- **Hero (0–100vh):** a wide establishing shot with the depth layers moving at their own rates as you scroll. Headline "Toute votre journée. *Un seul parcours.*" Short scroll cue.
- **Pinned walk (about 5 × 100vh of scroll):** GSAP ScrollTrigger pins the stage. Scroll moves the camera sideways along the street, with snap points at the 5 "stops". Layers: `sky` (0.15×), `medina-hills` (0.35×), `facade-row` (1×), `street+tram` (1.15×), `foreground` (1.4×: palms, lamps, bollards, passers-by).
- **At each stop:** the building takes the warm key light (the door glows and lamps light up). A caption card appears with an index (01/05), the FR and AR name, one line of description and **Entrer →**. A progress rail with 5 dots can be clicked to jump between stops, and also works by keyboard.
- **Ambient life, low-key:** the tram slides through once, there's a light flag ripple (CSS), and passers-by drift slowly in the foreground. Everything uses transforms only and pauses offscreen.
- **After the walk:** the existing `services-section` and `trust-section`, restyled. These are the accessible list fallback.

### 2. Going through the door (the centrepiece)

Sequence, about 1.8s, interruptible, Esc or "Retour à la rue" reverses it:
1. Scroll locks and the camera eases to centre the building (if it isn't at its stop already). Swap in the HD `facade-{id}` close-up (2560w) so the zoom stays crisp.
2. The door leaves (cut-out PNG layers) open with CSS 3D `rotateY` (0.5s).
3. The interior shows **inside an arch-shaped SVG mask** placed exactly on the doorway. The facade scales past the camera (1 → ~4) with a little blur and brightness for depth of field. At the same time the mask grows to fill the viewport and the interior counter-zooms 1.25 → 1. That counter-zoom is the "passing through" feeling.
4. The welcome line and CTA appear, then go to `index.php?page=module&id=…`, using a **cross-document View Transition** (`@view-transition { navigation: auto }`) with a shared `view-transition-name: interior-{id}` on the interior image. The module page opens on the same frame, so there's no cut. Browsers without support get a plain navigation.
- State machine: keep the current `street → loading → approaching → threshold → interior → handoff → returning` contract from `portal.js`, plus AbortController cancellation, and fix the stuck status bug.
- No-JS and modifier-click: the hotspots stay real `<a href>` links. **Reduced motion:** a 250ms crossfade only. **Mobile (≤700px):** the walk becomes a horizontal swipe with scroll-snap through facade cards (`gestures`/`mobile-native` rules). Entry uses the same mask but shorter (1.1s).

### 3. Module entry page (`module.php`, `module.css`)

The interior shown full-bleed and sharp, continuing from the transition. Glass caption panel at the bottom-left: icon, eyebrow, name in FR and AR, lead line, primary CTA, status badge. Services appear as numbered "counters" (guichets 01–04) with the module accent. "Retour à la rue" goes back to `home#stop-{id}` (the street restores to that stop).

### 4. Workspace and forms (`layout.php`, module `menu.php`, all `poste/`, `cnam/`, `finances/`, `transport/` views, `login`, `signup`, `profile`, `administrations`, `info`, `404`)

- A shared shell: a thin header band showing a slice of that building's interior with the accent, breadcrumb (Rue › Poste › Mes colis), sticky side guichet menu that turns into a top segmented bar on mobile.
- Components: fields with clear labels and error slots (keep the existing error markup), buttons, tables that become cards on mobile, status badges, a **colis lifecycle stepper** (En attente → Accepté → En transit → Livré, built from the existing status value), empty states, and receipt cards for Finances.
- Login/signup: split layout with a still frame of the street. The Google button and reCAPTCHA stay as they are.
- `administrations.php`: an "index of the street" with 5 facade thumbnails.
- Fix the duplicated or misaligned headings and spacing rhythm on every page. Use logical CSS properties throughout for RTL.

### 4b. Liquid Glass buttons and icons (user request)

Uses `liquid-glass-js` (dashersw, MIT, real WebGL2 refraction, blur, rim light, nested glass). The `container.js`, `button.js` and `glass.css` files plus `html2canvas.min.js` are **vendored** in `assets/frontoffice/lib/liquid-glass/` with LICENSE, so there's no CDN.
- **Real WebGL glass, where there's imagery behind it to refract (6–8 instances max):** the floating nav pill (a nested `Container` with the language and account glass `Button`s inside), the walk's progress-rail dock, each stop's **Entrer** CTA (one shared instance moved between stops), "Retour à la rue", and on the module page the caption panel as a parent `Container` with the CTA as a nested `Button`. Icon buttons (language globe, menu, logout, back-to-top) use the `circle` type.
- **Moving backgrounds:** html2canvas snapshots the page, so refraction would go stale while layers move. Capture only when the walk settles on a snap point (`ScrollTrigger` `onSnapComplete`) and when the door sequence ends. While moving, the glass falls back to its CSS layer, crossfaded.
- **Same look everywhere else** (workspace, forms, auth, which are Operate surfaces with dense UI): a CSS "glass" token set (`backdrop-filter: blur() saturate()`, inner rim highlight gradient, specular top edge, tint per module accent). Used on primary/secondary buttons and icon buttons, so the family is consistent without dozens of WebGL canvases.
- **Graceful degradation:** with no WebGL2, `prefers-reduced-motion` (warp/ripple off), `prefers-reduced-transparency` or ≤700px, everything uses the CSS glass. Text on glass keeps WCAG AA through higher `tintOpacity`, bold labels and a contrast check in the audit step.
- Real `<a>`/`<button>` elements stay in the DOM as the accessible, focusable control (glass canvas is `aria-hidden` decoration layered behind them), so links, forms and keyboard focus are unchanged.

### 5. CSS architecture

Keep the `tokens.css → base → components → layouts → pages/*` cascade. Rewrite tokens into a full scale: colour, space, radius, shadows, motion durations and easings (`--ease-camera: cubic-bezier(.65,0,.15,1)`), and z-layers. `impeccable document` produces `DESIGN.md` from the result.

---

## HD asset pipeline (new)

Folder `assets/frontoffice/img/street/v2/` and `img/interiors/v2/`, AVIF + WebP fallback, served through `<picture>`:

| Asset | Size | Notes |
|---|---|---|
| `sky`, `hills`, `facade-row`, `street`, `foreground` | 5120×1440 strip | the walk; transparent PNG→AVIF for top layers |
| `facade-{id}` ×5 | 2560×1440 | straight-on close-up, door centred; door-arch polygon recorded in `modules.php` as `door: [{u,v}…]` |
| `door-left/right-{id}` ×5 | cut-outs | for the opening animation |
| `interior-{id}` ×5 | 2560×1440 (+1280) | same camera height and vanishing point as the door, so the pass-through lines up |

How: generate with the connected image tool (Higgsfield `generate_image`, plus `upscale_image`/`remove_background`) from one locked style prompt (see prompts below). Then cut and encode locally with `uv run` Python (Pillow) and `/opt/homebrew/bin/ffmpeg` for AVIF. I'll show the cost estimate and ask before spending credits. Budget: hero LCP image under 250KB, total home JS under 120KB, interiors lazy-loaded on stop-hover/approach.

---

## Execution order and skills

0. `git init` + baseline commit; write `docs/frontend-contract.md` (protected selectors and names).
1. **impeccable `init`**: write PRODUCT.md (citizens, FR/AR, public-service trust, students' demo context).
2. **impeccable `critique`**: run on home, module and bureaux at their current state, and keep the result as the anti-reference.
3. **impeccable new-work (replacement world)**: lock the direction above and produce a comp of the street stop and entry for approval.
4. **Assets**: generate, cut, encode and place; record door coordinates.
5. **Build home street walk + door transition**: skills `choreograph` (stop sequence, entry choreography), `animate` + `apple-design` (interruptible camera, easing), `animation-performance` (transform/opacity only, layer budget, offscreen pause), `gestures` + `mobile-native` (mobile swipe walk).
6. **Module page + View Transition hand-off.**
6b. **Liquid Glass**: vendor the lib, build `assets/frontoffice/js/glass.js` (feature-detect, instance budget, snap-settled capture, CSS fallback), CSS glass tokens for buttons and icons.
7. **Workspace and forms**: impeccable `layout`, `typeset`, `harden` (RTL, long Arabic labels, empty and error states), `adapt` (mobile); `break-ui` on the colis and remboursement lists.
8. **Review**: `review-animations`, impeccable `audit` (a11y, perf, responsive), impeccable `polish`, then `impeccable document` → DESIGN.md.

(`design-taste-frontend` is not stacked with impeccable, per your CLAUDE.md.)

## Verification

- `php -S 127.0.0.1:8081 -t .` with `playwright-cli` screenshots at 1440, 1024, 768 and 375, in FR and AR, light conditions, plus a recording of the walk and of a door entry for each building.
- Functional pass with the seeded demo accounts from README on localhost: log in, declare / edit / delete a colis, suivi, CNAM dossier + bénéficiaire + remboursement, Finances déclarer/payer/reçus, Transport lignes/stations, logout. Every POST must still go through, with CSRF and validation errors showing.
- `git diff --stat` on the protected paths must be empty.
- Reduced-motion and no-JS: hotspots navigate normally. Keyboard: Tab across the stops, Enter to go in, Esc to come back out, visible focus.
- Perf: 60fps during the walk in a Chrome perf trace, LCP under 2.5s on a local throttled run, no layout shift from the pin.

---

## Prompts

### Master prompt (one shot)

> You are redesigning the **front office only** of E-Tounsi, a PHP 8 MVC portal (vanilla JS + GSAP 3 in `assets/frontoffice/lib/gsap`) for 5 Tunisian administrations: CNAM, Transport, Recette des Finances, La Poste, Municipalité (`app/modules.php`).
> **Functionality is frozen:** do not touch Controllers, Models, routes, index.php, config, security, database or back office. In views, keep every form action/method, every `name`, the csrf inputs, the PHP logic, error/old-value echoes, links, and every selector used by `validation.js`/`main.js`. Start with `git init` + a baseline commit and list protected selectors in `docs/frontend-contract.md`.
> **Experience:** the home page is a pinned, scroll-driven horizontal walk down one sunlit late-afternoon Tunis street (limestone, blue shutters, zellige, brass, terracotta). It has 5 parallax depth layers and 5 snap stops, one per administration, each with a lit doorway, an FR+AR caption card, a 01/05 index, and an "Entrer" CTA, plus a clickable progress rail. Clicking a building runs a ~1.8s interruptible camera move: centre it, swap to an HD facade, open the doors (3D rotateY), reveal the interior through an arch-shaped SVG mask fitted to the doorway, scale the facade past the camera while the mask fills the screen and the interior counter-zooms 1.25→1. Then hand off to `module&id=…` with a cross-document View Transition that shares the interior image. Esc reverses. Keep the existing state-machine contract in `portal.js` and fix the stuck loading status. Reduced motion means crossfade only. Mobile means a swipe walk with scroll-snap. No-JS keeps the plain links.
> **Rest of front office:** one design system (tokens rewritten; Manrope / Lora italic / Noto Sans Arabic; module accent colours) applied to module entry, workspace shell with guichet side menu, forms, tables-to-cards, colis lifecycle stepper, receipts, auth split layout, administrations index, info and 404. Full RTL with logical properties.
> **Assets:** generate a matching HD set (5120px layered street strip, 2560px facade close-ups with door cut-outs, 2560px interiors with eye-level vanishing point aligned to the door), encode AVIF+WebP. Ask before spending credits.
> **Liquid Glass:** Apple-style WebGL glass (vendored dashersw/liquid-glass-js + html2canvas) on the nav pill with nested language/account buttons, the progress-rail dock, the Entrer CTA, Retour, and the module caption panel with a nested CTA. Circle glass for icon buttons. Recapture only when snap settles. CSS backdrop-filter glass tokens for every other button and icon. Fallback without WebGL2, with reduced motion/transparency, or on mobile. Real <a>/<button> stay the focusable controls.
> **Skills:** impeccable, liquid-glass-js, (init → critique → new-work → layout/typeset/harden/adapt → audit → polish → document), choreograph, animate, apple-design, animation-performance, gestures, mobile-native, break-ui, review-animations, playwright-cli. Don't use design-taste-frontend alongside impeccable.
> **Done means:** screenshots at 1440/768/375 in FR and AR, a recording of every door entry, all citizen flows still working with the demo accounts, an empty diff on protected paths, 60fps walk, LCP under 2.5s, and DESIGN.md written.

### Step-by-step prompts (use one per session or phase)

1. **Safety net:** "Initialise git in this project and commit the current state as `baseline`. Then read `validation.js`, `main.js` and every front-office view and write `docs/frontend-contract.md` listing every form action, field `name`, csrf input, and every class or data-attribute JS depends on. Don't change any code."
2. **Context:** "/impeccable init: capture PRODUCT.md for E-Tounsi (Tunisian citizens, FR + AR/RTL, public-service trust, Esprit student project, 5 administrations)."
3. **Critique:** "/impeccable critique app/Views/frontoffice/home.php, module.php and poste/bureaux.php running at http://127.0.0.1:8081. Save the findings as the anti-reference."
4. **Direction:** "/impeccable: replace the visual world with 'Late-afternoon Tunis' (limestone, Sidi Bou Saïd blue, zellige, brass, terracotta, Manrope + Lora italic + Noto Sans Arabic, existing module accents). Make a comp of one street stop and the door-entry frame for my approval before building."
5. **Assets:** "Generate the HD asset set with one locked style: a 5120×1440 street strip split into sky / medina hills / facade row / street+tram / foreground, 5 straight-on 2560px facades (CNAM, Bureau de transport, Recette des Finances القباضة, La Poste, Municipalité) with door leaves cut out, and 5 matching 2560px interiors shot at eye level through the doorway. Show me the credit estimate first. Encode AVIF+WebP into `img/street/v2` and `img/interiors/v2`, and record the door-arch coordinates in `modules.php` as new keys only."
6. **Street walk:** "Using choreograph, animate, apple-design and animation-performance, rebuild the home portal as a GSAP ScrollTrigger pinned horizontal walk: 5 parallax layers, 5 snap stops with lit doorways, FR+AR caption cards, a 01/05 index, a clickable and keyboard-accessible progress rail, and ambient tram/flag/passers-by that pause offscreen. Transform and opacity only."
7. **Door transition:** "Build the door entry in portal.js, keeping the existing state machine and AbortController: centre → HD facade swap → doors open in 3D → interior revealed through an arch SVG mask on the doorway → facade scales past the camera while the interior counter-zooms → cross-document View Transition into module.php with a shared `view-transition-name`. Esc/Retour reverses. Reduced motion means crossfade. Fix the stuck loading status."
8. **Mobile:** "Using gestures and mobile-native, make the walk a scroll-snap swipe on ≤700px with the same entry at 1.1s. Check the notch, 100svh and tap states."
9. **Module page:** "Redesign module.php as the continuation of the interior: full-bleed sharp interior, glass caption panel, numbered guichet service cards in the module accent, 'Retour à la rue' back to `home#stop-{id}`."
10. **Workspace:** "/impeccable layout + typeset on layout.php, the 4 module menus and every poste/cnam/finances/transport view: a shared workspace shell, a guichet side menu that becomes a segmented bar on mobile, forms, tables-to-cards, a colis lifecycle stepper from the existing status, and receipt cards. Keep every name, action, csrf and validation selector listed in frontend-contract.md."
11. **Auth and info:** "Restyle login, signup, profile, administrations, info and 404 in the same system. Keep the Google button and reCAPTCHA untouched."
12. **Harden:** "/impeccable harden + adapt across the front office: RTL logical properties, long Arabic labels, empty, error and loading states. Then /break-ui on mes-colis and mes-remboursements."
13. **Review:** "/review-animations on portal.js and home.css, then /impeccable audit and /impeccable polish. Verify with playwright-cli at 1440/768/375 in FR and AR, record every door entry, run all citizen flows with the demo accounts, and confirm `git diff --stat` on Controllers/Models/routes/index.php is empty."
13b. **Liquid Glass:** "Using liquid-glass-js, vendor the library and html2canvas into assets/frontoffice/lib/liquid-glass, then add glass.js: WebGL glass on the nav pill (nested language/account buttons), progress rail, Entrer CTA, Retour and the module caption panel (nested CTA), with circle glass for icon buttons. Capture on snap-settle only. Add a CSS glass token set for all other buttons and icons, with fallback for no WebGL2, reduced motion/transparency and mobile. Keep the real a/button elements focusable and check AA contrast."
14. **Document:** "/impeccable document: write DESIGN.md from the shipped front office."
