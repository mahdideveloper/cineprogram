<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref, onMounted, nextTick } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Icon from '@/Components/Icon.vue';
import { fa } from '@/lib/fa';
import { quickStart, roles, sections, unitGuides, moduleGuides, commonUnitTabs, mobileGuide, faq } from '@/lib/guide';

const props = defineProps({ topic: String, units: Array });
const stageTitles = { pre: 'پیش‌تولید', production: 'تولید', post: 'پس‌تولید' };
const tabs = [
    { key: 'start', label: 'شروع سریع', icon: 'zap' },
    { key: 'roles', label: 'آموزش نقش‌ها', icon: 'users' },
    { key: 'sections', label: 'بخش‌های برنامه', icon: 'layers' },
    { key: 'units', label: 'واحدهای فیلم', icon: 'film' },
    { key: 'mobile', label: 'اپ موبایل', icon: 'phone' },
    { key: 'faq', label: 'پرسش‌های متداول', icon: 'help' },
];
const tab = ref('start');
const open = ref(null);
const q = ref('');
const role = ref('producer');

const has = (...texts) => !q.value.trim() || texts.flat().join(' ').includes(q.value.trim());
const fSections = computed(() => sections.filter((s) => has(s.title, s.summary, s.features)));
const fUnits = computed(() => props.units.filter((u) => has(u.title, u.head, Object.keys(u.groups), Object.values(u.groups), unitGuides[u.key]?.duties || [], Object.values(u.modules))));
const fFaq = computed(() => faq.filter(([a, b]) => has(a, b)));
const currentRole = computed(() => roles.find((r) => r.key === role.value));
const onSearch = () => { if (!q.value.trim()) return; if (['start', 'mobile', 'roles'].includes(tab.value)) tab.value = 'sections'; };

onMounted(async () => {
    const t = props.topic;
    if (!t) return;
    if (t.startsWith('unit:')) { tab.value = 'units'; open.value = t; }
    else if (roles.some((r) => r.key === t)) { tab.value = 'roles'; role.value = t; }
    else if (sections.some((s) => s.route === t)) { tab.value = 'sections'; open.value = t; }
    await nextTick();
    document.getElementById('h-' + open.value)?.scrollIntoView({ block: 'start', behavior: 'smooth' });
});
</script>

<template>
    <Head title="راهنما و آموزش" />
    <AppLayout title="راهنما و آموزش">
        <section class="relative mb-6 overflow-hidden rounded-3xl border border-white/10 p-6 sm:p-8">
            <div class="absolute inset-0 opacity-40" style="background: radial-gradient(circle at 85% 10%, rgba(255,181,71,.35), transparent 50%), radial-gradient(circle at 10% 90%, rgba(167,139,250,.25), transparent 50%)"></div>
            <div class="relative">
                <h2 class="text-2xl font-black sm:text-3xl">راهنمای <span class="text-gradient">سینه‌پروگرام</span></h2>
                <p class="mt-2 max-w-2xl text-sm leading-7 text-ink-300">آموزش کامل هر بخش، هر نقش و هر واحد فیلم. در هر صفحه‌ی برنامه هم دکمه‌ی <Icon name="help" :size="14" class="inline" /> بالای صفحه تور تعاملی همان صفحه را اجرا می‌کند.</p>
                <div class="mt-5 flex max-w-xl items-center gap-2">
                    <div class="relative flex-1"><input v-model="q" @input="onSearch" class="input !pr-10" placeholder="جستجو: آفیش، استریپ‌بورد، فیلمبرداری، تنخواه…" /><Icon name="search" :size="16" class="absolute top-3 right-3 text-ink-400" /></div>
                </div>
            </div>
        </section>

        <Tabs :tabs="tabs" v-model="tab" class="mb-6" />

        <!-- Quick start -->
        <div v-if="tab === 'start'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div v-for="(s, i) in quickStart" :key="i" class="glass p-5">
                <div class="mb-3 flex items-center gap-3"><span class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-gold-400 to-rose-400 font-black text-ink-950">{{ fa(i + 1) }}</span><h3 class="font-bold">{{ s.title }}</h3></div>
                <p class="text-sm leading-7 text-ink-300">{{ s.body }}</p>
            </div>
            <div class="glass p-5 md:col-span-2 xl:col-span-3">
                <h3 class="mb-3 font-bold">ساختار یک پروژه</h3>
                <div class="grid gap-3 text-sm sm:grid-cols-3">
                    <div v-for="(t, k) in stageTitles" :key="k" class="rounded-xl bg-white/[.03] p-4">
                        <p class="mb-2 font-bold text-gold-200">{{ t }}</p>
                        <p class="leading-7 text-ink-300">{{ units.filter((u) => u.stages.includes(k)).map((u) => u.title).join('، ') }}</p>
                    </div>
                </div>
                <p class="mt-4 text-sm leading-7 text-ink-300">هر واحد سه سطح دارد: سرپرست واحد ← سرپرست زیرگروه ← اعضا. درخواست‌ها از همین مسیر بالا می‌روند و بعد به بازبین (کارگردان یا مدیر تولید) و تهیه‌کننده می‌رسند.</p>
            </div>
        </div>

        <!-- Roles -->
        <div v-else-if="tab === 'roles'" class="grid gap-6 lg:grid-cols-4">
            <div class="space-y-1">
                <button v-for="r in roles" :key="r.key" @click="role = r.key" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-start text-sm transition" :class="role === r.key ? 'bg-gold-400/15 text-gold-200' : 'text-ink-300 hover:bg-white/5'"><Icon :name="r.icon" :size="16" />{{ r.title }}</button>
            </div>
            <div v-if="currentRole" class="glass p-6 lg:col-span-3">
                <h3 class="text-xl font-black">آموزش {{ currentRole.title }}</h3>
                <p class="mt-2 text-sm leading-7 text-ink-300">{{ currentRole.intro }}</p>
                <ol class="mt-6 space-y-4">
                    <li v-for="([t, d], i) in currentRole.steps" :key="i" class="flex gap-4">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full border border-gold-400/40 text-xs font-bold text-gold-300">{{ fa(i + 1) }}</span>
                        <div><p class="font-bold">{{ t }}</p><p class="text-sm leading-7 text-ink-300">{{ d }}</p></div>
                    </li>
                </ol>
                <div class="mt-6 rounded-xl bg-white/[.03] p-4 text-sm"><p class="mb-2 font-bold">چه چیزهایی را می‌بیند</p><div class="flex flex-wrap gap-2"><span v-for="x in currentRole.sees" :key="x" class="chip">{{ x }}</span></div></div>
            </div>
        </div>

        <!-- Sections -->
        <div v-else-if="tab === 'sections'" class="grid gap-4 md:grid-cols-2">
            <p v-if="!fSections.length" class="text-sm text-ink-400">موردی پیدا نشد.</p>
            <article v-for="s in fSections" :key="s.route" :id="'h-' + s.route" class="glass scroll-mt-20 p-5" :class="open === s.route ? 'ring-2 ring-gold-400/60' : ''">
                <div class="mb-2 flex items-center gap-3"><span class="grid size-9 place-items-center rounded-xl bg-white/5 text-gold-300"><Icon :name="s.icon" /></span><h3 class="font-bold">{{ s.title }}</h3></div>
                <p class="text-sm leading-7 text-ink-300">{{ s.summary }}</p>
                <ul class="mt-3 list-disc space-y-1 pr-5 text-sm leading-7 text-ink-200"><li v-for="f in s.features" :key="f">{{ f }}</li></ul>
                <p v-if="s.tour?.length" class="mt-3 text-xs text-ink-400"><Icon name="play" :size="12" class="inline" /> تور تعاملی دارد: در صفحه‌ی «{{ s.title }}» دکمه‌ی ؟ را بزنید.</p>
            </article>
        </div>

        <!-- Units -->
        <div v-else-if="tab === 'units'" class="space-y-8">
            <div class="glass p-5 text-sm leading-7">
                <p class="mb-2 font-bold">تب‌های مشترک همه‌ی واحدها</p>
                <div class="grid gap-2 md:grid-cols-2"><div v-for="[t, d] in commonUnitTabs" :key="t"><span class="font-medium text-gold-200">{{ t }}:</span> <span class="text-ink-300">{{ d }}</span></div></div>
            </div>
            <div v-for="(t, k) in stageTitles" :key="k" v-show="fUnits.some((u) => u.stages[0] === k)">
                <h3 class="mb-3 text-sm font-bold tracking-widest text-ink-400">{{ t }}</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <article v-for="u in fUnits.filter((x) => x.stages[0] === k)" :key="u.key" :id="'h-unit:' + u.key" class="glass scroll-mt-20 p-5" :class="open === 'unit:' + u.key ? 'ring-2 ring-gold-400/60' : ''">
                        <div class="mb-3 flex items-center gap-3">
                            <span class="size-3 rounded-full" :style="{ background: u.color, boxShadow: `0 0 12px ${u.color}` }"></span>
                            <h4 class="font-bold">{{ u.title }}</h4>
                            <span class="chip">سرپرست: {{ u.head }}</span>
                        </div>
                        <template v-if="unitGuides[u.key]">
                            <ul class="list-disc space-y-1 pr-5 text-sm leading-7 text-ink-200"><li v-for="d in unitGuides[u.key].duties" :key="d">{{ d }}</li></ul>
                            <p class="mt-2 text-sm leading-7 text-ink-300">{{ unitGuides[u.key].tips }}</p>
                        </template>
                        <div v-if="Object.keys(u.modules).length" class="mt-3 space-y-2">
                            <div v-for="(title, mk) in u.modules" :key="mk" class="rounded-xl bg-white/[.03] p-3 text-sm"><p class="font-medium text-gold-200">{{ title }}</p><p class="leading-7 text-ink-300">{{ moduleGuides[mk] }}</p></div>
                        </div>
                        <div class="mt-3 text-xs leading-6 text-ink-400">
                            <p v-for="(roles, g) in u.groups" :key="g"><span class="text-ink-300">{{ g }}:</span> {{ roles.join('، ') }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <!-- Mobile -->
        <div v-else-if="tab === 'mobile'" class="grid gap-4 md:grid-cols-2">
            <div v-for="[t, d] in mobileGuide" :key="t" class="glass p-5"><p class="mb-2 font-bold">{{ t }}</p><p class="text-sm leading-7 text-ink-300">{{ d }}</p></div>
        </div>

        <!-- FAQ -->
        <div v-else class="space-y-3">
            <details v-for="[a, b] in fFaq" :key="a" class="glass group p-5">
                <summary class="cursor-pointer list-none font-bold">{{ a }}</summary>
                <p class="mt-3 text-sm leading-7 text-ink-300">{{ b }}</p>
            </details>
        </div>
    </AppLayout>
</template>
