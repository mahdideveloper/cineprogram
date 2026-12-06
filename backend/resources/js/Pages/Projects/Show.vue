<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import UnitOrbit from '@/Components/three/UnitOrbit.vue';
import Stat from '@/Components/Stat.vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Status from '@/Components/Status.vue';
import Empty from '@/Components/Empty.vue';
import { fa, money, jdate, jshort, ago, time } from '@/lib/fa';

const props = defineProps({ project: Object, overview: Object, stats: Object, units: Array, upcoming: Array, feed: Array, myApprovals: Array });
const view = ref('orbit');
const stageNames = { pre: 'پیش‌تولید', production: 'تولید', post: 'پس‌تولید', release: 'پخش', done: 'پایان' };
const order = ['pre', 'production', 'post', 'release'];
const stageIndex = computed(() => order.indexOf(props.project.stage));
const budgetPct = computed(() => props.stats.budget?.planned ? Math.round((props.stats.budget.spent / props.stats.budget.planned) * 100) : 0);
const openUnit = (u) => router.visit(route('units.show', [props.project.id, u.id]));
</script>

<template>
    <Head :title="project.title" />
    <AppLayout :title="project.title">
        <!-- Hero -->
        <section class="relative mb-8 overflow-hidden rounded-3xl border border-white/10 p-6 sm:p-8" :style="project.cover_url ? { background: `linear-gradient(90deg, rgba(7,7,12,.95), rgba(7,7,12,.55)), url(${project.cover_url}) center/cover` } : {}">
            <div v-if="!project.cover_url" class="absolute inset-0 bg-gradient-to-l from-gold-400/10 via-rose-400/5 to-violet-400/10"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="chip mb-3">{{ stageNames[project.stage] }}</p>
                    <h2 class="text-3xl font-black sm:text-5xl">{{ project.title }}</h2>
                    <p v-if="overview.logline" class="mt-3 text-ink-300">{{ overview.logline }}</p>
                    <p class="mt-3 text-xs text-ink-400" v-if="overview.starts_on">{{ jdate(overview.starts_on) }} تا {{ jdate(overview.ends_on) }}</p>
                </div>
                <div class="flex items-center gap-1">
                    <template v-for="(s, i) in order" :key="s">
                        <div class="flex flex-col items-center gap-1.5">
                            <div class="grid size-9 place-items-center rounded-full border text-xs font-bold transition"
                                :class="i < stageIndex ? 'border-emerald-400/50 bg-emerald-400/15 text-emerald-300' : i === stageIndex ? 'border-gold-400 bg-gold-400 text-ink-950 shadow-[0_0_24px_rgba(255,181,71,.6)]' : 'border-white/10 text-ink-500'">{{ fa(i + 1) }}</div>
                            <span class="text-[10px] text-ink-400">{{ stageNames[s] }}</span>
                        </div>
                        <div v-if="i < 3" class="mb-5 h-px w-6 sm:w-10" :class="i < stageIndex ? 'bg-emerald-400/50' : 'bg-white/10'"></div>
                    </template>
                </div>
            </div>
        </section>

        <!-- Stats -->
        <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-5" data-tour="stats">
            <Stat label="عوامل" :value="fa(stats.members)" icon="users" />
            <Stat label="تیکت‌های باز" :value="fa(stats.open_tickets)" icon="ticket" tone="rose" />
            <Stat label="منتظر تأیید" :value="fa(stats.pending_approvals)" icon="stamp" tone="violet" />
            <Stat label="روزهای فیلمبرداری" :value="`${fa(stats.shot_days)} / ${fa(stats.shoot_days)}`" icon="camera" tone="cyan" />
            <Stat v-if="stats.budget" label="مصرف بودجه" :value="fa(budgetPct) + '٪'" icon="wallet" tone="emerald" :hint="money(stats.budget.spent)" />
            <Stat v-else label="حضور امروز" :value="`${fa(stats.today_arrived)} / ${fa(stats.today_calls)}`" icon="clock" tone="emerald" />
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <!-- Units -->
            <section class="glass overflow-hidden xl:col-span-2" data-tour="orbit">
                <div class="flex items-center justify-between border-b border-white/5 px-5 py-4">
                    <h3 class="font-bold">واحدهای پروژه</h3>
                    <div class="flex gap-1 rounded-xl bg-white/5 p-1 text-xs">
                        <button @click="view = 'orbit'" class="rounded-lg px-3 py-1.5" :class="view === 'orbit' ? 'bg-gold-400/20 text-gold-200' : 'text-ink-400'">منظومه‌ی سه‌بعدی</button>
                        <button @click="view = 'grid'" class="rounded-lg px-3 py-1.5" :class="view === 'grid' ? 'bg-gold-400/20 text-gold-200' : 'text-ink-400'">کارت‌ها</button>
                    </div>
                </div>
                <div v-if="view === 'orbit'" class="relative h-[460px]">
                    <UnitOrbit :units="units" @open="openUnit" />
                    <div class="pointer-events-none absolute bottom-3 right-4 text-[11px] text-ink-400">حلقه‌ی داخلی: پیش‌تولید · میانی: تولید · بیرونی: پس‌تولید — اندازه‌ی هر سیاره = میزان فعالیت</div>
                </div>
                <div v-else class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Link v-for="u in units" :key="u.id" :href="route('units.show', [project.id, u.id])" class="group relative overflow-hidden rounded-2xl border border-white/5 bg-white/[.02] p-4 transition hover:-translate-y-0.5 hover:border-white/15">
                        <div class="absolute -top-8 -left-8 size-24 rounded-full opacity-25 blur-2xl transition group-hover:opacity-50" :style="{ background: u.color }"></div>
                        <div class="relative flex items-center gap-2"><span class="size-2.5 rounded-full" :style="{ background: u.color }"></span><p class="font-bold">{{ u.title }}</p></div>
                        <div class="relative mt-3 flex items-center gap-2 text-xs text-ink-400" v-if="u.head"><Avatar :user="u.head" :size="22" />{{ u.head.name }}</div>
                        <div class="relative mt-3 flex gap-3 text-[11px] text-ink-300">
                            <span>{{ fa(u.members_count) }} نفر</span><span :class="u.open_tickets ? 'text-rose-300' : ''">{{ fa(u.open_tickets) }} تیکت</span><span>{{ fa(u.week_reports) }} گزارش هفته</span>
                        </div>
                        <div class="relative mt-3 h-1 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full" :style="{ width: u.progress + '%', background: u.color }"></div></div>
                    </Link>
                </div>
            </section>

            <!-- Approvals -->
            <section class="glass p-5">
                <div class="mb-4 flex items-center justify-between"><h3 class="font-bold">منتظر تأیید شما</h3><Link :href="route('approvals.index', project.id)" class="text-xs text-gold-300">همه</Link></div>
                <div class="space-y-2">
                    <Link v-for="a in myApprovals" :key="a.id" :href="route('approvals.index', project.id)" class="flex items-center gap-3 rounded-xl border border-white/5 p-3 hover:bg-white/5">
                        <Avatar :user="a.requester" :size="32" />
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ a.title }}</p><p class="text-[11px] text-ink-400">{{ a.requester?.name }} · {{ a.type }} · {{ ago(a.created_at) }}</p></div>
                        <span v-if="a.urgent" class="chip !border-rose-400/30 !text-rose-300">فوری</span>
                    </Link>
                    <p v-if="!myApprovals.length" class="py-8 text-center text-sm text-ink-400">موردی منتظر شما نیست ✨</p>
                </div>

                <h3 class="mt-6 mb-3 font-bold">روزهای فیلمبرداری پیش رو</h3>
                <div class="space-y-2">
                    <div v-for="d in upcoming" :key="d.id" class="flex items-center gap-3 rounded-xl bg-white/[.03] p-3">
                        <div class="grid size-11 place-items-center rounded-xl bg-gradient-to-br from-cyan-400/25 to-violet-400/20 text-sm font-black">{{ fa(d.day_number) }}</div>
                        <div class="flex-1"><p class="text-sm">{{ jshort(d.date) }}</p><p class="text-[11px] text-ink-400">{{ d.location?.title || 'لوکیشن نامشخص' }} · {{ fa(d.strips_count) }} سکانس · کال {{ time(d.general_call) }}</p></div>
                        <Status :value="d.status" />
                    </div>
                    <p v-if="!upcoming.length" class="text-sm text-ink-400">هنوز روز فیلمبرداری برنامه‌ریزی نشده.</p>
                </div>
            </section>
        </div>

        <!-- Feed -->
        <section class="glass mt-6 p-5">
            <h3 class="mb-4 font-bold">آخرین گزارش‌های واحدها</h3>
            <Empty v-if="!feed.length" icon="report" title="هنوز گزارشی ثبت نشده" />
            <div class="grid gap-3 md:grid-cols-2">
                <Link v-for="r in feed" :key="r.id" :href="route('reports.show', [project.id, r.id])" class="flex gap-3 rounded-xl border border-white/5 p-3 transition hover:bg-white/5">
                    <Avatar :user="r.author" :size="36" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2"><p class="truncate text-sm font-medium">{{ r.title }}</p><span v-if="r.urgent" class="chip !text-rose-300">فوری</span></div>
                        <p class="mt-0.5 text-[11px] text-ink-400"><span :style="{ color: r.unit?.color }">●</span> {{ r.unit?.title }} · {{ r.author?.name }} · {{ ago(r.created_at) }}</p>
                    </div>
                    <Status :value="r.status" />
                </Link>
            </div>
        </section>
    </AppLayout>
</template>
