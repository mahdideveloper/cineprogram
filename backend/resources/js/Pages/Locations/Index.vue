<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import MapView from '@/Components/MapView.vue';
import Modal from '@/Components/Modal.vue';
import FileDrop from '@/Components/FileDrop.vue';
import Status from '@/Components/Status.vue';
import Icon from '@/Components/Icon.vue';
import Empty from '@/Components/Empty.vue';
import { money, ago } from '@/lib/fa';
const props = defineProps({ project: Object, locations: Array });
const filter = ref('all'), show = ref(false), map = ref(null);
const colors = { scouted: '#3fd5ff', approved: '#34d399', backup: '#ffb547', rejected: '#ff4f8b' };
const list = computed(() => props.locations.filter((l) => filter.value === 'all' || l.status === filter.value));
const markers = computed(() => list.value.map((l) => ({ id: l.id, lat: l.lat, lng: l.lng, color: colors[l.status], popup: `<b>${l.title}</b><br>${l.address || ''}` })));
const form = useForm({ title: '', address: '', lat: null, lng: null, notes: '', permit_status: 'none', rent_cost: null, files: [], for_approval: true });
const locate = () => navigator.geolocation?.getCurrentPosition((p) => { form.lat = +p.coords.latitude.toFixed(7); form.lng = +p.coords.longitude.toFixed(7); });
const submit = () => form.post(route('locations.store', props.project.id), { forceFormData: true });
</script>
<template>
    <Head title="بانک لوکیشن" />
    <AppLayout title="بانک لوکیشن" wide>
        <template #actions><button class="btn-primary" @click="show = true"><Icon name="pin" :size="16" />ثبت بازدید لوکیشن</button></template>
        <div class="grid gap-6 lg:grid-cols-5">
            <div class="glass h-[70vh] overflow-hidden lg:col-span-3"><MapView ref="map" :markers="markers" @open="(m) => router.visit(route('locations.show', [project.id, m.id]))" /></div>
            <div class="lg:col-span-2">
                <div class="mb-3 flex flex-wrap gap-1.5 text-xs">
                    <button v-for="(l, k) in { all: 'همه', scouted: 'بازدیدشده', approved: 'تأییدشده', backup: 'جایگزین', rejected: 'ردشده' }" :key="k" @click="filter = k" class="rounded-full border px-3 py-1" :class="filter === k ? 'border-gold-400/40 bg-gold-400/10 text-gold-200' : 'border-white/10 text-ink-400'">{{ l }}</button>
                </div>
                <Empty v-if="!list.length" icon="map" title="لوکیشنی ثبت نشده" text="لوکیشن‌یاب‌ها با پین GPS، عکس و یادداشت بازدیدها را ثبت می‌کنند و کارگردان نظر و تأیید می‌دهد." />
                <div class="max-h-[64vh] space-y-3 overflow-y-auto pl-1">
                    <Link v-for="l in list" :key="l.id" :href="route('locations.show', [project.id, l.id])" @mouseenter="l.lat && map?.flyTo(l.lat, l.lng)" class="glass flex gap-3 p-3 transition hover:border-white/15">
                        <img v-if="l.media[0]?.thumb_url" :src="l.media[0].thumb_url" class="size-20 shrink-0 rounded-xl object-cover" />
                        <div v-else class="grid size-20 shrink-0 place-items-center rounded-xl bg-white/5"><Icon name="pin" /></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2"><p class="truncate font-bold">{{ l.title }}</p><Status :value="l.status" /></div>
                            <p class="truncate text-xs text-ink-400">{{ l.address }}</p>
                            <p class="mt-1 text-[11px] text-ink-500">{{ l.creator?.name }} · {{ ago(l.created_at) }} · {{ l.media.length }} عکس · 💬 {{ l.comments_count }}</p>
                            <p v-if="l.rent_cost" class="text-[11px] text-emerald-300">{{ money(l.rent_cost) }}</p>
                        </div>
                    </Link>
                </div>
            </div>
        </div>
        <Modal :show="show" title="ثبت بازدید لوکیشن" wide @close="show = false">
            <form @submit.prevent="submit" class="grid gap-3 sm:grid-cols-2">
                <input v-model="form.title" class="input" placeholder="نام لوکیشن" /><input v-model="form.address" class="input" placeholder="آدرس" />
                <div class="h-64 overflow-hidden rounded-xl sm:col-span-2"><MapView picker :markers="form.lat ? [{ lat: form.lat, lng: form.lng, color: '#3fd5ff' }] : []" @pick="(p) => Object.assign(form, p)" /></div>
                <div class="flex items-center gap-2 text-xs text-ink-400 sm:col-span-2"><button type="button" class="btn-ghost btn-sm" @click="locate"><Icon name="pin" :size="14" />موقعیت فعلی من</button>یا روی نقشه کلیک کنید. اگر عکس‌ها GPS داشته باشند، خودکار پین می‌شود.</div>
                <textarea v-model="form.notes" rows="3" class="input sm:col-span-2" placeholder="یادداشت بازدید (نور، صدا، دسترسی، پارکینگ، برق…)"></textarea>
                <select v-model="form.permit_status" class="input"><option value="none">مجوز: لازم نیست / نامشخص</option><option value="requested">مجوز: درخواست‌شده</option><option value="granted">مجوز: صادرشده</option><option value="denied">مجوز: رد شده</option></select>
                <input v-model="form.rent_cost" type="number" class="input" placeholder="هزینه‌ی اجاره (تومان)" />
                <div class="sm:col-span-2"><FileDrop v-model="form.files" accept="image/*,video/*" label="عکس‌ها و ویدیوهای بازدید" /></div>
                <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" v-model="form.for_approval" />ارسال برای نظر و تأیید کارگردان</label>
                <button class="btn-primary sm:col-span-2" :disabled="form.processing">ثبت</button>
            </form>
        </Modal>
    </AppLayout>
</template>
