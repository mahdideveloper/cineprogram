<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Field from '@/Components/Field.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ units: Array });
const form = useForm({ title: '', type: 'feature', logline: '', starts_on: '', ends_on: '', units: props.units.map((u) => u.key) });
const stages = { pre: 'پیش‌تولید', production: 'تولید', post: 'پس‌تولید' };
const toggle = (k) => (form.units = form.units.includes(k) ? form.units.filter((x) => x !== k) : [...form.units, k]);
</script>
<template>
    <Head title="پروژه‌ی جدید" />
    <AppLayout title="پروژه‌ی جدید">
        <form @submit.prevent="form.post(route('projects.store'))" class="grid gap-6 lg:grid-cols-5">
            <div class="glass space-y-4 p-6 lg:col-span-2">
                <Field label="نام پروژه" :error="form.errors.title"><input v-model="form.title" class="input" placeholder="مثلاً «آخرین قاب»" /></Field>
                <Field label="نوع"><select v-model="form.type" class="input">
                    <option value="feature">فیلم سینمایی</option><option value="series">سریال</option><option value="short">فیلم کوتاه</option><option value="documentary">مستند</option><option value="commercial">تبلیغاتی</option></select></Field>
                <Field label="خلاصه‌ی یک‌خطی (لاگ‌لاین)"><textarea v-model="form.logline" rows="3" class="input"></textarea></Field>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="شروع"><input v-model="form.starts_on" type="date" class="input" /></Field>
                    <Field label="پایان" :error="form.errors.ends_on"><input v-model="form.ends_on" type="date" class="input" /></Field>
                </div>
                <button class="btn-primary w-full" :disabled="form.processing"><Icon name="sparkles" />ساخت پروژه با واحدهای استاندارد</button>
            </div>
            <div class="glass p-6 lg:col-span-3">
                <h3 class="font-bold">واحدهای پروژه</h3>
                <p class="mb-4 text-xs text-ink-400">همه‌ی واحدهای استاندارد فیلم با زیرگروه‌ها و نقش‌ها ساخته می‌شوند. بعداً هم می‌توانید واحد اضافه یا غیرفعال کنید.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <button v-for="u in units" :key="u.key" type="button" @click="toggle(u.key)" class="flex items-center gap-3 rounded-xl border p-3 text-start text-sm transition"
                        :class="form.units.includes(u.key) ? 'border-white/15 bg-white/5' : 'border-white/5 opacity-40'">
                        <span class="size-3 rounded-full" :style="{ background: u.color, boxShadow: `0 0 14px ${u.color}` }"></span>
                        <span class="flex-1">{{ u.title }}</span>
                        <span class="text-[10px] text-ink-400">{{ u.stages.map((s) => stages[s]).join('، ') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
