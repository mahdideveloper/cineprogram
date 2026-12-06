<script setup>
import { Link, usePage, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Toast from '@/Components/Toast.vue';
import Tour from '@/Components/Tour.vue';
import { sectionFor } from '@/lib/guide';
import { fa } from '@/lib/fa';

const props = defineProps({ title: String, wide: Boolean });
const page = usePage();
const user = computed(() => page.props.auth.user);
const project = computed(() => page.props.project);
const open = ref(false);
const stageTitles = { pre: 'پیش‌تولید', production: 'تولید', post: 'پس‌تولید' };
const unitsByStage = computed(() => {
    const out = { pre: [], production: [], post: [] };
    (project.value?.units || []).forEach((u) => out[(u.stages || ['pre'])[0]]?.push(u));
    return out;
});
const isActive = (name, params) => route().current(name, params);
const projectNav = computed(() => {
    if (!project.value) return [];
    const p = project.value.id, c = project.value.can;
    return [
        { name: 'projects.show', label: 'داشبورد پروژه', icon: 'home' },
        { name: 'chat.index', label: 'پیام‌رسان', icon: 'chat' },
        { name: 'approvals.index', label: 'تأییدها', icon: 'stamp' },
        { name: 'schedule.index', label: 'برنامه‌ریزی و گانت', icon: 'gantt', show: c.schedule },
        { name: 'stripboard.index', label: 'استریپ‌بورد', icon: 'strip', show: c.schedule },
        { name: 'calltimes.index', label: 'آفیش و حضور', icon: 'clock' },
        { name: 'locations.index', label: 'بانک لوکیشن', icon: 'map' },
        { name: 'scripts.index', label: 'فیلمنامه و بریک‌داون', icon: 'script' },
        { name: 'budget.index', label: 'بودجه و هزینه', icon: 'wallet', show: c.finance },
        { name: 'members.index', label: 'عوامل', icon: 'users' },
        { name: 'credits.index', label: 'تیتراژ', icon: 'star' },
        { name: 'projects.settings', label: 'تنظیمات پروژه', icon: 'settings', show: c.manage },
    ].filter((i) => i.show !== false && route().has(i.name)).map((i) => ({ ...i, href: route(i.name, p) }));
});
const helpOpen = ref(false);
const currentSection = computed(() => { try { return sectionFor(route().current()); } catch { return null; } });
const startTour = () => { helpOpen.value = false; dispatchEvent(new Event('cineprogram:tour')); };
const switchTenant = (id) => router.post(route('workspaces.switch', id));
</script>

<template>
    <div class="grain min-h-screen">
        <Toast />
        <Tour />
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="absolute -top-40 right-[-10%] size-[42rem] rounded-full bg-gold-400/[.07] blur-3xl"></div>
            <div class="absolute bottom-[-20%] left-[-10%] size-[40rem] rounded-full bg-violet-400/[.07] blur-3xl"></div>
            <div class="absolute top-1/3 left-1/3 size-[26rem] rounded-full bg-rose-400/[.05] blur-3xl"></div>
        </div>

        <!-- Sidebar -->
        <aside :class="open ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'" class="fixed inset-y-0 right-0 z-40 flex w-72 flex-col border-l border-white/5 bg-ink-950/85 backdrop-blur-2xl transition-transform">
            <Link :href="route('dashboard')" class="flex items-center gap-3 px-5 py-5" data-tour="brand">
                <img src="/favicon.svg" class="size-9 animate-[spin_12s_linear_infinite]" alt="" />
                <div><p class="text-lg font-black tracking-tight">سینه‌<span class="text-gradient">پروگرام</span></p><p class="text-[10px] text-ink-400">مدیریت هوشمند تولید فیلم</p></div>
            </Link>

            <div v-if="page.props.tenant" class="mx-4 mb-3" data-tour="tenant">
                <select class="input !py-2 text-xs" :value="page.props.tenant.id" @change="switchTenant($event.target.value)">
                    <option v-for="t in page.props.tenants" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-6">
                <div v-if="!project">
                    <Link :href="route('dashboard')" class="nav-item" :class="{ active: isActive('dashboard') }"><Icon name="film" />پروژه‌ها</Link>
                    <Link v-if="route().has('billing.index')" :href="route('billing.index')" class="nav-item" :class="{ active: isActive('billing.*') }" data-tour="nav-billing"><Icon name="wallet" />اشتراک و پرداخت</Link>
                    <Link v-if="route().has('backups.index')" :href="route('backups.index')" class="nav-item" :class="{ active: isActive('backups.*') }" data-tour="nav-backups"><Icon name="db" />پشتیبان و خروجی</Link>
                    <Link :href="route('help')" class="nav-item" :class="{ active: isActive('help') }"><Icon name="book" />راهنما و آموزش</Link>
                    <div v-if="user?.is_super_admin" data-tour="nav-admin">
                        <p class="mt-5 mb-1.5 px-3 text-[10px] font-bold tracking-widest text-ink-500">مدیر کل</p>
                        <Link :href="route('admin.dashboard')" class="nav-item" :class="{ active: isActive('admin.dashboard') }"><Icon name="crown" />داشبورد</Link>
                        <Link :href="route('admin.tenants')" class="nav-item" :class="{ active: isActive('admin.tenants') }"><Icon name="globe" />فضاهای کاری</Link>
                        <Link :href="route('admin.plans')" class="nav-item" :class="{ active: isActive('admin.plans') }"><Icon name="wallet" />پلن‌ها و قیمت‌ها</Link>
                        <Link :href="route('admin.backups')" class="nav-item" :class="{ active: isActive('admin.backups') }"><Icon name="db" />پشتیبان سیستم</Link>
                    </div>
                </div>
                <template v-else>
                    <div>
                        <Link :href="route('dashboard')" class="mb-2 flex items-center gap-2 px-3 text-xs text-ink-400 hover:text-gold-300"><Icon name="chevron" :size="14" class="rotate-180" />همه‌ی پروژه‌ها</Link>
                        <div class="glass mb-3 flex items-center gap-3 p-3" data-tour="project-card">
                            <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-gold-400 to-rose-400 font-black text-ink-950">{{ project.title[0] }}</div>
                            <div class="min-w-0"><p class="truncate text-sm font-bold">{{ project.title }}</p><p class="truncate text-[11px] text-ink-400">{{ project.me.map((m) => m.role).filter((v, i, a) => a.indexOf(v) === i).join('، ') }}</p></div>
                        </div>
                        <Link v-for="n in projectNav" :key="n.name" :href="n.href" :data-tour="'nav-' + n.name.split('.')[0]" class="nav-item" :class="{ active: isActive(n.name + '*') || isActive(n.name) }"><Icon :name="n.icon" />{{ n.label }}</Link>
                    </div>
                    <Link :href="route('help')" class="nav-item"><Icon name="book" />راهنما و آموزش</Link>
                    <div data-tour="nav-units" class="space-y-6">
                    <div v-for="(units, stage) in unitsByStage" :key="stage" v-show="units.length">
                        <p class="mb-1.5 px-3 text-[10px] font-bold tracking-widest text-ink-500">{{ stageTitles[stage] }}</p>
                        <Link v-for="u in units" :key="u.id" :href="route('units.show', [project.id, u.id])" class="nav-item !py-1.5" :class="{ active: isActive('units.show', [project.id, u.id]) }">
                            <span class="size-2 rounded-full" :style="{ background: u.color, boxShadow: `0 0 12px ${u.color}` }"></span>{{ u.title }}
                        </Link>
                    </div>
                    </div>
                </template>
            </nav>

            <div class="border-t border-white/5 p-3">
                <div class="flex items-center gap-3 rounded-xl p-2" data-tour="me">
                    <Avatar :user="user" :size="36" />
                    <Link :href="route('account.edit')" class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ user?.name }}</p><p class="text-[11px] text-ink-400" dir="ltr">{{ fa(user?.phone) }}</p></Link>
                    <Link :href="route('logout')" method="post" as="button" class="rounded-lg p-2 text-ink-400 hover:bg-white/5 hover:text-rose-300" title="خروج"><Icon name="logout" /></Link>
                </div>
            </div>
        </aside>
        <div v-if="open" class="fixed inset-0 z-30 bg-black/50 lg:hidden" @click="open = false"></div>

        <!-- Main -->
        <div class="lg:pr-72">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-white/5 bg-ink-950/70 px-4 py-3 backdrop-blur-xl sm:px-8">
                <button class="rounded-lg p-2 hover:bg-white/5 lg:hidden" @click="open = !open"><Icon name="menu" /></button>
                <h1 class="truncate text-base font-bold sm:text-lg">{{ title }}</h1>
                <div class="flex-1"></div>
                <div class="flex items-center gap-2" data-tour="actions"><slot name="actions" /></div>
                <div class="relative" data-tour="help">
                    <button class="rounded-xl border border-white/10 p-2.5 hover:bg-white/5" title="راهنما" @click="helpOpen = !helpOpen"><Icon name="help" /></button>
                    <div v-if="helpOpen" class="fixed inset-0 z-40" @click="helpOpen = false"></div>
                    <div v-if="helpOpen" class="glass-strong absolute left-0 top-12 z-50 w-64 p-2 text-sm shadow-2xl">
                        <button v-if="currentSection?.tour" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start hover:bg-white/5" @click="startTour"><Icon name="play" :size="16" />تور تعاملی این صفحه</button>
                        <Link v-if="currentSection" :href="route('help', { topic: currentSection.route })" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-white/5"><Icon name="book" :size="16" />راهنمای «{{ currentSection.title }}»</Link>
                        <Link :href="route('help')" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-white/5"><Icon name="help" :size="16" />همه‌ی آموزش‌ها</Link>
                    </div>
                </div>
                <Link :href="route('notifications.index')" class="relative rounded-xl border border-white/10 p-2.5 hover:bg-white/5" data-tour="bell">
                    <Icon name="bell" />
                    <span v-if="page.props.auth.unread" class="absolute -top-1 -left-1 grid min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold">{{ fa(page.props.auth.unread) }}</span>
                </Link>
            </header>
            <div v-if="page.props.tenant?.read_only" class="mx-4 mt-4 rounded-xl border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-sm text-amber-200 sm:mx-8">
                این فضای کاری فقط‌خواندنی است (اشتراک یا قرارداد به پایان رسیده). برای ادامه‌ی کار، اشتراک را تمدید کنید یا خروجی کامل پروژه را دریافت کنید.
            </div>
            <main data-tour="main" class="px-4 py-6 sm:px-8" :class="wide ? '' : 'mx-auto max-w-7xl'"><slot /></main>
        </div>
    </div>
</template>

<style scoped>
@reference "../../css/app.css";
.nav-item { @apply mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-ink-300 transition hover:bg-white/5 hover:text-ink-100; }
.nav-item.active { @apply bg-gradient-to-l from-gold-400/15 to-transparent text-gold-200; box-shadow: inset -2px 0 0 var(--color-gold-400); }
</style>
