<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import CinemaScene from '@/Components/three/CinemaScene.vue';
import Toast from '@/Components/Toast.vue';
import Icon from '@/Components/Icon.vue';
import { fa } from '@/lib/fa';

defineProps({ workspaces: Array });
const form = useForm({ name: '', slug: '' });
const submit = () => form.post(route('workspaces.store'));
</script>
<template>
    <Head title="فضای کاری" />
    <Toast />
    <div class="relative min-h-screen overflow-hidden px-4 py-16">
        <CinemaScene variant="ambient" />
        <div class="absolute inset-0 bg-ink-950/70"></div>
        <div class="relative mx-auto max-w-4xl">
            <h1 class="text-center text-4xl font-black">فضای کاری <span class="text-gradient">استودیوی</span> شما</h1>
            <p class="mt-3 text-center text-ink-300">هر شرکت تولید یا تهیه‌کننده یک فضای کاری مستقل دارد؛ پروژه‌ها، عوامل و اشتراک داخل آن است.</p>

            <div class="mt-10 grid gap-6 md:grid-cols-2">
                <form @submit.prevent="submit" class="glass-strong space-y-4 p-6">
                    <h2 class="flex items-center gap-2 font-bold"><Icon name="plus" />ساخت فضای کاری جدید</h2>
                    <div><label class="label">نام استودیو / شرکت</label><input v-model="form.name" class="input" placeholder="مثلاً فیلم‌سازان نور" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-300">{{ form.errors.name }}</p></div>
                    <div><label class="label">آدرس اختصاصی (اختیاری)</label>
                        <div class="flex items-center gap-2" dir="ltr"><input v-model="form.slug" class="input" placeholder="noor-films" /><span class="text-xs text-ink-400">.cineprogram.ir</span></div>
                        <p v-if="form.errors.slug" class="mt-1 text-xs text-rose-300">{{ form.errors.slug }}</p></div>
                    <button class="btn-primary w-full" :disabled="form.processing">ساخت و شروع دوره‌ی آزمایشی</button>
                </form>
                <div class="space-y-3">
                    <h2 class="font-bold text-ink-300">فضاهای کاری شما</h2>
                    <button v-for="w in workspaces" :key="w.id" @click="router.post(route('workspaces.switch', w.id))" class="glass flex w-full items-center gap-4 p-4 text-start transition hover:-translate-y-0.5 hover:border-gold-400/30">
                        <div class="grid size-12 place-items-center rounded-xl bg-gradient-to-br from-violet-400 to-rose-400 text-lg font-black">{{ w.name[0] }}</div>
                        <div class="flex-1"><p class="font-bold">{{ w.name }}</p><p class="text-xs text-ink-400">{{ fa(w.projects_count) }} پروژه · {{ { owner: 'مالک', admin: 'مدیر', member: 'عضو' }[w.role] }}</p></div>
                        <Icon name="chevron" />
                    </button>
                    <p v-if="!workspaces.length" class="rounded-xl border border-dashed border-white/10 p-6 text-center text-sm text-ink-400">هنوز عضو فضای کاری نیستید. یکی بسازید یا منتظر دعوت تهیه‌کننده بمانید.</p>
                </div>
            </div>
        </div>
    </div>
</template>
