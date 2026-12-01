<script setup>
// Producer view: every unit is a glowing planet orbiting the project core,
// in three rings (pre-production, production, post). Size = activity, click opens the unit.
import { onMounted, onBeforeUnmount, ref } from 'vue';
import * as THREE from 'three';
import { CSS2DRenderer, CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';

const props = defineProps({ units: Array });
const emit = defineEmits(['open']);
const el = ref(null);
let renderer, labels, frame, ro, cleanup = [];

onMounted(() => {
    const w = () => el.value.clientWidth, h = () => el.value.clientHeight;
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.setSize(w(), h());
    el.value.appendChild(renderer.domElement);
    labels = new CSS2DRenderer();
    labels.setSize(w(), h());
    Object.assign(labels.domElement.style, { position: 'absolute', inset: '0', pointerEvents: 'none' });
    el.value.appendChild(labels.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(42, w() / h(), 0.1, 100);
    camera.position.set(0, 7.5, 11);
    camera.lookAt(0, 0, 0);
    scene.add(new THREE.AmbientLight(0xffffff, 0.35));
    const core = new THREE.PointLight(0xffd08a, 80, 40);
    scene.add(core);

    // core
    const sun = new THREE.Mesh(new THREE.IcosahedronGeometry(0.9, 3), new THREE.MeshStandardMaterial({ color: 0xffb547, emissive: 0xff8a3d, emissiveIntensity: 1.3, roughness: 0.4, flatShading: true }));
    scene.add(sun);
    const halo = new THREE.Mesh(new THREE.SphereGeometry(1.5, 32, 32), new THREE.MeshBasicMaterial({ color: 0xffb547, transparent: true, opacity: 0.08, blending: THREE.AdditiveBlending }));
    scene.add(halo);

    const radii = { pre: 3, production: 4.6, post: 6.1 };
    Object.values(radii).forEach((r) => {
        const ring = new THREE.Mesh(new THREE.RingGeometry(r - 0.01, r + 0.01, 128), new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.12, side: THREE.DoubleSide }));
        ring.rotation.x = -Math.PI / 2;
        scene.add(ring);
    });

    const groups = { pre: [], production: [], post: [] };
    props.units.forEach((u) => groups[(u.stages || ['pre'])[0]]?.push(u));
    const planets = [];
    Object.entries(groups).forEach(([stage, list]) => list.forEach((u, i) => {
        const activity = (u.open_tickets || 0) + (u.week_reports || 0);
        const size = 0.22 + Math.min(activity, 12) * 0.025;
        const color = new THREE.Color(u.color);
        const m = new THREE.Mesh(new THREE.SphereGeometry(size, 32, 32), new THREE.MeshStandardMaterial({ color, emissive: color, emissiveIntensity: 0.55, roughness: 0.3, metalness: 0.2 }));
        m.userData = { unit: u, r: radii[stage], a: (i / list.length) * Math.PI * 2, speed: 0.08 + 0.12 / radii[stage] };
        const glow = new THREE.Mesh(new THREE.SphereGeometry(size * 2.1, 16, 16), new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0.12, blending: THREE.AdditiveBlending, depthWrite: false }));
        m.add(glow);
        const div = document.createElement('div');
        div.textContent = u.title;
        div.className = 'orbit-label';
        const lbl = new CSS2DObject(div);
        lbl.position.set(0, size + 0.32, 0);
        m.add(lbl);
        scene.add(m);
        planets.push(m);
    }));

    // stars
    const sp = new Float32Array(900 * 3);
    for (let i = 0; i < sp.length; i++) sp[i] = (Math.random() - 0.5) * 60;
    const sg = new THREE.BufferGeometry(); sg.setAttribute('position', new THREE.BufferAttribute(sp, 3));
    scene.add(new THREE.Points(sg, new THREE.PointsMaterial({ size: 0.05, color: 0x9d9db6 })));

    const ray = new THREE.Raycaster(), mouse = new THREE.Vector2();
    let hovered = null, paused = false;
    const pick = (e) => {
        const r = renderer.domElement.getBoundingClientRect();
        mouse.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
        ray.setFromCamera(mouse, camera);
        return ray.intersectObjects(planets, false)[0]?.object || null;
    };
    const move = (e) => { hovered = pick(e); renderer.domElement.style.cursor = hovered ? 'pointer' : 'default'; paused = !!hovered; };
    const click = (e) => { const p = pick(e); if (p) emit('open', p.userData.unit); };
    renderer.domElement.addEventListener('pointermove', move);
    renderer.domElement.addEventListener('click', click);
    cleanup.push(() => { renderer.domElement.removeEventListener('pointermove', move); renderer.domElement.removeEventListener('click', click); });

    const clock = new THREE.Clock();
    let t = 0;
    const tick = () => {
        const dt = clock.getDelta();
        if (!paused) t += dt;
        sun.rotation.y += dt * 0.3; sun.rotation.x += dt * 0.1;
        halo.scale.setScalar(1 + Math.sin(clock.elapsedTime * 2) * 0.05);
        planets.forEach((p) => {
            const a = p.userData.a + t * p.userData.speed;
            p.position.set(Math.cos(a) * p.userData.r, Math.sin(a * 2) * 0.15, Math.sin(a) * p.userData.r);
            const s = p === hovered ? 1.4 : 1;
            p.scale.lerp(new THREE.Vector3(s, s, s), 0.15);
        });
        renderer.render(scene, camera);
        labels.render(scene, camera);
        frame = requestAnimationFrame(tick);
    };
    tick();
    ro = new ResizeObserver(() => { camera.aspect = w() / h(); camera.updateProjectionMatrix(); renderer.setSize(w(), h()); labels.setSize(w(), h()); });
    ro.observe(el.value);
});
onBeforeUnmount(() => { cancelAnimationFrame(frame); ro?.disconnect(); cleanup.forEach((f) => f()); renderer?.dispose(); el.value && (el.value.innerHTML = ''); });
</script>
<template><div ref="el" class="relative h-full w-full"></div></template>
<style>
.orbit-label { font: 500 11px Vazirmatn, sans-serif; color: #ececf4; background: rgba(7, 7, 12, .6); padding: 2px 8px; border-radius: 999px; border: 1px solid rgba(255, 255, 255, .08); white-space: nowrap; backdrop-filter: blur(6px); }
</style>
