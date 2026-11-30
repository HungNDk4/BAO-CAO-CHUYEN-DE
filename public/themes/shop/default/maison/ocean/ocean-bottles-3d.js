import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js';
import { GLTFLoader } from 'https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/loaders/GLTFLoader.js';

const stageEls = [...document.querySelectorAll('.bottle-stage')];
if (!stageEls.length) {
    throw new Error('No bottle stages found');
}

const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
let globalNX = 0.5;
let globalNY = 0.5;
let hasPointer = false;

window.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse') return;
    hasPointer = true;
    globalNX = Math.max(0, Math.min(1, event.clientX / Math.max(1, window.innerWidth)));
    globalNY = Math.max(0, Math.min(1, event.clientY / Math.max(1, window.innerHeight)));
}, { passive: true });

function createOceanEnvTexture(renderer, warmFloor) {
    const envCanvas = document.createElement('canvas');
    envCanvas.width = 512;
    envCanvas.height = 256;
    const ctx = envCanvas.getContext('2d');

    const grad = ctx.createLinearGradient(0, 0, 0, 256);
    grad.addColorStop(0.0, '#c8e4f8');
    grad.addColorStop(0.18, '#5386ad');
    grad.addColorStop(0.42, '#0d253d');
    grad.addColorStop(0.72, '#051120');
    grad.addColorStop(1.0, warmFloor ? '#2a1f14' : '#030a14');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 512, 256);

    const patches = [
        { x: 110, y: 42, rx: 90, ry: 22, a: 0.72 },
        { x: 280, y: 36, rx: 115, ry: 26, a: 0.85 },
        { x: 430, y: 48, rx: 70, ry: 18, a: 0.65 },
        { x: 180, y: 118, rx: 45, ry: 85, a: 0.24 },
        { x: 375, y: 114, rx: 36, ry: 78, a: 0.2 },
    ];

    patches.forEach((p) => {
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.scale(1, p.ry / p.rx);
        const rg = ctx.createRadialGradient(0, 0, 0, 0, 0, p.rx);
        rg.addColorStop(0, `rgba(224, 242, 255, ${p.a})`);
        rg.addColorStop(1, 'rgba(224, 242, 255, 0)');
        ctx.fillStyle = rg;
        ctx.beginPath();
        ctx.arc(0, 0, p.rx, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    });

    if (warmFloor) {
        const wg = ctx.createRadialGradient(256, 232, 0, 256, 232, 160);
        wg.addColorStop(0, 'rgba(218, 172, 112, 0.45)');
        wg.addColorStop(1, 'rgba(218, 172, 112, 0)');
        ctx.fillStyle = wg;
        ctx.fillRect(0, 120, 512, 136);
    }

    const eqTex = new THREE.CanvasTexture(envCanvas);
    eqTex.mapping = THREE.EquirectangularReflectionMapping;
    eqTex.colorSpace = THREE.SRGBColorSpace;

    const pmrem = new THREE.PMREMGenerator(renderer);
    const rt = pmrem.fromEquirectangular(eqTex);
    eqTex.dispose();
    pmrem.dispose();
    return rt.texture;
}

function createRoundedRectShape(w, h, r) {
    const s = new THREE.Shape();
    const x = -w / 2;
    const y = -h / 2;
    s.moveTo(x + r, y);
    s.lineTo(x + w - r, y);
    s.quadraticCurveTo(x + w, y, x + w, y + r);
    s.lineTo(x + w, y + h - r);
    s.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    s.lineTo(x + r, y + h);
    s.quadraticCurveTo(x, y + h, x, y + h - r);
    s.lineTo(x, y + r);
    s.quadraticCurveTo(x, y, x + r, y);
    return s;
}

function makeProfondoLabelTexture() {
    const c = document.createElement('canvas');
    c.width = 1024;
    c.height = 1024;
    const ctx = c.getContext('2d');
    ctx.clearRect(0, 0, 1024, 1024);

    ctx.textAlign = 'center';
    ctx.fillStyle = '#e7eff8';
    ctx.font = '500 54px "Cormorant Garamond", Georgia, serif';
    ctx.fillText('ACQUA DI', 512, 355);

    ctx.font = '500 180px "Cormorant Garamond", Georgia, serif';
    ctx.fillText('GIÒ', 512, 505);

    ctx.font = '400 44px "Cormorant Garamond", Georgia, serif';
    ctx.fillStyle = '#c8d9ea';
    ctx.fillText('PROFONDO', 512, 578);

    ctx.font = '400 26px "Be Vietnam Pro", sans-serif';
    ctx.fillStyle = '#2d455f';
    ctx.fillText('EAU DE PARFUM', 512, 818);

    ctx.font = '500 38px "Cormorant Garamond", Georgia, serif';
    ctx.fillStyle = '#182b3e';
    ctx.fillText('GIORGIO ARMANI', 512, 916);

    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 8;
    return tex;
}

function makeProfondoGradientTexture() {
    const c = document.createElement('canvas');
    c.width = 64;
    c.height = 512;
    const ctx = c.getContext('2d');
    const g = ctx.createLinearGradient(0, 0, 0, 512);
    g.addColorStop(0.0, '#091f38');
    g.addColorStop(0.32, '#0d2c4d');
    g.addColorStop(0.62, '#1d486e');
    g.addColorStop(0.79, '#7ca2be');
    g.addColorStop(0.90, '#d2e2ee');
    g.addColorStop(1.0, '#e3edf4');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, 64, 512);
    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

function buildProfondoBottle() {
    const group = new THREE.Group();

    const bodyShape = createRoundedRectShape(1.52, 2.08, 0.14);
    const bodyGeo = new THREE.ExtrudeGeometry(bodyShape, {
        depth: 0.72,
        bevelEnabled: true,
        bevelThickness: 0.1,
        bevelSize: 0.08,
        bevelSegments: 8,
        curveSegments: 16,
    });
    bodyGeo.center();

    const pos = bodyGeo.attributes.position;
    const uvs = bodyGeo.attributes.uv;
    bodyGeo.computeBoundingBox();
    const bb = bodyGeo.boundingBox;
    for (let i = 0; i < pos.count; i += 1) {
        const ny = (pos.getY(i) - bb.min.y) / (bb.max.y - bb.min.y);
        const nx = (pos.getX(i) - bb.min.x) / (bb.max.x - bb.min.x);
        uvs.setXY(i, nx, ny);
    }

    const bodyMat = new THREE.MeshPhysicalMaterial({
        map: makeProfondoGradientTexture(),
        roughness: 0.24,
        metalness: 0.06,
        clearcoat: 0.85,
        clearcoatRoughness: 0.14,
        reflectivity: 0.9,
        envMapIntensity: 1.25,
    });
    const bodyMesh = new THREE.Mesh(bodyGeo, bodyMat);
    bodyMesh.position.y = -0.22;
    group.add(bodyMesh);

    const baseGeo = new THREE.BoxGeometry(1.62, 0.24, 0.86);
    const baseMat = new THREE.MeshPhysicalMaterial({
        color: 0xd8e8f4,
        roughness: 0.08,
        metalness: 0.02,
        transmission: 0.72,
        ior: 1.52,
        thickness: 0.8,
        clearcoat: 1,
    });
    const baseMesh = new THREE.Mesh(baseGeo, baseMat);
    baseMesh.position.y = -1.24;
    group.add(baseMesh);

    const labelGeo = new THREE.PlaneGeometry(1.46, 1.98);
    const labelMat = new THREE.MeshBasicMaterial({
        map: makeProfondoLabelTexture(),
        transparent: true,
        depthWrite: false,
    });
    const labelMesh = new THREE.Mesh(labelGeo, labelMat);
    labelMesh.position.set(0, -0.22, 0.468);
    group.add(labelMesh);

    const collarGeo = new THREE.CylinderGeometry(0.37, 0.37, 0.14, 48);
    const collarMat = new THREE.MeshStandardMaterial({
        color: 0xe6eff7,
        metalness: 0.96,
        roughness: 0.1,
    });
    const collar = new THREE.Mesh(collarGeo, collarMat);
    collar.position.y = 0.96;
    group.add(collar);

    const capGeo = new THREE.CylinderGeometry(0.39, 0.39, 0.62, 48);
    const capMat = new THREE.MeshPhysicalMaterial({
        color: 0x0b1f38,
        metalness: 0.65,
        roughness: 0.26,
        clearcoat: 0.7,
        clearcoatRoughness: 0.18,
    });
    const cap = new THREE.Mesh(capGeo, capMat);
    cap.position.y = 1.34;
    group.add(cap);

    return group;
}

function makeBleuLabelTexture() {
    const c = document.createElement('canvas');
    c.width = 1024;
    c.height = 1024;
    const ctx = c.getContext('2d');
    ctx.clearRect(0, 0, 1024, 1024);

    ctx.textAlign = 'center';
    ctx.fillStyle = '#d4b472';
    ctx.font = '600 84px "Be Vietnam Pro", Arial, sans-serif';
    ctx.fillText('B L E U', 512, 425);

    ctx.font = '500 32px "Be Vietnam Pro", Arial, sans-serif';
    ctx.fillText('D E', 512, 478);

    ctx.font = '600 84px "Be Vietnam Pro", Arial, sans-serif';
    ctx.fillText('C H A N E L', 512, 560);

    ctx.font = '500 34px "Be Vietnam Pro", Arial, sans-serif';
    ctx.fillStyle = '#c8a866';
    ctx.fillText('P A R F U M', 512, 835);

    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 8;
    return tex;
}

function buildBleuBottle() {
    const group = new THREE.Group();

    const outerShape = createRoundedRectShape(1.92, 1.98, 0.04);
    const outerGeo = new THREE.ExtrudeGeometry(outerShape, {
        depth: 0.72,
        bevelEnabled: true,
        bevelThickness: 0.05,
        bevelSize: 0.04,
        bevelSegments: 5,
    });
    outerGeo.center();

    const glassMat = new THREE.MeshPhysicalMaterial({
        color: 0x0b1a2e,
        roughness: 0.05,
        metalness: 0.08,
        transmission: 0.42,
        ior: 1.54,
        thickness: 1.5,
        clearcoat: 1,
        clearcoatRoughness: 0.05,
        envMapIntensity: 1.55,
    });
    const outerMesh = new THREE.Mesh(outerGeo, glassMat);
    outerMesh.position.y = -0.22;
    group.add(outerMesh);

    const innerGeo = new THREE.BoxGeometry(1.66, 1.72, 0.52);
    const innerMat = new THREE.MeshStandardMaterial({
        color: 0x050d1a,
        roughness: 0.25,
        metalness: 0.15,
    });
    const innerMesh = new THREE.Mesh(innerGeo, innerMat);
    innerMesh.position.y = -0.22;
    group.add(innerMesh);

    const labelGeo = new THREE.PlaneGeometry(1.76, 1.82);
    const labelMat = new THREE.MeshBasicMaterial({
        map: makeBleuLabelTexture(),
        transparent: true,
        depthWrite: false,
    });
    const labelMesh = new THREE.Mesh(labelGeo, labelMat);
    labelMesh.position.set(0, -0.22, 0.415);
    group.add(labelMesh);

    const neckRingGeo = new THREE.CylinderGeometry(0.37, 0.37, 0.08, 48);
    const neckRingMat = new THREE.MeshStandardMaterial({
        color: 0xd4b678,
        metalness: 0.94,
        roughness: 0.16,
    });
    const neckRing = new THREE.Mesh(neckRingGeo, neckRingMat);
    neckRing.position.y = 0.85;
    group.add(neckRing);

    const capGeo = new THREE.CylinderGeometry(0.39, 0.39, 0.62, 48);
    const capMat = new THREE.MeshPhysicalMaterial({
        color: 0x06090f,
        metalness: 0.2,
        roughness: 0.08,
        clearcoat: 1,
        clearcoatRoughness: 0.04,
        envMapIntensity: 1.4,
    });
    const cap = new THREE.Mesh(capGeo, capMat);
    cap.position.y = 1.19;
    group.add(cap);

    return group;
}

function makeSantalLabelTexture() {
    const c = document.createElement('canvas');
    c.width = 2048;
    c.height = 1024;
    const ctx = c.getContext('2d');

    ctx.fillStyle = '#ddd7c5';
    ctx.fillRect(0, 0, 2048, 1024);

    ctx.strokeStyle = 'rgba(40, 36, 30, 0.35)';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(0, 465);
    ctx.lineTo(2048, 465);
    ctx.moveTo(0, 625);
    ctx.lineTo(2048, 625);
    ctx.moveTo(0, 770);
    ctx.lineTo(2048, 770);
    ctx.stroke();

    const startX = 760;
    ctx.textAlign = 'left';
    ctx.fillStyle = '#1d1b18';
    ctx.font = '700 104px "Courier New", monospace';
    ctx.fillText('SANTAL 33', startX, 165);

    ctx.font = '500 50px "Courier New", monospace';
    ctx.fillText('50ml 1,7 FL.OZ. e', startX, 232);

    ctx.font = '400 48px "Courier New", monospace';
    ctx.fillText('eau de parfum / vaporisateur', startX, 326);
    ctx.fillText('natural spray', startX, 390);

    ctx.font = '400 44px "Courier New", monospace';
    ctx.fillText('Compounded: in our lab', startX, 558);
    ctx.fillText('Fresh: 12 months after first spray', startX, 710);

    ctx.font = '400 32px "Courier New", monospace';
    ctx.fillStyle = '#33302a';
    ctx.fillText('LE LABO · 233 Elizabeth Street, New York', startX, 875);

    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 8;
    return tex;
}

function buildSantalBottle() {
    const group = new THREE.Group();

    const pts = [
        new THREE.Vector2(0.0, -1.25),
        new THREE.Vector2(0.76, -1.25),
        new THREE.Vector2(0.84, -1.18),
        new THREE.Vector2(0.84, 0.28),
        new THREE.Vector2(0.80, 0.48),
        new THREE.Vector2(0.64, 0.68),
        new THREE.Vector2(0.42, 0.78),
        new THREE.Vector2(0.38, 0.90),
        new THREE.Vector2(0.34, 0.90),
    ];
    const bottleGeo = new THREE.LatheGeometry(pts, 64);
    const glassMat = new THREE.MeshPhysicalMaterial({
        color: 0xf4f1e6,
        roughness: 0.05,
        metalness: 0.02,
        transmission: 0.86,
        ior: 1.52,
        thickness: 1.0,
        clearcoat: 1,
        clearcoatRoughness: 0.06,
        envMapIntensity: 1.35,
    });
    const bottleMesh = new THREE.Mesh(bottleGeo, glassMat);
    group.add(bottleMesh);

    const liquidGeo = new THREE.CylinderGeometry(0.75, 0.75, 1.35, 48);
    const liquidMat = new THREE.MeshPhysicalMaterial({
        color: 0xcab67b,
        roughness: 0.08,
        metalness: 0,
        transmission: 0.58,
        ior: 1.36,
        thickness: 0.9,
    });
    const liquid = new THREE.Mesh(liquidGeo, liquidMat);
    liquid.position.y = -0.32;
    group.add(liquid);

    const tubeCurve = new THREE.QuadraticBezierCurve3(
        new THREE.Vector3(0, 0.82, 0),
        new THREE.Vector3(0.04, -0.2, 0.02),
        new THREE.Vector3(0.24, -1.04, 0.06)
    );
    const tubeGeo = new THREE.TubeGeometry(tubeCurve, 20, 0.024, 10, false);
    const tubeMat = new THREE.MeshPhysicalMaterial({
        color: 0xffffff,
        roughness: 0.15,
        transmission: 0.75,
        opacity: 0.65,
        transparent: true,
    });
    group.add(new THREE.Mesh(tubeGeo, tubeMat));

    const labelGeo = new THREE.CylinderGeometry(0.848, 0.848, 1.18, 64, 1, true, -Math.PI * 0.78, Math.PI * 1.56);
    const labelMat = new THREE.MeshStandardMaterial({
        map: makeSantalLabelTexture(),
        roughness: 0.84,
        metalness: 0.02,
    });
    const labelMesh = new THREE.Mesh(labelGeo, labelMat);
    labelMesh.position.y = -0.34;
    labelMesh.rotation.y = Math.PI * 0.5;
    group.add(labelMesh);

    const capGeo = new THREE.CylinderGeometry(0.41, 0.41, 0.68, 48);
    const capMat = new THREE.MeshStandardMaterial({
        color: 0xc8c7c2,
        metalness: 0.92,
        roughness: 0.25,
    });
    const cap = new THREE.Mesh(capGeo, capMat);
    cap.position.y = 1.2;
    group.add(cap);

    return group;
}

function buildProceduralBottle(id) {
    if (id === 'profondo') return buildProfondoBottle();
    if (id === 'bleu') return buildBleuBottle();
    return buildSantalBottle();
}

function createStage3D(stageEl) {
    const canvas = stageEl.querySelector('.bottle-360-canvas');
    if (!canvas) return null;

    const id = stageEl.dataset.bottleId || 'profondo';
    const chapterIndex = Number(stageEl.dataset.chapterIndex || 0);
    const glbUrl = stageEl.dataset.glbUrl || '';
    const slideEl = stageEl.closest('.chapter-slide');

    const renderer = new THREE.WebGLRenderer({
        canvas,
        alpha: true,
        antialias: true,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = id === 'santal' ? 0.92 : id === 'bleu' ? 1.04 : 0.96;

    const scene = new THREE.Scene();
    scene.environment = createOceanEnvTexture(renderer, id === 'santal');

    const camera = new THREE.PerspectiveCamera(32, 420 / 520, 0.1, 30);
    camera.position.set(0, 0.05, 6.2);

    const hemi = new THREE.HemisphereLight(
        id === 'santal' ? 0x9fc2de : 0xb5daf4,
        id === 'santal' ? 0x3b2c1d : 0x051120,
        0.75
    );
    scene.add(hemi);

    const moonLight = new THREE.DirectionalLight(0xcbe6fb, 1.55);
    moonLight.position.set(2.2, 4.4, 3.2);
    scene.add(moonLight);

    const rimLight = new THREE.PointLight(id === 'santal' ? 0xe6c18c : 0x8cc2e8, 2.2, 12);
    rimLight.position.set(-2.6, 1.4, 2.5);
    scene.add(rimLight);

    const pivot = new THREE.Group();
    scene.add(pivot);

    let bottleModel = buildProceduralBottle(id);
    pivot.add(bottleModel);

    if (glbUrl) {
        const loader = new GLTFLoader();
        loader.load(
            glbUrl,
            (gltf) => {
                const loadedRoot = gltf.scene;
                const box = new THREE.Box3().setFromObject(loadedRoot);
                const size = box.getSize(new THREE.Vector3());
                const center = box.getCenter(new THREE.Vector3());
                const scale = 2.8 / Math.max(size.x, size.y, size.z, 0.001);
                loadedRoot.scale.setScalar(scale);
                loadedRoot.position.sub(center.multiplyScalar(scale));
                pivot.remove(bottleModel);
                bottleModel = loadedRoot;
                pivot.add(bottleModel);
            },
            undefined,
            () => {}
        );
    }

    let active = false;
    let dragging = false;
    let lastX = 0;
    let lastY = 0;
    let autoYaw = 0;
    let cursorYaw = 0;
    let cursorPitch = 0;
    let dragYaw = 0;
    let dragPitch = 0;
    let velYaw = 0;
    let velPitch = 0;
    let copyX = 0;
    let copyY = 0;
    let lastNow = 0;
    let rafId = null;

    function syncSize() {
        const w = Math.max(1, Math.round(stageEl.clientWidth - 36));
        const h = Math.max(1, Math.round(stageEl.clientHeight - 36));
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    }

    function tick(now) {
        if (!active) {
            rafId = null;
            return;
        }

        const dt = lastNow ? Math.min(0.05, Math.max(0.004, (now - lastNow) / 1000)) : 0.016;
        const dtScale = dt / 0.01667;
        lastNow = now;

        const nx = hasPointer ? globalNX : 0.5;
        const ny = hasPointer ? globalNY : 0.5;

        if (!reducedMotion.matches && !dragging) {
            autoYaw += dt * 0.34;
        }

        const lerpK = 1 - Math.pow(dragging ? 0.8 : 0.915, dtScale);
        const targetCursorYaw = (nx - 0.5) * 1.15;
        const targetCursorPitch = (ny - 0.5) * 0.72;

        cursorYaw += (targetCursorYaw - cursorYaw) * lerpK;
        cursorPitch += (targetCursorPitch - cursorPitch) * lerpK;

        if (!dragging) {
            dragYaw += velYaw * dtScale;
            dragPitch += velPitch * dtScale;
            velYaw *= Math.pow(0.935, dtScale);
            velPitch *= Math.pow(0.92, dtScale);
            dragPitch *= Math.pow(0.94, dtScale);
        }

        const t = now / 1000;
        const bobAmp = id === 'profondo' ? 0.11 : id === 'bleu' ? 0.07 : 0.035;
        pivot.position.y = reducedMotion.matches ? 0 : Math.sin(t * 1.15 + chapterIndex) * bobAmp;
        pivot.position.x = (nx - 0.5) * 0.24;

        pivot.rotation.y = autoYaw + cursorYaw + dragYaw;
        pivot.rotation.x = Math.max(-1.25, Math.min(1.25, cursorPitch + dragPitch));
        pivot.rotation.z = (0.5 - nx) * 0.12 - velYaw * 0.45;

        rimLight.position.x = -2.4 + (nx - 0.5) * 4.8;
        rimLight.position.y = 1.6 + (0.5 - ny) * 3.4;

        copyX += ((0.5 - nx) * 10 - copyX) * lerpK;
        copyY += ((0.5 - ny) * 8 - copyY) * lerpK;
        if (slideEl) {
            slideEl.style.setProperty('--copy-x', `${copyX.toFixed(2)}px`);
            slideEl.style.setProperty('--copy-y', `${copyY.toFixed(2)}px`);
        }

        renderer.render(scene, camera);
        rafId = requestAnimationFrame(tick);
    }

    stageEl.addEventListener('pointerdown', (event) => {
        dragging = true;
        lastX = event.clientX;
        lastY = event.clientY;
        velYaw = 0;
        velPitch = 0;
        stageEl.classList.add('has-interacted');
        try {
            stageEl.setPointerCapture(event.pointerId);
        } catch {
        }
    });

    stageEl.addEventListener('pointermove', (event) => {
        if (!dragging) return;
        const dx = event.clientX - lastX;
        const dy = event.clientY - lastY;
        lastX = event.clientX;
        lastY = event.clientY;
        velYaw = Math.max(-0.22, Math.min(0.22, dx * 0.011));
        velPitch = Math.max(-0.18, Math.min(0.18, dy * 0.0095));
        dragYaw += velYaw;
        dragPitch = Math.max(-1.15, Math.min(1.15, dragPitch + velPitch));
    });

    function stopDrag(event) {
        if (!dragging) return;
        dragging = false;
        try {
            stageEl.releasePointerCapture(event.pointerId);
        } catch {
        }
    }

    stageEl.addEventListener('pointerup', stopDrag);
    stageEl.addEventListener('pointercancel', stopDrag);

    window.addEventListener('resize', () => {
        if (active) syncSize();
    });

    syncSize();
    renderer.render(scene, camera);

    return {
        chapterIndex,
        setActive(isActive) {
            active = isActive && !document.hidden;
            if (active) {
                syncSize();
                lastNow = performance.now();
                if (!rafId) {
                    rafId = requestAnimationFrame(tick);
                }
            } else {
                dragging = false;
                if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = null;
                }
            }
        },
    };
}

const controllers = stageEls.map(createStage3D).filter(Boolean);

function syncActiveChapter(chapterIdx) {
    controllers.forEach((ctrl) => ctrl.setActive(ctrl.chapterIndex === chapterIdx));
}

window.addEventListener('ocean:chapter', (event) => {
    const idx = Number(event.detail?.chapter ?? 0);
    syncActiveChapter(idx);
});

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        controllers.forEach((ctrl) => ctrl.setActive(false));
    } else {
        const activeSlide = document.querySelector('.chapter-slide.is-active');
        syncActiveChapter(Number(activeSlide?.dataset.chapter ?? 0));
    }
});

const initialSlide = document.querySelector('.chapter-slide.is-active');
syncActiveChapter(Number(initialSlide?.dataset.chapter ?? 0));
