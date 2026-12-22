<script setup lang="ts">
import AppIcon from './AppIcon.vue'
import { toasts } from '../toast'
</script>
<template>
  <div class="host" aria-live="polite">
    <TransitionGroup name="t">
      <div v-for="t in toasts" :key="t.id" class="toast" :class="t.kind">
        <AppIcon :name="t.kind === 'ok' ? 'ok' : t.kind === 'bad' ? 'alert' : 'info'" :size="18" />
        <span>{{ t.text }}</span>
      </div>
    </TransitionGroup>
  </div>
</template>
<style scoped>
.host { position: absolute; top: calc(var(--safe-top) + 6px); left: 14px; right: 14px; z-index: 60; display: flex; flex-direction: column; gap: 8px; pointer-events: none; }
.toast { display: flex; gap: 10px; align-items: center; padding: 12px 14px; border-radius: 12px; background: #2c2e2f; color: #fff; font-size: 14px; line-height: 1.4; }
.toast.ok svg { color: #5fe0a1; } .toast.bad svg { color: #ff8b8b; } .toast.info svg { color: #7fd0f5; }
.t-enter-active, .t-leave-active { transition: all .25s ease; }
.t-enter-from, .t-leave-to { opacity: 0; transform: translateY(-12px); }
</style>
