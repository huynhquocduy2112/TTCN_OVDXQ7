<script setup lang="ts">
defineProps<{ open: boolean; title: string }>()
defineEmits<{ close: [] }>()
</script>
<template>
  <Teleport to="#phone">
    <Transition name="sheet">
      <div v-if="open" class="wrap" @click.self="$emit('close')">
        <div class="sheet" role="dialog" :aria-label="title">
          <i class="grab"></i>
          <h3>{{ title }}</h3>
          <slot />
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
<style scoped>
.wrap { position: absolute; inset: 0; z-index: 50; display: flex; align-items: flex-end; background: rgba(0, 20, 53, .5); }
.sheet { width: 100%; padding: 10px 20px 28px; border-radius: 24px 24px 0 0; background: #fff; }
.grab { display: block; width: 40px; height: 4px; margin: 0 auto 14px; border-radius: 4px; background: #d5dee6; }
h3 { margin: 0 0 14px; font-size: 18px; font-weight: 700; }
.sheet-enter-active, .sheet-leave-active { transition: background .25s; }
.sheet-enter-active .sheet, .sheet-leave-active .sheet { transition: transform .28s cubic-bezier(.2, .8, .2, 1); }
.sheet-enter-from, .sheet-leave-to { background: rgba(15, 28, 46, 0); }
.sheet-enter-from .sheet, .sheet-leave-to .sheet { transform: translateY(100%); }
</style>
