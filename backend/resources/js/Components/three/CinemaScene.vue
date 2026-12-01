<script setup>
// Cinematic 3D backdrop: a film reel, a film strip ribbon spiralling through
// a projector light beam, and dust particles. variant="hero" is the full sales
// hero; variant="ambient" is a lighter version for auth and dashboards.
import { onMounted, onBeforeUnmount, ref } from 'vue';
import * as THREE from 'three';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';

const props = defineProps({ variant: { type: String, default: 'hero' } });
const el = ref(null);
let renderer, composer, frame, ro, onMove;

function filmTexture() {
    const c = document.createElement('canvas');
    c.width = 1024; c.height = 128;
    const g = c.getContext('2d');
    g.fillStyle = '#0b0b12'; g.fillRect(0, 0, 1024, 128);
    const hues = [32, 340, 260, 190, 20, 300, 45, 210];
    for (let i = 0; i < 8; i++) {
        const x = i * 128 + 10;
        const grd = g.createLinearGradient(x, 22, x + 108, 106);
        grd.addColorStop(0, `hsl(${hues[i]} 90% 62%)`); grd.addColorStop(1, `hsl(${(hues[i] + 50) % 360} 80% 30%)`);
        g.fillStyle = grd; g.fillRect(x, 22, 108, 84);
        g.fillStyle = 'rgba(255,255,255,.18)'; g.beginPath(); g.arc(x + 70, 50, 14, 0, 7); g.fill();
        for (let k = 0; k < 4; k++) { g.fillStyle = '#e9e9f2'; g.fillRect(i * 128 + 12 + k * 30, 6, 14, 9); g.fillRect(i * 128 + 12 + k * 30, 113, 14, 9); }
    }
    const t = new THREE.CanvasTexture(c);
    t.wrapS = THREE.RepeatWrapping; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 8;
    return t;
}

function reel() {
    const group = new THREE.Group();
    const metal = new THREE.MeshStandardMaterial({ color: 0x2a2a3a, metalness: 0.9, roughness: 0.25 });
    const gold = new THREE.MeshStandardMaterial({ color: 0xffb547, metalness: 1, roughness: 0.3, emissive: 0x442200, emissiveIntensity: 0.6 });
    group.add(new THREE.Mesh(new THREE.TorusGeometry(2, 0.12, 24, 120), gold));
    group.add(new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.42, 0.3, 48).rotateX(Math.PI / 2), gold));
    const disc = new THREE.Mesh(new THREE.CylinderGeometry(1.92, 1.92, 0.08, 96).rotateX(Math.PI / 2), metal);
    group.add(disc);
    for (let i = 0; i < 6; i++) {
        const hole = new THREE.Mesh(new THREE.CylinderGeometry(0.45, 0.45, 0.12, 40).rotateX(Math.PI / 2), new THREE.MeshBasicMaterial({ color: 0x07070c }));
        const a = (i / 6) * Math.PI * 2; hole.position.set(Math.cos(a) * 1.15, Math.sin(a) * 1.15, 0.02);
        group.add(hole);
    }
    // wound film
    group.add(new THREE.Mesh(new THREE.TorusGeometry(1.35, 0.28, 16, 100), new THREE.MeshStandardMaterial({ color: 0x15151f, roughness: 0.6, metalness: 0.4 })));
    return group;
}

onMounted(() => {
    const hero = props.variant === 'hero';
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const w = () => el.value.clientWidth, h = () => el.value.clientHeight;

    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(devicePixelRatio, hero ? 2 : 1.5));
    renderer.setSize(w(), h());
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    el.value.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    scene.fog = new THREE.FogExp2(0x07070c, 0.06);
    const camera = new THREE.PerspectiveCamera(45, w() / h(), 0.1, 100);
    camera.position.set(0, 0, hero ? 11 : 13);

    scene.add(new THREE.AmbientLight(0x6060a0, 0.6));
    const key = new THREE.PointLight(0xffb547, 60, 30); key.position.set(-4, 3, 6); scene.add(key);
    const rim = new THREE.PointLight(0xff4f8b, 50, 30); rim.position.set(5, -2, 3); scene.add(rim);
    const fill = new THREE.PointLight(0x8b7bff, 40, 30); fill.position.set(0, 5, -4); scene.add(fill);

    const r = reel();
    r.position.set(hero ? -3.2 : 3.5, hero ? 0.4 : 1, 0);
    r.rotation.y = 0.5;
    scene.add(r);

    // Film strip ribbon along a helix
    const pts = [];
    for (let i = 0; i <= 200; i++) {
        const t = i / 200;
        pts.push(new THREE.Vector3(-7 + t * 14, Math.sin(t * Math.PI * 2.2) * 1.4 - 0.4, Math.cos(t * Math.PI * 2.2) * 2 - 1));
    }
    const curve = new THREE.CatmullRomCurve3(pts);
    const seg = 400, width = 0.55, pos = [], uv = [], idx = [];
    const up = new THREE.Vector3(0, 0, 1);
    for (let i = 0; i <= seg; i++) {
        const t = i / seg, p = curve.getPoint(t), tan = curve.getTangent(t);
        const n = new THREE.Vector3().crossVectors(tan, up).normalize().applyAxisAngle(tan, t * 3);
        pos.push(p.x + n.x * width, p.y + n.y * width, p.z + n.z * width, p.x - n.x * width, p.y - n.y * width, p.z - n.z * width);
        uv.push(t * 12, 1, t * 12, 0);
        if (i < seg) { const a = i * 2; idx.push(a, a + 1, a + 2, a + 1, a + 3, a + 2); }
    }
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
    geo.setIndex(idx); geo.computeVertexNormals();
    const tex = filmTexture();
    const strip = new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ map: tex, side: THREE.DoubleSide, roughness: 0.5, metalness: 0.2, emissive: 0xffffff, emissiveMap: tex, emissiveIntensity: 0.35 }));
    strip.visible = hero;
    scene.add(strip);

    // Projector beam
    const beam = new THREE.Mesh(new THREE.ConeGeometry(4.5, 16, 64, 1, true), new THREE.MeshBasicMaterial({ color: 0xffd08a, transparent: true, opacity: 0.045, side: THREE.DoubleSide, depthWrite: false, blending: THREE.AdditiveBlending }));
    beam.rotation.z = Math.PI / 2 + 0.15; beam.position.set(6, 1.2, -3);
    scene.add(beam);

    // Dust
    const N = hero ? 1400 : 700, dp = new Float32Array(N * 3), dc = new Float32Array(N * 3);
    const palette = [new THREE.Color(0xffd08a), new THREE.Color(0xff4f8b), new THREE.Color(0x8b7bff), new THREE.Color(0x3fd5ff)];
    for (let i = 0; i < N; i++) {
        dp.set([(Math.random() - 0.5) * 26, (Math.random() - 0.5) * 14, (Math.random() - 0.5) * 14], i * 3);
        dc.set(palette[i % 4].toArray(), i * 3);
    }
    const dg = new THREE.BufferGeometry();
    dg.setAttribute('position', new THREE.BufferAttribute(dp, 3));
    dg.setAttribute('color', new THREE.BufferAttribute(dc, 3));
    const dust = new THREE.Points(dg, new THREE.PointsMaterial({ size: 0.045, vertexColors: true, transparent: true, opacity: 0.85, depthWrite: false, blending: THREE.AdditiveBlending }));
    scene.add(dust);

    // Floating clapper-like slabs
    const slabs = new THREE.Group();
    for (let i = 0; i < (hero ? 7 : 4); i++) {
        const m = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.7, 0.06), new THREE.MeshPhysicalMaterial({ color: 0xffffff, transmission: 0.9, roughness: 0.15, thickness: 0.4, transparent: true, opacity: 0.6 }));
        m.position.set((Math.random() - 0.2) * 9, (Math.random() - 0.5) * 6, (Math.random() - 0.5) * 4 - 1);
        m.rotation.set(Math.random(), Math.random(), Math.random());
        m.userData.s = 0.2 + Math.random() * 0.5;
        slabs.add(m);
    }
    scene.add(slabs);

    composer = new EffectComposer(renderer);
    composer.addPass(new RenderPass(scene, camera));
    composer.addPass(new UnrealBloomPass(new THREE.Vector2(w(), h()), hero ? 0.75 : 0.5, 0.6, 0.2));

    const mouse = { x: 0, y: 0 };
    onMove = (e) => { mouse.x = (e.clientX / innerWidth - 0.5) * 2; mouse.y = (e.clientY / innerHeight - 0.5) * 2; };
    addEventListener('pointermove', onMove);

    const clock = new THREE.Clock();
    const tick = () => {
        const t = clock.getElapsedTime();
        if (!reduce) {
            r.rotation.z = -t * 0.35;
            r.rotation.y = 0.5 + Math.sin(t * 0.4) * 0.15;
            tex.offset.x = -t * 0.08;
            strip.rotation.x = Math.sin(t * 0.2) * 0.1;
            dust.rotation.y = t * 0.02;
            slabs.children.forEach((m, i) => { m.rotation.x += 0.002 * m.userData.s; m.rotation.y += 0.003 * m.userData.s; m.position.y += Math.sin(t + i) * 0.002; });
            beam.material.opacity = 0.04 + Math.sin(t * 7) * 0.006;
        }
        camera.position.x += (mouse.x * 0.8 - camera.position.x) * 0.04;
        camera.position.y += (-mouse.y * 0.5 - camera.position.y) * 0.04;
        camera.lookAt(0, 0, 0);
        composer.render();
        frame = requestAnimationFrame(tick);
    };
    tick();

    ro = new ResizeObserver(() => { camera.aspect = w() / h(); camera.updateProjectionMatrix(); renderer.setSize(w(), h()); composer.setSize(w(), h()); });
    ro.observe(el.value);
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    removeEventListener('pointermove', onMove);
    ro?.disconnect();
    composer?.dispose?.();
    renderer?.dispose();
    renderer?.domElement.remove();
});
</script>
<template>
    <div ref="el" class="pointer-events-none absolute inset-0" aria-hidden="true"></div>
</template>
