<script setup>
// Interactive on-screen tour. Steps come from lib/guide.js (per route). Starts automatically on the
// first visit of a screen (unless the viewer turned auto tours off) and from the "?" button
// (window event "cineprogram:tour").
import { ref, computed, onMounted, onBeforeUnmount, nextTick, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { sectionFor } from '@/lib/guide';
import { fa } from '@/lib/fa';

const page = usePage();
const steps = ref([]);
const i = ref(0);
const rect = ref(null);
const active = computed(() => steps.value.length > 0);
const step = computed(() => steps.value[i.value]);

const store = {
    get: (k) => { try { return localStorage.getItem(k); } catch { return null; } },
    set: (k, v) => { try { localStorage.setItem(k, v); } catch { /* private mode */ } },
};
const currentRoute = () => { try { return route().current(); } catch { return null; } };

const visible = (el) => { if (!el) return false; const r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0; };
async function place() {
    await nextTick();
    const el = step.value && document.querySelector(step.value.el);
    if (visible(el)) {
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        await new Promise((r) => setTimeout(r, 280));
        const r = el.getBoundingClientRect();
        const pad = 6;
        const top = Math.max(2, r.top - pad), left = Math.max(2, r.left - pad);
        rect.value = { top, left, width: Math.min(r.right + pad, innerWidth - 2) - left, height: Math.min(r.bottom + pad, innerHeight - 2) - top };
    } else rect.value = null;
}
const pop = computed(() => {
    const w = Math.min(340, window.innerWidth - 24);
    if (!rect.value) return { top: '50%', left: '50%', width: w + 'px', transform: 'translate(-50%,-50%)' };
    const r = rect.value, below = r.top + r.height + 12, h = 210;
    const top = below + h < window.innerHeight ? below : Math.max(12, r.top - h - 12);
    const left = Math.min(Math.max(12, r.left + r.width / 2 - w / 2), window.innerWidth - w - 12);
    return { top: top + 'px', left: left + 'px', width: w + 'px' };
});

function start(routeName = currentRoute(), force = true) {
    const s = sectionFor(routeName);
    if (!s?.tour?.length) return false;
    if (!force && (store.get('cp_tour_off') || store.get('cp_tour_seen_' + routeName))) return false;
    steps.value = s.tour; i.value = 0; place();
    return true;
}
function finish() { const r = currentRoute(); if (r) store.set('cp_tour_seen_' + r, '1'); steps.value = []; rect.value = null; }
function next() { if (i.value < steps.value.length - 1) { i.value++; place(); } else finish(); }
function prev() { if (i.value > 0) { i.value--; place(); } }
function never() { store.set('cp_tour_off', '1'); finish(); }

const onStart = () => start();
const onKey = (e) => { if (!active.value) return; if (e.key === 'Escape') finish(); if (e.key === 'ArrowLeft') next(); if (e.key === 'ArrowRight') prev(); };
const onResize = () => active.value && place();
onMounted(() => {
    addEventListener('cineprogram:tour', onStart); addEventListener('keydown', onKey); addEventListener('resize', onResize);
    setTimeout(() => start(currentRoute(), false), 700);
});
onBeforeUnmount(() => { removeEventListener('cineprogram:tour', onStart); removeEventListener('keydown', onKey); removeEventListener('resize', onResize); });
watch(() => page.url, () => { steps.value = []; setTimeout(() => start(currentRoute(), false), 700); });
</script>

<template>
    <Teleport to="body">
        <div v-if="active" class="fixed inset-0 z-[60]" dir="rtl">
            <div v-if="rect" class="pointer-events-none fixed rounded-xl transition-all duration-300"
                :style="{ top: rect.top + 'px', left: rect.left + 'px', width: rect.width + 'px', height: rect.height + 'px', outline: '2px solid var(--color-gold-400)', boxShadow: '0 0 0 9999px rgba(4,4,8,.72), 0 0 30px rgba(255,181,71,.45)' }"></div>
            <div v-else class="fixed inset-0 bg-[rgba(4,4,8,.72)]"></div>
            <div class="fixed inset-0" @click="next"></div>
            <div class="glass-strong fixed p-5 shadow-2xl transition-all duration-300" :style="pop" @click.stop>
                <p class="mb-1 text-[11px] text-gold-300">قدم {{ fa(i + 1) }} از {{ fa(steps.length) }}</p>
                <h4 class="mb-2 font-bold">{{ step.title }}</h4>
                <p class="text-sm leading-7 text-ink-200">{{ step.body }}</p>
                <div class="mt-4 flex items-center gap-2">
                    <button class="tour-next btn-primary !px-4 !py-1.5 text-sm" @click="next">{{ i === steps.length - 1 ? 'تمام' : 'بعدی' }}</button>
                    <button v-if="i > 0" class="btn-ghost !px-3 !py-1.5 text-sm" @click="prev">قبلی</button>
                    <div class="flex-1"></div>
                    <button class="tour-skip text-xs text-ink-400 hover:text-ink-100" @click="finish">رد کردن</button>
                </div>
                <button class="mt-3 text-[11px] text-ink-500 hover:text-ink-300" @click="never">تورها را خودکار نشان نده</button>
            </div>
        </div>
    </Teleport>
</template>
