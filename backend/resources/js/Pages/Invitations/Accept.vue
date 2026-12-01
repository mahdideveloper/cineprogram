<script setup>
import { Head, router } from '@inertiajs/vue3';
import CinemaScene from '@/Components/three/CinemaScene.vue';
defineProps({ token: String, project: String, workspace: String, matches: Boolean });
</script>
<template>
    <Head title="دعوت به پروژه" />
    <div class="relative grid min-h-screen place-items-center px-4">
        <CinemaScene variant="ambient" />
        <div class="glass-strong relative w-full max-w-md p-8 text-center">
            <p class="text-sm text-ink-400">{{ workspace }}</p>
            <h1 class="mt-2 text-2xl font-black">دعوت به پروژه‌ی «<span class="text-gradient">{{ project }}</span>»</h1>
            <p v-if="!matches" class="mt-4 text-sm text-rose-300">این دعوت‌نامه برای شماره‌ی دیگری ارسال شده است. با همان شماره وارد شوید.</p>
            <button v-else class="btn-primary mt-6 w-full" @click="router.post(route('invitations.accept', token))">پذیرفتن و ورود به پروژه</button>
        </div>
    </div>
</template>
