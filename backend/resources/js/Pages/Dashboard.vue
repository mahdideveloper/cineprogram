<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TiltCard from '@/Components/three/TiltCard.vue';
import Icon from '@/Components/Icon.vue';
import Empty from '@/Components/Empty.vue';
import Stat from '@/Components/Stat.vue';
import { fa, jdate, jdatetime } from '@/lib/fa';

defineProps({ projects: Array, pendingApprovals: Number, nextCall: Object, canCreate: Boolean });
const page = usePage();
const types = { feature: 'سینمایی', short: 'کوتاه', series: 'سریال', documentary: 'مستند', commercial: 'تبلیغاتی' };
const stages = { pre: 'پیش‌تولید', production: 'تولید', post: 'پس‌تولید', release: 'پخش', done: 'پایان‌یافته' };
const hour = new Date().getHours();
const greet = hour < 12 ? 'صبح بخیر' : hour < 18 ? 'روز بخیر' : 'شب بخیر';
const posterBg = (i) => [`linear-gradient(160deg,#ffb547,#ff4f8b 60%,#2b1240)`, `linear-gradient(160deg,#3fd5ff,#8b7bff 60%,#14123a)`, `linear-gradient(160deg,#8b7bff,#ff4f8b 60%,#2a0f1f)`, `linear-gradient(160deg,#34d399,#0ea5e9 60%,#0b1d2a)`][i % 4];
</script>

<template>
    <Head title="پروژه‌ها" />
    <AppLayout title="پروژه‌ها">
        <template #actions>
            <Link v-if="canCreate" :href="route('projects.create')" class="btn-primary"><Icon name="plus" :size="16" />پروژه‌ی جدید</Link>
        </template>

        <section class="mb-8">
            <p class="text-sm text-ink-400">{{ greet }}،</p>
            <h2 class="mt-1 text-3xl font-black sm:text-4xl">{{ page.props.auth.user.name }} <span class="text-gradient">آماده‌ی فیلمبرداری؟</span></h2>
        </section>

        <div class="mb-10 grid gap-4 sm:grid-cols-3">
            <Stat label="پروژه‌های فعال" :value="fa(projects.length)" icon="film" />
            <Stat label="منتظر تأیید شما" :value="fa(pendingApprovals)" icon="stamp" tone="rose" />
            <Stat label="آفیش بعدی شما" :value="nextCall ? jdatetime(nextCall.call_at) : '—'" icon="clock" tone="cyan" :hint="nextCall?.shoot_day?.project?.title || nextCall?.shootDay?.project?.title" />
        </div>

        <Empty v-if="!projects.length" icon="film" title="هنوز پروژه‌ای ندارید" text="اولین پروژه را بسازید؛ همه‌ی واحدهای استاندارد فیلم، زیرگروه‌ها و نقش‌ها خودکار ساخته می‌شوند.">
            <Link v-if="canCreate" :href="route('projects.create')" class="btn-primary mt-2">ساخت اولین پروژه</Link>
        </Empty>

        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <TiltCard v-for="(p, i) in projects" :key="p.id" class="rounded-3xl">
                <Link :href="route('projects.show', p.id)" class="group relative block h-80 overflow-hidden rounded-3xl border border-white/10" :style="{ background: p.cover_url ? `url(${p.cover_url}) center/cover` : posterBg(i) }">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/40 to-transparent"></div>
                    <div class="absolute top-4 right-4 flex gap-2"><span class="chip !bg-black/40 backdrop-blur">{{ types[p.type] }}</span><span class="chip !bg-black/40 backdrop-blur">{{ stages[p.stage] }}</span></div>
                    <div class="absolute inset-x-0 bottom-0 p-6" style="transform: translateZ(40px)">
                        <h3 class="text-2xl font-black drop-shadow-lg">{{ p.title }}</h3>
                        <p v-if="p.logline" class="mt-2 line-clamp-2 text-sm text-ink-200">{{ p.logline }}</p>
                        <div class="mt-4 flex items-center gap-4 text-xs text-ink-300">
                            <span class="flex items-center gap-1"><Icon name="users" :size="14" />{{ fa(p.members_count) }} نفر</span>
                            <span class="flex items-center gap-1"><Icon name="layers" :size="14" />{{ fa(p.units_count) }} واحد</span>
                            <span v-if="p.starts_on" class="flex items-center gap-1"><Icon name="calendar" :size="14" />{{ jdate(p.starts_on) }}</span>
                        </div>
                    </div>
                </Link>
            </TiltCard>
        </div>
    </AppLayout>
</template>
