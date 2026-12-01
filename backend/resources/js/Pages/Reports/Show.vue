<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Status from '@/Components/Status.vue';
import Icon from '@/Components/Icon.vue';
import ApprovalChain from '@/Components/ApprovalChain.vue';
import CommentThread from '@/Components/CommentThread.vue';
import { fa, jdatetime } from '@/lib/fa';
const props = defineProps({ project: Object, report: Object, comments: Array, canAct: Boolean });
const icons = { location: 'pin', scene: 'film', cast: 'star', shoot_day: 'calendar' };
</script>
<template>
    <Head :title="report.title" />
    <AppLayout :title="report.title">
        <Link :href="route('units.show', [project.id, report.unit.id])" class="mb-4 inline-flex items-center gap-1 text-sm text-ink-400 hover:text-gold-300"><Icon name="chevron" :size="14" class="rotate-180" />{{ report.unit.title }}</Link>
        <div class="grid gap-6 lg:grid-cols-3">
            <article class="glass p-6 lg:col-span-2">
                <div class="flex items-center gap-3"><Avatar :user="report.author" :size="44" /><div class="flex-1"><p class="font-bold">{{ report.author?.name }}</p><p class="text-xs text-ink-400">{{ report.author?.title }} · {{ jdatetime(report.created_at) }}</p></div><Status :value="report.status" /></div>
                <h2 class="mt-5 text-2xl font-black">{{ report.title }}</h2>
                <p class="mt-4 whitespace-pre-line leading-8 text-ink-200">{{ report.body }}</p>
                <div v-if="report.progress !== null" class="mt-4 flex items-center gap-3 text-sm"><div class="h-2 flex-1 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full bg-gradient-to-l from-gold-400 to-rose-400" :style="{ width: report.progress + '%' }"></div></div>{{ fa(report.progress) }}٪</div>
                <div v-if="report.media.length" class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <Link v-for="m in report.media" :key="m.id" :href="route('media.view', [project.id, m.id])" class="overflow-hidden rounded-xl border border-white/5">
                        <img v-if="m.thumb_url" :src="m.thumb_url" class="aspect-square w-full object-cover" /><div v-else class="grid aspect-square place-items-center bg-white/5"><Icon :name="m.kind === 'video' ? 'play' : 'paperclip'" :size="28" /></div>
                    </Link>
                </div>
                <div v-if="report.links.length" class="mt-5 flex flex-wrap gap-2"><span v-for="l in report.links" :key="l.type + l.id" class="chip"><Icon :name="icons[l.type]" :size="12" />{{ l.label }}</span></div>
                <hr class="my-6 border-white/5" />
                <h3 class="mb-4 font-bold">نظرها</h3>
                <CommentThread :project-id="project.id" type="report" :id="report.id" :comments="comments" />
            </article>
            <aside class="space-y-4">
                <div v-if="report.approval" class="glass p-5"><h3 class="mb-3 font-bold">زنجیره‌ی تأیید</h3><ApprovalChain :approval="report.approval" :project-id="project.id" :can-act="canAct" /></div>
                <button v-if="report.author?.user_id === $page.props.auth.user.id" class="btn-danger w-full" @click="confirm('گزارش حذف شود؟') && router.delete(route('reports.destroy', [project.id, report.id]))"><Icon name="trash" :size="16" />حذف گزارش</button>
            </aside>
        </div>
    </AppLayout>
</template>
