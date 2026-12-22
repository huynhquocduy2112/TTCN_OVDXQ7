<script setup lang="ts">
defineProps<{ modelValue: string; label: string; type?: string; inputmode?: 'tel' | 'text' | 'numeric'; autocomplete?: string }>()
defineEmits<{ 'update:modelValue': [v: string] }>()
</script>
<template>
  <label class="ff">
    <input :value="modelValue" :type="type ?? 'text'" :inputmode="inputmode" :autocomplete="autocomplete" placeholder=" "
      @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)" />
    <span>{{ label }}</span>
  </label>
</template>
<style scoped>
.ff { position: relative; display: block; margin-bottom: 14px; }
input { width: 100%; height: 58px; padding: 22px 14px 6px; border: 1px solid #8a96a8; border-radius: 12px; background: #fff; font-size: 16px; color: var(--ink); outline: 0; transition: box-shadow .12s, border-color .12s; }
input:focus { border-color: var(--blue); box-shadow: 0 0 0 1px var(--blue); }
span { position: absolute; left: 15px; top: 18px; font-size: 16px; color: var(--muted); pointer-events: none; transition: all .12s; transform-origin: left top; }
input:focus + span, input:not(:placeholder-shown) + span { top: 9px; font-size: 12px; font-weight: 600; }
input:focus + span { color: var(--blue); }
</style>
