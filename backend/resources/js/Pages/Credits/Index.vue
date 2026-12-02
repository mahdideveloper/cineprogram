<script setup>
import { Head } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import CinemaScene from '@/Components/three/CinemaScene.vue';
import { fa } from '@/lib/fa';

const props = defineProps({ project: Object, top: Array, cast: Array, units: Array, meta: Object });
const rolling = ref(false);
const roll = ref(null);
const stage = ref(null);
let raf, y = 0, last = 0;
const step = (t) => {
    if (!roll.value) return;
    y += ((t - (last || t)) / 1000) * 48; last = t;
    roll.value.style.transform = `translateY(${-y}px)`;
    if (y < roll.value.scrollHeight + 200) raf = requestAnimationFrame(step); else stop();
};
const play = () => {
    rolling.value = true; y = -(innerHeight * 0.8); last = 0;
    requestAnimationFrame(() => { stage.value?.requestFullscreen?.().catch(() => {}); raf = requestAnimationFrame(step); });
};
const stop = () => { cancelAnimationFrame(raf); rolling.value = false; if (document.fullscreenElement) document.exitFullscreen().catch(() => {}); };
onBeforeUnmount(stop);
</script>

<template>
    <Head title="تیتراژ" />
    <AppLayout title="تیتراژ خودکار">
        <template #actions>
            <button class="btn-ghost" onclick="print()"><Icon name="printer" :size="14" />چاپ / PDF</button>
            <button class="btn-primary" @click="play"><Icon name="play" :size="16" />پخش تیتراژ</button>
        </template>
        <p class="mb-5 text-sm text-ink-400 print:hidden">تیتراژ از روی عوامل، نقش‌ها و بازیگران قطعی پروژه ساخته می‌شود؛ هر تغییری در عوامل بلافاصله اینجا هم اعمال می‌شود.</p>

        <div class="credits mx-auto max-w-3xl rounded-3xl border border-white/5 bg-black/60 px-6 py-14 text-center shadow-2xl sm:px-16">
            <p class="text-xs tracking-[0.5em] text-ink-500">{{ meta.workspace }} تقدیم می‌کند</p>
            <h2 class="mt-4 bg-gradient-to-l from-gold-200 via-gold-400 to-rose-300 bg-clip-text text-5xl font-black text-transparent">{{ meta.title }}</h2>
            <p v-if="meta.logline" class="mx-auto mt-3 max-w-md text-sm text-ink-400">{{ meta.logline }}</p>
            <div class="mt-12 space-y-7">
                <div v-for="b in top" :key="b.title"><p class="text-xs tracking-widest text-gold-300/80">{{ b.title }}</p><p v-for="n in b.names" :key="n" class="text-2xl font-bold">{{ n }}</p></div>
            </div>
            <div v-if="cast.length" class="mt-14">
                <p class="mb-5 text-xs tracking-[0.4em] text-gold-300/80">بازیگران</p>
                <div v-for="(c, i) in cast" :key="i" class="grid grid-cols-2 gap-6 py-1 text-base"><span class="text-left font-bold">{{ c.name }}</span><span class="text-right text-ink-400">{{ c.character || '' }}</span></div>
            </div>
            <div v-for="u in units" :key="u.unit" class="mt-12">
                <p class="mb-4 text-xs tracking-[0.4em]" :style="{ color: u.color }">{{ u.unit }}</p>
                <div v-for="r in u.roles" :key="r.title" class="grid grid-cols-2 gap-6 py-1"><span class="text-left text-sm text-ink-400">{{ r.title }}</span><span class="text-right font-medium">{{ r.names.join('، ') }}</span></div>
            </div>
            <p class="mt-16 text-xs text-ink-500">© {{ fa(meta.year) }} — ساخته‌شده با سینه‌پروگرام</p>
        </div>

        <Teleport to="body">
            <div v-if="rolling" ref="stage" class="fixed inset-0 z-[60] overflow-hidden bg-black" @click="stop">
                <div class="pointer-events-none absolute inset-0 opacity-50"><CinemaScene variant="ambient" /></div>
                <div class="pointer-events-none absolute inset-x-0 top-0 z-10 h-40 bg-gradient-to-b from-black to-transparent"></div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-40 bg-gradient-to-t from-black to-transparent"></div>
                <div class="absolute inset-x-0 top-full" style="perspective: 900px">
                    <div ref="roll" class="mx-auto max-w-2xl px-6 text-center text-white will-change-transform">
                        <h2 class="bg-gradient-to-l from-gold-200 to-rose-300 bg-clip-text text-6xl font-black text-transparent">{{ meta.title }}</h2>
                        <div class="mt-24 space-y-12"><div v-for="b in top" :key="b.title"><p class="text-sm tracking-widest text-gold-300">{{ b.title }}</p><p v-for="n in b.names" :key="n" class="text-4xl font-bold">{{ n }}</p></div></div>
                        <div v-if="cast.length" class="mt-28"><p class="mb-8 text-sm tracking-[0.4em] text-gold-300">بازیگران</p>
                            <div v-for="(c, i) in cast" :key="i" class="grid grid-cols-2 gap-8 py-2 text-xl"><span class="text-left font-bold">{{ c.name }}</span><span class="text-right text-white/60">{{ c.character }}</span></div></div>
                        <div v-for="u in units" :key="u.unit" class="mt-24"><p class="mb-6 text-sm tracking-[0.4em]" :style="{ color: u.color }">{{ u.unit }}</p>
                            <div v-for="r in u.roles" :key="r.title" class="grid grid-cols-2 gap-8 py-1.5 text-lg"><span class="text-left text-white/50">{{ r.title }}</span><span class="text-right">{{ r.names.join('، ') }}</span></div></div>
                        <p class="mt-40 pb-40 text-white/40">پایان</p>
                    </div>
                </div>
                <p class="absolute bottom-4 left-1/2 z-20 -translate-x-1/2 text-xs text-white/30">برای خروج کلیک کنید</p>
            </div>
        </Teleport>
    </AppLayout>
</template>
