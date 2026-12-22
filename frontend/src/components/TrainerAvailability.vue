<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '../api'
import { toast } from '../toast'

const days = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN']
const hours = ref<number[]>([6, 7, 8, 9, 17, 18, 19, 20])
const on = ref<Set<string>>(new Set())
const busy = ref(false)
const loading = ref(true)
const key = (w: number, h: number) => `${w}-${h}`

onMounted(async () => {
  try {
    const r = await api<{ hours: number[]; days: Record<string, number[]> }>('/trainer/availability')
    hours.value = r.hours
    const s = new Set<string>()
    for (const [w, hs] of Object.entries(r.days)) for (const h of hs) s.add(key(Number(w), h))
    on.value = s
  } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được lịch rảnh', 'bad') }
  loading.value = false
})
function toggle(w: number, h: number) {
  const s = new Set(on.value); const k = key(w, h)
  s.has(k) ? s.delete(k) : s.add(k); on.value = s
}
function setDay(w: number, v: boolean) {
  const s = new Set(on.value)
  for (const h of hours.value) v ? s.add(key(w, h)) : s.delete(key(w, h))
  on.value = s
}
async function save() {
  busy.value = true
  try {
    const slots = [...on.value].map((k) => { const [w, h] = k.split('-').map(Number); return { weekday: w, hour: h } })
    await api('/trainer/availability', { method: 'PUT', body: { slots } })
    toast('Đã lưu lịch rảnh. Hội viên chỉ đặt được các khung giờ bạn đã bật.')
  } catch (e) { toast(e instanceof Error ? e.message : 'Lưu thất bại', 'bad') } finally { busy.value = false }
}
</script>
<template>
  <section class="card">
    <p class="hint">Bấm vào ô để bật hoặc tắt khung giờ bạn nhận lịch. Lịch đã được đặt không bị ảnh hưởng.</p>
    <div v-if="loading" class="skel" style="height: 160px"></div>
    <div v-else class="grid">
      <span></span>
      <button v-for="(d, i) in days" :key="d" type="button" class="dh" @click="setDay(i + 1, !hours.every((h) => on.has(key(i + 1, h))))">{{ d }}</button>
      <template v-for="h in hours" :key="h">
        <span class="hl">{{ String(h).padStart(2, '0') }}h</span>
        <button v-for="(d, i) in days" :key="d + h" type="button" class="cell" :class="{ on: on.has(key(i + 1, h)) }" :aria-label="`${d} ${h} giờ`" @click="toggle(i + 1, h)"></button>
      </template>
    </div>
    <button class="btn primary block" style="margin-top: 14px" :disabled="busy || loading" @click="save">Lưu lịch rảnh</button>
  </section>
</template>
<style scoped>
.hint { margin: 0 0 12px; font-size: 12.5px; line-height: 1.5; color: var(--muted); }
.grid { display: grid; grid-template-columns: 34px repeat(7, 1fr); gap: 6px; align-items: center; }
.dh { border: 0; background: none; font-size: 12px; font-weight: 700; color: var(--blue-700); cursor: pointer; }
.hl { font-size: 12px; color: var(--muted); }
.cell { height: 32px; border: 1px solid #c9d3df; border-radius: 8px; background: #fff; cursor: pointer; }
.cell.on { background: var(--blue); border-color: var(--blue); }
</style>
