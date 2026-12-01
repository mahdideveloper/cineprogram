<script setup>
// Card that tilts in 3D toward the pointer, with a moving light glare.
import { ref } from 'vue';
const card = ref(null), style = ref({}), glare = ref({});
const move = (e) => {
    const r = card.value.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
    style.value = { transform: `perspective(900px) rotateX(${(0.5 - y) * 10}deg) rotateY(${(x - 0.5) * 12}deg) translateZ(0)` };
    glare.value = { background: `radial-gradient(circle at ${x * 100}% ${y * 100}%, rgba(255,208,138,.16), transparent 55%)` };
};
const leave = () => { style.value = { transform: 'perspective(900px) rotateX(0) rotateY(0)' }; glare.value = {}; };
</script>
<template>
    <div ref="card" class="tilt relative" :style="style" @pointermove="move" @pointerleave="leave">
        <slot />
        <div class="pointer-events-none absolute inset-0 rounded-[inherit]" :style="glare"></div>
    </div>
</template>
