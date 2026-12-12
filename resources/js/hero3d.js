// Hero 3D : constellation des produits Digiverse autour de son noyau (Three.js, chargé à la
// demande par app.js). Nœuds et liaisons viennent des attributs data-* du canvas (mêmes
// données que le SVG de repli). Le nœud « digiverse » est le noyau central.
import {
    WebGLRenderer, Scene, PerspectiveCamera, Group, Vector3, Color,
    BufferGeometry, Float32BufferAttribute, Points, PointsMaterial,
    QuadraticBezierCurve3, TubeGeometry, MeshBasicMaterial, Mesh,
    CylinderGeometry, RingGeometry, SphereGeometry, AdditiveBlending, CanvasTexture, Sprite, SpriteMaterial,
} from 'three';

// Couleur de marque lue dans les variables CSS (--color-signal), pour suivre la palette.
const cssColor = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
const SIGNAL = new Color(cssColor('--color-signal', '#D9449F'));
const ROSE = new Color('#9B4DCA');

// Repère SVG 480 × 400 → monde 3D (X/Z), centré.
const toWorld = (x, y) => new Vector3((x - 240) / 40, 0, (y - 190) / 40);

function glowTexture() {
    const c = document.createElement('canvas');
    c.width = c.height = 64;
    const g = c.getContext('2d');
    const grad = g.createRadialGradient(32, 32, 0, 32, 32, 32);
    const [r, gr, b] = SIGNAL.toArray().map((v) => Math.round(v * 255));
    grad.addColorStop(0, 'rgba(255,190,225,1)');
    grad.addColorStop(0.25, `rgba(${r},${gr},${b},.65)`);
    grad.addColorStop(1, `rgba(${r},${gr},${b},0)`);
    g.fillStyle = grad;
    g.fillRect(0, 0, 64, 64);
    return new CanvasTexture(c);
}

export function mountHero3D(canvas) {
    const hubs = JSON.parse(canvas.dataset.hubs || '[]');
    const routes = JSON.parse(canvas.dataset.routes || '[]');
    const host = canvas.parentElement;
    const labelsLayer = document.getElementById('hero-labels');

    const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
    renderer.setClearColor(0x000000, 0);

    const scene = new Scene();
    const camera = new PerspectiveCamera(36, 1, 0.1, 100);
    camera.position.set(0, 14, 5.5);
    camera.lookAt(0, 0, 0.3);

    const world = new Group();
    world.rotation.y = 0;
    world.position.set(0, 0, 0.35);
    scene.add(world);

    // ── Champ de points : un disque, l'« univers » numérique autour du noyau ──
    // Rayon : un peu au-delà du produit le plus éloigné (l'ellipse est réglée dans hero.blade.php).
    const discRadius = Math.max(...hubs.map(([, x, y]) => toWorld(x, y).length())) * 1.18;
    const dots = [];
    for (let i = -32; i <= 32; i++) {
        for (let j = -32; j <= 32; j++) {
            const x = i * 0.2, z = j * 0.2;
            if (Math.hypot(x, z * 1.05) < discRadius + Math.sin(Math.atan2(z, x) * 5) * 0.2) dots.push(x, 0, z);
        }
    }
    const dotGeo = new BufferGeometry();
    dotGeo.setAttribute('position', new Float32BufferAttribute(dots, 3));
    const basePositions = Float32Array.from(dots);
    const dotMat = new PointsMaterial({ color: 0x4b5164, size: 0.06, sizeAttenuation: true, transparent: true, opacity: 0.9 });
    world.add(new Points(dotGeo, dotMat));

    // ── Hubs ──
    const glow = glowTexture();
    const hubMap = {};
    const beams = [];
    hubs.forEach(([key, x, y, label]) => {
        const p = toWorld(x, y);
        const major = key === 'digiverse';
        hubMap[key] = p;

        const beam = new Mesh(
            new CylinderGeometry(0.02, 0.02, major ? 1.6 : 1.0, 8, 1, true),
            new MeshBasicMaterial({ color: SIGNAL, transparent: true, opacity: 0.55, blending: AdditiveBlending, depthWrite: false }),
        );
        beam.position.set(p.x, (major ? 1.6 : 1.0) / 2, p.z);
        world.add(beam);

        const ring = new Mesh(
            new RingGeometry(major ? 0.16 : 0.11, major ? 0.21 : 0.15, 40),
            new MeshBasicMaterial({ color: SIGNAL, transparent: true, opacity: 0.9, depthWrite: false }),
        );
        ring.rotation.x = -Math.PI / 2;
        ring.position.set(p.x, 0.01, p.z);
        world.add(ring);

        const pulse = new Mesh(
            new RingGeometry(0.2, 0.24, 40),
            new MeshBasicMaterial({ color: SIGNAL, transparent: true, opacity: 0.5, depthWrite: false }),
        );
        pulse.rotation.x = -Math.PI / 2;
        pulse.position.set(p.x, 0.012, p.z);
        world.add(pulse);

        const halo = new Sprite(new SpriteMaterial({ map: glow, blending: AdditiveBlending, depthWrite: false, transparent: true }));
        halo.scale.setScalar(major ? 1.3 : 0.8);
        halo.position.set(p.x, 0.05, p.z);
        world.add(halo);

        const top = new Vector3(p.x, major ? 1.75 : 1.15, p.z);
        let el = null;
        if (labelsLayer) {
            el = document.createElement('span');
            el.className = 'absolute -translate-x-1/2 -translate-y-full whitespace-nowrap transition-opacity duration-300 rounded-md border border-white/10 bg-ink-950/80 px-2 py-0.5 font-mono text-[11px] text-ink-300 backdrop-blur';
            el.textContent = label;
            labelsLayer.appendChild(el);
        }
        beams.push({ pulse, top, el, phase: Math.random() * Math.PI * 2 });
    });

    // ── Routes et colis en mouvement ──
    const packets = [];
    const packetGeo = new SphereGeometry(0.055, 12, 12);
    routes.forEach(([a, b], i) => {
        const A = hubMap[a], B = hubMap[b];
        if (!A || !B) return;
        const mid = A.clone().add(B).multiplyScalar(0.5);
        mid.y = A.distanceTo(B) * 0.32 + 0.3;
        const curve = new QuadraticBezierCurve3(A.clone().setY(0.02), mid, B.clone().setY(0.02));
        const color = SIGNAL.clone().lerp(ROSE, (i % 4) / 4);
        world.add(new Mesh(
            new TubeGeometry(curve, 64, 0.012, 6, false),
            new MeshBasicMaterial({ color, transparent: true, opacity: 0.75, blending: AdditiveBlending, depthWrite: false }),
        ));
        for (let k = 0; k < 2; k++) {
            const m = new Mesh(packetGeo, new MeshBasicMaterial({ color: 0xffd0e8 }));
            const s = new Sprite(new SpriteMaterial({ map: glow, blending: AdditiveBlending, depthWrite: false, transparent: true }));
            s.scale.setScalar(0.45);
            m.add(s);
            world.add(m);
            packets.push({ mesh: m, curve, t: (k * 0.5 + i * 0.13) % 1, speed: 0.07 + (i % 3) * 0.025, dir: i % 2 ? 1 : -1 });
        }
    });

    // ── Taille et interactions ──
    // Cartes flottantes (« Audiences synchronisées », « Scrutin en cours ») : affichées selon la
    // largeur d'écran. Quand elles le sont, la constellation se resserre au centre pour leur
    // laisser les coins, au lieu de passer dessous.
    const cards = [...host.querySelectorAll('.card-ink')];
    let width = 0, height = 0;
    const resize = () => {
        width = host.clientWidth;
        height = host.clientHeight;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        world.scale.setScalar(cards.some((c) => c.offsetParent) ? 0.7 : 1);
    };
    resize();
    new ResizeObserver(resize).observe(host);

    const pointer = { x: 0, y: 0 };
    window.addEventListener('pointermove', (e) => {
        pointer.x = (e.clientX / window.innerWidth) * 2 - 1;
        pointer.y = (e.clientY / window.innerHeight) * 2 - 1;
    }, { passive: true });

    // Rendu suspendu hors écran ou onglet masqué : aucune consommation inutile.
    let visible = true, running = false, last = performance.now();
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; loop(); }).observe(host);
    document.addEventListener('visibilitychange', loop);

    // Filet de sécurité : une étiquette qui passe malgré tout sous une carte (souris dans un coin
    // de l'écran, qui fait pivoter la scène) s'efface au lieu d'être à moitié masquée. Contrôle
    // tous les 8 rendus : les cartes et les étiquettes bougent lentement.
    let frameCount = 0;
    const hideLabelsUnderCards = () => {
        const rects = cards.filter((c) => c.offsetParent).map((c) => c.getBoundingClientRect());
        beams.forEach((b) => {
            if (!b.el) return;
            const r = b.el.getBoundingClientRect();
            const hidden = rects.some((c) => r.right > c.left - 6 && r.left < c.right + 6 && r.bottom > c.top - 6 && r.top < c.bottom + 6);
            b.el.style.opacity = hidden ? '0' : '';
        });
    };

    const tmp = new Vector3();
    function frame(now) {
        const dt = Math.min(0.05, (now - last) / 1000);
        last = now;
        const t = now / 1000;

        world.rotation.y += ((pointer.x * 0.1 + Math.sin(t * 0.15) * 0.05) - world.rotation.y) * 0.04;
        world.rotation.x += ((pointer.y * 0.05) - world.rotation.x) * 0.04;

        const pos = dotGeo.attributes.position.array;
        for (let i = 0; i < pos.length; i += 3) {
            pos[i + 1] = Math.sin(basePositions[i] * 0.9 + t * 0.8) * Math.cos(basePositions[i + 2] * 0.7 + t * 0.6) * 0.06;
        }
        dotGeo.attributes.position.needsUpdate = true;

        packets.forEach((p) => {
            p.t = (p.t + p.speed * dt + 1) % 1;
            p.curve.getPoint(p.dir > 0 ? p.t : 1 - p.t, p.mesh.position);
        });

        beams.forEach((b) => {
            const k = ((t * 0.6 + b.phase) % 1);
            b.pulse.scale.setScalar(1 + k * 2.2);
            b.pulse.material.opacity = 0.5 * (1 - k);
            if (b.el) {
                tmp.copy(b.top).applyMatrix4(world.matrixWorld).project(camera);
                b.el.style.left = `${((tmp.x + 1) / 2) * 100}%`;
                b.el.style.top = `${((1 - tmp.y) / 2) * 100}%`;
            }
        });

        if (frameCount++ % 8 === 0) hideLabelsUnderCards();
        renderer.render(scene, camera);
    }

    function loop() {
        if (running || !visible || document.hidden) return;
        running = true;
        last = performance.now();
        const step = (now) => {
            if (!visible || document.hidden) { running = false; return; }
            frame(now);
            requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }

    frame(performance.now());
    canvas.classList.add('is-ready');
    host.classList.add('hero-3d-on');
    loop();
}
