// Site Digiverse — interactions. Chaque bloc vérifie que ses éléments existent :
// le même fichier sert l'accueil, les pages solution, le blog et les pages légales.

const i18n = Object.assign({
    openMenu: 'Ouvrir le menu',
    closeMenu: 'Fermer le menu',
    nameRequired: 'Le nom est requis.',
    emailRequired: "L'email est requis.",
    emailInvalid: 'Adresse email invalide.',
    subjectRequired: 'Veuillez choisir un sujet.',
    messageRequired: 'Le message est requis.',
    messageTooShort: 'Message trop court (min. 10 caractères).',
    companyRequired: "Le nom de l'entreprise est requis.",
}, window.digiverseI18n || {});

const isRtl = document.documentElement.dir === 'rtl';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

// ── Navbar, retour en haut, parcours du colis : un seul écouteur de défilement ──
const navbar = document.getElementById('navbar');
const backToTop = document.getElementById('back-to-top');
backToTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
const journey = document.getElementById('journey');
const steps = journey ? [...journey.querySelectorAll('.step')] : [];
const screens = [...document.querySelectorAll('.step-screen')];
const track = journey?.querySelector('.route-track');
let activeStep = -1;

function updateJourney() {
    // Le tracé va du centre du premier repère au centre du dernier.
    const nodes = journey.querySelectorAll('.step-node');
    const rect = journey.getBoundingClientRect();
    const first = nodes[0].getBoundingClientRect();
    const lastNode = nodes[nodes.length - 1].getBoundingClientRect();
    const top = first.top + first.height / 2;
    const span = lastNode.top + lastNode.height / 2 - top;
    track.style.top = `${top - rect.top}px`;
    track.style.height = `${span}px`;
    const anchor = window.innerHeight * 0.55;
    const progress = Math.min(1, Math.max(0, (anchor - top) / span));
    journey.style.setProperty('--progress', progress.toFixed(4));

    // Étape active : la dernière dont le haut a franchi la ligne de lecture.
    let current = 0;
    steps.forEach((step, i) => { if (step.getBoundingClientRect().top < anchor) current = i; });
    if (current !== activeStep) {
        activeStep = current;
        steps.forEach((s, i) => s.classList.toggle('is-active', i === current));
        screens.forEach((s) => s.classList.toggle('is-active', +s.dataset.screen === current));
    }
}

let ticking = false;
function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
        navbar?.classList.toggle('is-scrolled', window.scrollY > 40);
        backToTop?.classList.toggle('visible', window.scrollY > 600);
        if (journey) updateJourney();
        ticking = false;
    });
}
window.addEventListener('scroll', onScroll, { passive: true });
window.addEventListener('resize', onScroll, { passive: true });
onScroll();

// ── Menu mobile ──
const mobileMenuBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
if (mobileMenuBtn && mobileMenu) {
    const setMenu = (open) => {
        mobileMenu.classList.toggle('hidden', !open);
        mobileMenuBtn.setAttribute('aria-expanded', String(open));
        mobileMenuBtn.setAttribute('aria-label', open ? i18n.closeMenu : i18n.openMenu);
        mobileMenuBtn.querySelector('.menu-open')?.classList.toggle('hidden', open);
        mobileMenuBtn.querySelector('.menu-close')?.classList.toggle('hidden', !open);
    };
    mobileMenuBtn.addEventListener('click', () => setMenu(mobileMenu.classList.contains('hidden')));
    mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !mobileMenu.classList.contains('hidden')) {
            setMenu(false);
            mobileMenuBtn.focus();
        }
    });
}

// ── Sous-menu de la barre (desktop) : clic / clavier en plus du survol ──
document.querySelectorAll('[data-nav-group]').forEach((group) => {
    const btn = group.querySelector('button');
    const setOpen = (open) => {
        group.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', String(open));
    };
    btn.addEventListener('click', () => setOpen(!group.classList.contains('is-open')));
    group.addEventListener('mouseenter', () => btn.setAttribute('aria-expanded', 'true'));
    group.addEventListener('mouseleave', () => setOpen(false));
    group.addEventListener('focusout', (e) => { if (!group.contains(e.relatedTarget)) setOpen(false); });
    group.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => { setOpen(false); a.blur(); }));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && group.classList.contains('is-open')) { setOpen(false); btn.focus(); }
    });
    document.addEventListener('click', (e) => { if (!group.contains(e.target)) setOpen(false); });
});

// ── Ancres : défilement doux, compensé par la barre fixe, focus déplacé pour le clavier ──
document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener('click', (e) => {
        const href = anchor.getAttribute('href');
        if (!href || href === '#') return;
        const target = document.querySelector(href);
        if (!target) return;
        e.preventDefault();
        // On mesure la barre visible (.nav-shell) et non #navbar : celui-ci contient le menu
        // mobile, qui garde sa hauteur même replié (display:block + visibility:hidden).
        const shell = navbar?.querySelector('.nav-shell');
        const offset = shell ? shell.getBoundingClientRect().bottom + 8 : 0;
        const top = target.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
        history.replaceState(null, '', href);
        if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
        target.focus({ preventScroll: true });
    });
});

// ── Lien actif dans la navigation (scroll spy) ──
const spyLinks = [...document.querySelectorAll('[data-spy]')];
if (spyLinks.length) {
    const inView = new Set();
    const spyObserver = new IntersectionObserver((entries) => {
        entries.forEach((e) => (e.isIntersecting ? inView.add(e.target.id) : inView.delete(e.target.id)));
        const current = spyLinks.map((l) => l.dataset.spy.slice(1)).find((id) => inView.has(id));
        spyLinks.forEach((l) => {
            if (current && l.dataset.spy === '#' + current) l.setAttribute('aria-current', 'true');
            else l.removeAttribute('aria-current');
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    spyLinks.forEach((l) => {
        const section = document.querySelector(l.dataset.spy);
        if (section) spyObserver.observe(section);
    });
}

// ── Apparitions au défilement ──
const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('visible');
        entry.target.querySelectorAll('.draw-path').forEach((p) => p.classList.add('visible'));
        revealObserver.unobserve(entry.target);
    });
}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal, .fade-up').forEach((el) => revealObserver.observe(el));
// Tracés SVG hors d'un bloc .reveal (carte du hero, signature)
document.querySelectorAll('.draw-path').forEach((p) => {
    if (!p.closest('.reveal')) revealObserver.observe(p);
});
// Les apparitions sont en place : le filet de sécurité du <head> n'a plus à réafficher le contenu.
window.digiverseReady = true;

// ── Compteurs ──
// Chiffres latins quelle que soit la langue (cohérent avec les prix et le reste de la page).
const fmt = new Intl.NumberFormat(`${document.documentElement.lang || 'fr'}-u-nu-latn`);
const countObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        countObserver.unobserve(entry.target);
        const el = entry.target;
        const end = +el.dataset.count;
        // data-plain : pas de séparateur de milliers (une année, par exemple).
        const format = 'plain' in el.dataset ? String : (n) => fmt.format(n);
        if (reducedMotion.matches) { el.textContent = format(end); return; }
        const start = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - start) / 1600);
            el.textContent = format(Math.round(end * (1 - Math.pow(1 - t, 3))));
            if (t < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
}, { threshold: 0.6 });
document.querySelectorAll('[data-count]').forEach((el) => countObserver.observe(el));

// ── Inclinaison 3D au survol (souris uniquement) ──
if (finePointer.matches && !reducedMotion.matches) {
    document.querySelectorAll('[data-tilt]').forEach((card) => {
        const base = getComputedStyle(card).rotate;
        card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5;
            const y = (e.clientY - r.top) / r.height - 0.5;
            card.style.transform = `perspective(900px) rotateX(${(-y * 10).toFixed(2)}deg) rotateY(${(x * 12).toFixed(2)}deg)`;
            card.style.rotate = '0deg';
        });
        card.addEventListener('pointerleave', () => { card.style.transform = ''; card.style.rotate = base; });
    });
}

// ── Écosystème : onglets accessibles (flèches, Début, Fin) ──
const ecoTabs = [...document.querySelectorAll('#eco-tabs [role="tab"]')];
if (ecoTabs.length) {
    const panels = ecoTabs.map((t) => document.getElementById(t.getAttribute('aria-controls')));
    const select = (index, focus = true) => {
        ecoTabs.forEach((t, i) => {
            const on = i === index;
            t.setAttribute('aria-selected', String(on));
            t.tabIndex = on ? 0 : -1;
            panels[i].hidden = !on;
            panels[i].classList.remove('mt-6');
        });
        if (focus) ecoTabs[index].focus();
        if (window.innerWidth < 1024) ecoTabs[index].scrollIntoView({ block: 'nearest', inline: 'center', behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    };
    ecoTabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(i, false));
        tab.addEventListener('keydown', (e) => {
            const prev = ['ArrowUp', isRtl ? 'ArrowRight' : 'ArrowLeft'];
            const next = ['ArrowDown', isRtl ? 'ArrowLeft' : 'ArrowRight'];
            let to = null;
            if (next.includes(e.key)) to = (i + 1) % ecoTabs.length;
            else if (prev.includes(e.key)) to = (i - 1 + ecoTabs.length) % ecoTabs.length;
            else if (e.key === 'Home') to = 0;
            else if (e.key === 'End') to = ecoTabs.length - 1;
            if (to !== null) { e.preventDefault(); select(to); }
        });
    });
    // Sans JavaScript, tous les panneaux restent affichés les uns sous les autres.
    panels.forEach((p, i) => { p.hidden = i !== 0; p.classList.remove('mt-6'); });
}

// ── Bouton « Demander une démo » fixe (mobile) ──
const mobileCta = document.getElementById('mobile-cta');
if (mobileCta) {
    const onScreen = new Set();
    const update = () => {
        const show = onScreen.size === 0 && window.scrollY > 300;
        mobileCta.classList.toggle('is-visible', show);
        mobileCta.toggleAttribute('inert', !show);
        document.body.classList.toggle('has-mobile-cta', show);
    };
    const ctaObserver = new IntersectionObserver((entries) => {
        entries.forEach((e) => (e.isIntersecting ? onScreen.add(e.target) : onScreen.delete(e.target)));
        update();
    });
    ['hero', 'demo', 'contact'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) ctaObserver.observe(el);
    });
    window.addEventListener('scroll', update, { passive: true });
}

// ── Listes repliées sur mobile (fonctionnalités, trésorerie, plateforme) ──
// Bouton [data-collapse-toggle][aria-controls] ; les éléments .collapse-extra de la liste ciblée
// sont masqués sous 640 px. Sans JavaScript, le bouton reste caché et tout est affiché.
document.querySelectorAll('[data-collapse-toggle]').forEach((toggle) => {
    const list = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!list) return;
    list.classList.add('is-collapsed');
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const expanded = list.classList.toggle('is-collapsed') === false;
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.querySelector('span').textContent = expanded ? toggle.dataset.labelLess : toggle.dataset.labelMore;
        if (expanded) {
            // Les éléments révélés n'ont pas encore été vus par l'observateur d'apparition.
            list.querySelectorAll('.collapse-extra').forEach((c) => c.classList.add('visible'));
        } else {
            list.scrollIntoView({ block: 'start' });
        }
    });
});

// ── Validation des formulaires (démo + contact) ──
// Erreurs reliées aux champs (aria-invalid / aria-describedby) et focus sur la
// première erreur, pour les lecteurs d'écran comme pour le clavier.
const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function showError(field, msg) {
    const id = field.id + '-error';
    let err = document.getElementById(id);
    if (!err) {
        err = document.createElement('p');
        err.id = id;
        err.className = 'field-error';
        field.parentElement.appendChild(err);
    }
    err.textContent = msg;
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', id);
}

function clearError(field) {
    if (field.getAttribute('aria-invalid') !== 'true') return;
    document.getElementById(field.id + '-error')?.remove();
    field.removeAttribute('aria-invalid');
    field.removeAttribute('aria-describedby');
}

function focusFirstError(form) {
    const first = form.querySelector('[aria-invalid="true"]');
    if (!first) return;
    first.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'center' });
    first.focus({ preventScroll: true });
}

/** rules : [[idDuChamp, (valeur) => messageOuNull], …] */
function setupForm(form, rules) {
    if (!form) return;
    form.querySelectorAll('input, select, textarea').forEach((field) => {
        field.addEventListener('input', () => clearError(field));
        field.addEventListener('change', () => clearError(field));
    });
    form.addEventListener('submit', (e) => {
        let valid = true;
        rules.forEach(([id, check]) => {
            const field = document.getElementById(id);
            const msg = field && check(field.value.trim());
            if (msg) { showError(field, msg); valid = false; }
        });
        if (!valid) { e.preventDefault(); focusFirstError(form); }
    });
    // Erreurs renvoyées par le serveur : focus sur le premier champ concerné.
    focusFirstError(form);
}

const required = (msg) => (v) => (v ? null : msg);
const emailRule = (v) => (!v ? i18n.emailRequired : EMAIL_RE.test(v) ? null : i18n.emailInvalid);

setupForm(document.querySelector('form[action*="contact"]'), [
    ['contact_name', required(i18n.nameRequired)],
    ['contact_email', emailRule],
    ['contact_subject', required(i18n.subjectRequired)],
    ['contact_message', (v) => (!v ? i18n.messageRequired : v.length < 10 ? i18n.messageTooShort : null)],
]);
setupForm(document.querySelector('form[action*="demo-request"]'), [
    ['name', required(i18n.nameRequired)],
    ['email', emailRule],
    ['company', required(i18n.companyRequired)],
]);

// ── Liens « démo » liés à un produit : présélectionnent le produit dans le formulaire ──
document.querySelectorAll('a[data-product]').forEach((link) => {
    link.addEventListener('click', () => {
        const select = document.getElementById('product');
        if (select && [...select.options].some((o) => o.value === link.dataset.product)) {
            select.value = link.dataset.product;
        }
    });
});

// ── Hero 3D : chargé uniquement si l'appareil s'y prête ──
// Sinon (mobile, mouvement réduit, économie de données, peu de mémoire, pas de WebGL),
// la carte SVG du réseau reste affichée.
(function loadHero3D() {
    const canvas = document.getElementById('hero-canvas');
    if (!canvas) return;
    const conn = navigator.connection;
    const lowMemory = navigator.deviceMemory !== undefined && navigator.deviceMemory < 4;
    const smallScreen = window.matchMedia('(max-width: 767px)').matches;
    if (reducedMotion.matches || conn?.saveData || lowMemory || smallScreen) return;
    try {
        const probe = document.createElement('canvas');
        if (!(probe.getContext('webgl2') || probe.getContext('webgl'))) return;
    } catch { return; }

    const start = () => import('./hero3d.js')
        .then(({ mountHero3D }) => mountHero3D(canvas))
        .catch(() => { /* la carte SVG reste en place */ });
    // Après le premier affichage, pour ne pas retarder le contenu principal.
    if ('requestIdleCallback' in window) requestIdleCallback(start, { timeout: 2000 });
    else setTimeout(start, 600);
})();

// ── Candidats : catégories, carrousels (défilement auto) et fiche « un par un » ──
(() => {
    const section = document.querySelector('[data-candidates]');
    if (!section) return;
    const AUTOPLAY_MS = 4500; // durée de mise en avant de chaque carte
    const dir = isRtl ? -1 : 1;
    const is3d = () => section.classList.contains('is-3d');

    // Catégories : onglets accessibles, entrée animée des cartes, halo à la couleur de la catégorie.
    const tabs = [...section.querySelectorAll('[data-cand-tab]')];
    const decks = [...section.querySelectorAll('[data-cand-deck]')];
    const enter = (deck) => {
        deck.removeAttribute('data-entering');
        void deck.offsetWidth; // relance l'animation
        deck.setAttribute('data-entering', '');
        setTimeout(() => deck.removeAttribute('data-entering'), 1600);
    };
    const showDeck = (index, focus = false) => {
        decks.forEach((deck, i) => { deck.hidden = i !== index; });
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
        });
        section.style.setProperty('--cat-active', getComputedStyle(decks[index]).getPropertyValue('--cat'));
        if (focus) tabs[index].focus();
        enter(decks[index]);
        carousels.forEach((c) => c.refresh());
    };
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => showDeck(i));
        tab.addEventListener('keydown', (e) => {
            const step = { ArrowRight: dir, ArrowLeft: -dir, Home: -Infinity, End: Infinity }[e.key];
            if (step === undefined) return;
            e.preventDefault();
            const next = step === -Infinity ? 0 : step === Infinity ? tabs.length - 1 : (i + step + tabs.length) % tabs.length;
            showDeck(next, true);
        });
    });

    // Première entrée : quand la rubrique arrive à l'écran.
    new IntersectionObserver((entries, obs) => {
        if (!entries[0].isIntersecting) return;
        enter(decks.find((d) => !d.hidden) ?? decks[0]);
        obs.disconnect();
    }, { threshold: 0.15 }).observe(section);

    // Carrousels : défilement carte par carte. La carte « active » s'agrandit pendant
    // AUTOPLAY_MS (minuteur dans la carte), puis la suivante prend le relais.
    const carousels = [...section.querySelectorAll('[data-cand-list]')].map((list) => {
        const track = list.querySelector('[data-cand-track]');
        const slides = [...track.querySelectorAll('.cand-slide')];
        const prev = list.querySelector('[data-cand-prev]');
        const next = list.querySelector('[data-cand-next]');
        const play = list.querySelector('[data-cand-play]');
        const dots = list.querySelector('[data-cand-dots]'); // absent des longues listes (compteur)
        const count = list.querySelector('[data-cand-count]');
        let playing = !reducedMotion.matches;
        let hovered = false, visible = false, start = performance.now(), elapsed = 0, active = 0, raf = 0;

        // Points : un vrai bouton par candidat (clavier, lecteur d'écran), libellé avec son numéro d'ordre.
        dots?.replaceChildren(...slides.map((slide) => Object.assign(document.createElement('button'), {
            type: 'button', className: 'cand-dot',
            ariaLabel: dots.dataset.dotLabel.replace(':n', slide.querySelector('.cand-number')?.textContent.trim() ?? ''),
        })));

        // Carrousel 3D : chaque carte occupe un angle de l'anneau ; l'anneau tourne par le plus
        // court chemin (« turn » continu : de la dernière à la première, il avance d'un cran
        // au lieu de faire un tour complet à l'envers).
        let turn = 0, prevActive = 0;
        const layout3d = () => {
            const n = slides.length;
            const step = 360 / n;
            const width = slides[0].offsetWidth || 220;
            const radius = n < 2 ? 0 : Math.max(width * 0.95, (width / 2 + 28) / Math.tan(Math.PI / n));
            let delta = active - prevActive;
            if (delta > n / 2) delta -= n;
            if (delta < -n / 2) delta += n;
            turn += delta;
            prevActive = active;
            track.style.setProperty('--r', `${radius}px`);
            track.style.setProperty('--rot', `${-turn * step * dir}deg`);
            slides.forEach((slide, i) => {
                const d = Math.min(Math.abs(i - active), n - Math.abs(i - active)); // distance sur l'anneau
                slide.style.setProperty('--a', `${i * step * dir}deg`);
                // Un seul candidat visible, celui de face : les autres restent sur l'anneau (rotation,
                // glissement) mais s'effacent.
                slide.style.setProperty('--o', d ? '0' : '1');
                slide.style.setProperty('--b', String(Math.max(0.45, 1 - d * 0.14)));
                slide.style.setProperty('--s', d ? '0.6' : '1');
                // Au clavier, seule la carte de face est atteignable (les flèches font tourner l'anneau).
                slide.querySelector('.cand-card').tabIndex = d ? -1 : 0;
            });
            // Si le focus était sur une carte, il suit la carte qui vient de face.
            if (track.contains(document.activeElement) && document.activeElement !== track) {
                slides[active].querySelector('.cand-card').focus({ preventScroll: true });
            }
        };
        // Recale « turn » sur la carte active (turn ≡ active, modulo n) par le plus court chemin :
        // indispensable en entrant en 3D, quand la carte active a changé en mode défilement.
        const align3d = () => {
            const n = slides.length;
            let diff = (((active - turn) % n) + n) % n;
            if (diff > n / 2) diff -= n;
            turn += diff;
            prevActive = active;
        };
        const clear3d = () => {
            ['--r', '--rot'].forEach((k) => track.style.removeProperty(k));
            slides.forEach((slide) => {
                ['--a', '--o', '--b', '--s'].forEach((k) => slide.style.removeProperty(k));
                slide.querySelector('.cand-card').removeAttribute('tabindex');
            });
            // L'anneau doit toujours rester calé sur la carte active (turn ≡ active, modulo n).
            turn = active; prevActive = active;
        };
        // En 3D, cliquer une carte de côté la fait venir de face ; seule la carte de face ouvre la fiche.
        // Après un glissement, le « clic » que la souris envoie aussitôt est ignoré — pendant un
        // court instant seulement : au doigt, aucun clic ne suit un glissement, et un écouteur
        // « une fois » restait armé et avalait le toucher suivant.
        let suppressClickUntil = 0;
        track.addEventListener('click', (e) => {
            if (!is3d()) return;
            if (performance.now() < suppressClickUntil) { e.preventDefault(); e.stopPropagation(); return; }
            const slide = e.target.closest('.cand-slide');
            if (slide && !slide.classList.contains('is-active')) {
                e.preventDefault(); e.stopPropagation();
                setActive(slides.indexOf(slide));
            }
        }, true);
        // Glisser au doigt ou à la souris pour tourner l'anneau.
        let swipeX = null;
        track.addEventListener('pointerdown', (e) => { if (is3d()) swipeX = e.clientX; });
        track.addEventListener('pointerup', (e) => {
            if (swipeX === null) return;
            const dx = e.clientX - swipeX;
            swipeX = null;
            if (Math.abs(dx) > 40) {
                setActive(active + (dx < 0 ? 1 : -1) * dir);
                suppressClickUntil = performance.now() + 350;
            }
        });
        track.addEventListener('pointercancel', () => { swipeX = null; });

        // Amène la carte entière dans la piste (décalages physiques : valable en LTR comme en RTL).
        const reveal = (slide, instant = false) => {
            // Positions de mise en page : getBoundingClientRect serait faussé par les cartes en cours d'animation.
            const left = slide.offsetLeft - track.offsetLeft - track.scrollLeft;
            const right = left + slide.offsetWidth;
            const pad = 16;
            let delta = 0;
            if (right > track.clientWidth - pad) delta = right - track.clientWidth + pad;
            else if (left < pad) delta = left - pad;
            if (delta) track.scrollBy({ left: delta, behavior: instant || reducedMotion.matches ? 'instant' : 'smooth' });
        };
        const setActive = (index, scroll = true, instant = false) => {
            active = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                slide.classList.toggle('is-active', i === active);
                slide.querySelector('[data-cand-timer]').style.width = '0%';
            });
            if (dots) [...dots.children].forEach((d, i) => d.setAttribute('aria-current', String(i === active)));
            if (count) count.textContent = `${active + 1} / ${slides.length}`;
            elapsed = 0;
            start = performance.now();
            if (is3d()) layout3d(); else if (scroll) reveal(slides[active], instant);
        };
        const setPlaying = (on) => {
            playing = on;
            play.setAttribute('aria-pressed', String(on));
            play.querySelector('[data-icon-pause]').toggleAttribute('hidden', !on);
            play.querySelector('[data-icon-play]').toggleAttribute('hidden', on);
            track.classList.toggle('is-spotlight', on);
            start = performance.now() - elapsed;
        };
        // La boucle d'animation ne tourne que tant que la liste est à l'écran (économie de batterie).
        const loop = () => { if (!raf && visible) { start = performance.now() - elapsed; raf = requestAnimationFrame(tick); } };
        const tick = (now) => {
            if (!visible) { raf = 0; return; }
            raf = requestAnimationFrame(tick);
            const running = playing && visible && !hovered && !list.closest('[hidden]') && slides.length > 1
                && !document.querySelector('[data-cand-dialog][open]');
            if (!running) { start = now - elapsed; return; }
            elapsed = now - start;
            const t = Math.min(1, elapsed / AUTOPLAY_MS);
            slides[active].querySelector('[data-cand-timer]').style.width = `${t * 100}%`;
            if (t >= 1) setActive(active + 1);
        };

        prev.addEventListener('click', () => setActive(active - 1));
        next.addEventListener('click', () => setActive(active + 1));
        play.addEventListener('click', () => setPlaying(!playing));
        track.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') { e.preventDefault(); setActive(active + dir); }
            if (e.key === 'ArrowLeft') { e.preventDefault(); setActive(active - dir); }
        });
        dots?.addEventListener('click', (e) => { const i = [...dots.children].indexOf(e.target.closest('.cand-dot')); if (i >= 0) setActive(i); });
        // Recherche (longues listes) : la frappe amène le premier candidat trouvé, Entrée le suivant.
        // Un nombre désigne un n° d'ordre ou un matricule exact ; accents et variantes arabes ignorés.
        const search = list.querySelector('[data-cand-search]');
        if (search) {
            const empty = list.querySelector('[data-cand-search-empty]');
            const fold = (s) => s.normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f\u0640]/g, '').toLowerCase()
                .replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
            const texts = slides.map((s) => fold(s.dataset.searchText));
            const ids = slides.map((s) => s.dataset.searchIds.split(' '));
            const find = (from) => {
                const q = fold(search.value.trim());
                if (!q) { empty.hidden = true; return; }
                const words = q.split(/\s+/);
                const number = /^\d+$/.test(q) ? String(Number(q)) : null;
                const hit = (i) => (number ? ids[i].includes(number) : words.every((w) => texts[i].includes(w)));
                const order = slides.map((_, i) => (from + i) % slides.length);
                const found = order.find(hit);
                empty.hidden = found !== undefined;
                if (found !== undefined) { setPlaying(false); setActive(found, true, true); }
            };
            search.addEventListener('input', () => find(0));
            search.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); find(active + 1); } });
        }
        list.addEventListener('pointerenter', () => { hovered = true; });
        list.addEventListener('pointerleave', () => { hovered = false; });
        list.addEventListener('focusin', () => { hovered = true; });
        list.addEventListener('focusout', () => { hovered = false; });
        new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; loop(); }, { threshold: 0.35 }).observe(track);

        if (slides.length <= 1) list.querySelector('[data-cand-controls]').style.visibility = 'hidden';
        // Départ tiré au hasard à chaque visite : aucun candidat n'est systématiquement le premier
        // mis en avant (neutralité). L'ordre du bulletin et les numéros restent inchangés.
        const randomStart = () => Math.floor(Math.random() * slides.length);
        setActive(randomStart(), true, true);
        setPlaying(playing);
        return {
            refresh: () => { track.scrollTo({ left: 0, behavior: 'instant' }); setActive(randomStart(), true, true); },
            // Changement de présentation : on garde la carte active.
            relayout: () => { if (is3d()) { align3d(); layout3d(); } else { clear3d(); track.scrollTo({ left: 0, behavior: 'instant' }); reveal(slides[active], true); } },
        };
    });

    // Présentation : défilement ou carrousel 3D. Par défaut celle du back office ; le choix
    // du visiteur est mémorisé sur son appareil.
    const viewButtons = [...section.querySelectorAll('[data-cand-view]')];
    const VIEW_KEY = 'digiverse.candidates.view';
    const setView = (view, remember = false) => {
        section.classList.toggle('is-3d', view === '3d');
        viewButtons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.candView === view)));
        carousels.forEach((c) => c.relayout());
        if (remember) { try { localStorage.setItem(VIEW_KEY, view); } catch { /* stockage indisponible */ } }
    };
    viewButtons.forEach((b) => b.addEventListener('click', () => setView(b.dataset.candView, true)));
    let savedView = null;
    try { savedView = localStorage.getItem(VIEW_KEY); } catch { /* stockage indisponible */ }
    setView(['slider', '3d'].includes(savedView) ? savedView : section.dataset.defaultView);
    // La taille des cartes dépend de la largeur d'écran : le rayon de l'anneau aussi.
    let resizeTimer;
    window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(() => { if (is3d()) carousels.forEach((c) => c.relayout()); }, 150); });

    // Fiche détaillée : navigation entre tous les candidats de la catégorie affichée.
    const dialog = section.querySelector('[data-cand-dialog]');
    const profiles = [...section.querySelectorAll('[data-cand-profile]')].map((tpl) => {
        const get = (k) => tpl.content.querySelector(`[data-${k}]`)?.textContent.trim() ?? '';
        return { deck: tpl.closest('[data-cand-deck]'), card: tpl.previousElementSibling, ...Object.fromEntries(
            ['name', 'other', 'slogan', 'photo', 'initials', 'number', 'category', 'matricule', 'since', 'color'].map((k) => [k, get(k)])) };
    });
    let current = 0;
    const $ = (k) => dialog.querySelector(`[data-d-${k}]`);
    const inDeck = () => profiles.filter((p) => p.deck === profiles[current].deck);
    const render = () => {
        const p = profiles[current];
        const list = inDeck();
        dialog.style.setProperty('--cat', p.color);
        const photo = $('photo');
        photo.replaceChildren(p.photo
            ? Object.assign(document.createElement('img'), { src: p.photo, alt: p.name })
            : Object.assign(document.createElement('span'), { className: 'cand-initials', textContent: p.initials }));
        photo.querySelector('span')?.setAttribute('dir', 'ltr');
        $('category').textContent = p.category;
        $('number').textContent = p.number.padStart(2, '0');
        // Nom révélé mot à mot.
        $('name').replaceChildren(...p.name.split(/\s+/).flatMap((word, i) => [
            Object.assign(document.createElement('span'), { className: 'w', textContent: word, style: `--w:${i}` }), document.createTextNode(' ')]));
        $('other').textContent = p.other;
        $('other').dir = isRtl ? 'ltr' : 'rtl';
        $('slogan').textContent = p.slogan;
        $('since').textContent = p.since;
        // Matricule : chiffres isolés en LTR (page arabe), ligne masquée s'il n'y en a pas.
        $('matricule').hidden = !p.matricule;
        $('matricule').replaceChildren(...(p.matricule ? (() => {
            const [label, ...value] = p.matricule.split(' ');
            return [document.createTextNode(`${label} `), Object.assign(document.createElement('bdi'), { dir: 'ltr', textContent: value.join(' ') })];
        })() : []));
        $('count').textContent = `${list.indexOf(p) + 1} / ${list.length}`;
        ['category', 'other', 'matricule', 'slogan', 'since', 'number'].forEach((k) => {
            const el = $(k); el.removeAttribute('data-reveal'); void el.offsetWidth; el.setAttribute('data-reveal', '');
        });
    };
    const step = (delta) => {
        const list = inDeck();
        current = profiles.indexOf(list[(list.indexOf(profiles[current]) + delta + list.length) % list.length]);
        render();
    };
    section.querySelectorAll('[data-cand-open]').forEach((card) => card.addEventListener('click', () => {
        current = Number(card.dataset.candOpen);
        render();
        dialog.showModal();
    }));
    $('prev').addEventListener('click', () => step(-1));
    $('next').addEventListener('click', () => step(1));
    $('close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') step(dir);
        if (e.key === 'ArrowLeft') step(-dir);
    });
    // Au retour, le focus revient sur la carte du candidat affiché.
    dialog.addEventListener('close', () => profiles[current].card?.focus({ preventScroll: false }));
})();
