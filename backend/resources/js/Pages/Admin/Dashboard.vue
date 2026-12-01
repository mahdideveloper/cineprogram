<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Stat from '@/Components/Stat.vue';
import Status from '@/Components/Status.vue';
import { fa, num, money, jdate, jdatetime } from '@/lib/fa';
defineProps({ stats: Object, recentPayments: Array, endingContracts: Array });
</script>
<template>
    <Head title="مدیر کل" />
    <AppLayout title="پنل مدیر کل سینه‌پروگرام">
        <div class="mb-6 flex flex-wrap gap-2"><Link :href="route('admin.tenants')" class="btn-ghost">فضاهای کاری</Link><Link :href="route('admin.plans')" class="btn-ghost">پلن‌ها و قیمت‌ها</Link><Link :href="route('admin.backups')" class="btn-ghost">پشتیبان و بازیابی</Link></div>
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
            <Stat label="فضای کاری" :value="fa(stats.tenants)" icon="globe" /><Stat label="اشتراک فعال" :value="fa(stats.active)" icon="zap" tone="emerald" /><Stat label="کاربران" :value="num(stats.users)" icon="users" tone="violet" />
            <Stat label="پروژه‌ها" :value="fa(stats.projects)" icon="film" tone="cyan" /><Stat label="درآمد این ماه" :value="money(stats.revenue_month)" icon="wallet" tone="rose" /><Stat label="درآمد کل" :value="money(stats.revenue_total)" icon="chart" />
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <div class="glass overflow-x-auto"><h3 class="p-4 font-bold">آخرین پرداخت‌ها</h3><table class="table-cine"><tbody><tr v-for="p in recentPayments" :key="p.id"><td>{{ p.tenant }}</td><td>{{ money(p.amount / 10) }}</td><td><Status :value="p.status" /></td><td>{{ jdatetime(p.created_at) }}</td></tr></tbody></table></div>
            <div class="glass overflow-x-auto"><h3 class="p-4 font-bold">قراردادهای رو به پایان (۳۰ روز)</h3><table class="table-cine"><tbody><tr v-for="t in endingContracts" :key="t.id"><td>{{ t.name }}</td><td>{{ jdate(t.contract_ends_at) }}</td><td><Status :value="t.status" /></td></tr>
                <tr v-if="!endingContracts.length"><td class="py-6 text-center text-ink-500">موردی نیست</td></tr></tbody></table></div>
        </div>
    </AppLayout>
</template>
