<script setup lang="ts">
import { computed } from 'vue'
const props = defineProps<{ value: number; label: string; sub: string }>()
const R = 44, C = 2 * Math.PI * R
const off = computed(() => C * (1 - Math.min(100, Math.max(0, props.value)) / 100))
</script>
<template>
  <div class="ring">
    <svg viewBox="0 0 100 100" width="96" height="96">
      <circle cx="50" cy="50" :r="R" fill="none" stroke="rgba(255,255,255,.25)" stroke-width="8" />
      <circle cx="50" cy="50" :r="R" fill="none" stroke="#fff" stroke-width="8" stroke-linecap="round"
        :stroke-dasharray="C" :stroke-dashoffset="off" transform="rotate(-90 50 50)" style="transition: stroke-dashoffset .8s ease" />
    </svg>
    <div class="in"><b>{{ label }}</b><small>{{ sub }}</small></div>
  </div>
</template>
<style scoped>
.ring { position: relative; width: 96px; height: 96px; flex: none; }
.in { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #fff; }
b { font-size: 26px; line-height: 1; font-weight: 700; } small { margin-top: 2px; font-size: 11px; opacity: .85; }
</style>
