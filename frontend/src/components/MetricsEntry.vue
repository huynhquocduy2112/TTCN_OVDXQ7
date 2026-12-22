<script setup lang="ts">
import { ref } from 'vue'
import { api } from '../api'
import FloatField from './FloatField.vue'
import { fmtDate } from '../format'
import { toast } from '../toast'

interface MemberRow { id: number; member_code: string; name: string; phone: string }
interface Metric { measured_at: string; weight_kg: number; height_cm: number; bmi: number; body_fat: number | null; label: string }
interface Payload { latest: Metric | null }

const q = ref('')
const rows = ref<MemberRow[]>([])
const picked = ref<MemberRow | null>(null)
const latest = ref<Metric | null>(null)
const weight = ref('')
const height = ref('')
const fat = ref('')
const note = ref('')
const busy = ref(false)

async function search() {
  try { rows.value = await api<MemberRow[]>('/members?q=' + encodeURIComponent(q.value.trim())) } catch (e) { toast(e instanceof Error ? e.message : 'Lỗi tìm hội viên', 'bad') }
}
async function pick(r: MemberRow) {
  picked.value = r
  weight.value = height.value = fat.value = note.value = ''
  try {
    const p = await api<Payload>(`/members/${r.id}/metrics`)
    latest.value = p.latest
    if (p.latest) height.value = String(p.latest.height_cm)
  } catch { latest.value = null }
}
async function save() {
  if (!picked.value) return
  busy.value = true
  try {
    const p = await api<Payload>(`/members/${picked.value.id}/metrics`, {
      method: 'POST',
      body: { weight_kg: weight.value, height_cm: height.value, body_fat: fat.value || null, note: note.value || null },
    })
    latest.value = p.latest
    toast(`Đã lưu chỉ số của ${picked.value.name}: BMI ${p.latest?.bmi} (${p.latest?.label}).`)
    weight.value = fat.value = note.value = ''
  } catch (e) { toast(e instanceof Error ? e.message : 'Lưu thất bại', 'bad') }
  finally { busy.value = false }
}
search()
</script>
<template>
  <section>
    <template v-if="!picked">
      <form class="card" @submit.prevent="search">
        <input v-model="q" class="plain" placeholder="Tìm hội viên theo tên, số điện thoại hoặc mã" />
      </form>
      <button v-for="r in rows" :key="r.id" class="card pick" type="button" @click="pick(r)">
        <strong>{{ r.name }}</strong><small>{{ r.member_code }} · {{ r.phone }}</small>
      </button>
      <p v-if="!rows.length" class="empty">Không tìm thấy hội viên nào.</p>
    </template>
    <template v-else>
      <div class="card">
        <strong>{{ picked.name }}</strong><small class="sub">{{ picked.member_code }}</small>
        <p v-if="latest" class="last">Lần đo gần nhất ({{ fmtDate(latest.measured_at) }}): {{ latest.weight_kg }} kg · BMI {{ latest.bmi }} ({{ latest.label }})</p>
        <p v-else class="last">Hội viên chưa có lần đo nào.</p>
      </div>
      <form class="card" @submit.prevent="save">
        <FloatField v-model="weight" label="Cân nặng (kg)" inputmode="numeric" />
        <FloatField v-model="height" label="Chiều cao (cm)" inputmode="numeric" />
        <FloatField v-model="fat" label="Mỡ cơ thể (%) - không bắt buộc" inputmode="numeric" />
        <FloatField v-model="note" label="Ghi chú - không bắt buộc" />
        <p class="hint">BMI được hệ thống tự tính từ cân nặng và chiều cao.</p>
        <div class="two"><button type="button" class="btn outline" @click="picked = null">Chọn người khác</button><button class="btn primary" :disabled="busy || !weight || !height">Lưu chỉ số</button></div>
      </form>
    </template>
  </section>
</template>
<style scoped>
.plain { width: 100%; height: 48px; padding: 0 14px; border: 1px solid #8a96a8; border-radius: 12px; font-size: 15px; color: var(--ink); outline: 0; }
.pick { display: flex; flex-direction: column; gap: 2px; width: 100%; text-align: left; cursor: pointer; font: inherit; color: inherit; }
.pick small, .sub { color: var(--muted); font-size: 12px; display: block; }
.last { margin: 10px 0 0; font-size: 13px; color: var(--muted); line-height: 1.5; }
.hint { margin: 0 0 12px; font-size: 12px; color: var(--muted); }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
</style>
