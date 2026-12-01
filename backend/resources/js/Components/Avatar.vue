<script setup>
import { computed } from 'vue';
const props = defineProps({ user: Object, size: { type: Number, default: 34 } });
const initials = computed(() => (props.user?.name || '؟').trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join(''));
const hue = computed(() => ((props.user?.user_id || props.user?.id || 1) * 47) % 360);
</script>
<template>
    <img v-if="user?.avatar_url" :src="user.avatar_url" :style="{ width: size + 'px', height: size + 'px' }" class="shrink-0 rounded-full object-cover ring-2 ring-white/10" :alt="user.name" />
    <span v-else :style="{ width: size + 'px', height: size + 'px', fontSize: size * 0.38 + 'px', background: `linear-gradient(135deg, hsl(${hue} 70% 55%), hsl(${(hue + 60) % 360} 70% 45%))` }"
        class="inline-flex shrink-0 items-center justify-center rounded-full font-bold text-white ring-2 ring-white/10" :title="user?.name">{{ initials }}</span>
</template>
