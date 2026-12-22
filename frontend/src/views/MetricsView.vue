<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import { api } from '../api'
import { fmtDate } from '../format'
import { toast } from '../toast'

interface Metric { measured_at: string; weight_kg: number; height_cm: number; bmi: number; body_fat: number | null; label: string }
interface Point { id: number; measured_at: string; weight_kg: number }
const latest = ref<Metric | null>(null)
const history = ref<Point[]>([])
const loading = ref(true)
const W = 320, H = 130

onMounted(async () => {
  try {
    const r = await api<{ latest: Metric | null; history: Point[] }>('/my/metrics')
    latest.value = r.latest; history.value = r.history
  } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được chỉ số', 'bad') }
  loading.value = false
})

const stats = computed(() => latest.value ? [
  { l: 'Cân nặng', v: String(latest.value.weight_kg), u: 'kg' },
  { l: 'Chiều cao', v: String(latest.value.height_cm), u: 'cm' },
  { l: 'BMI', v: String(latest.value.bmi), u: latest.value.label },
  { l: 'Mỡ cơ thể', v: latest.value.body_fat == null ? '—' : String(latest.value.body_fat), u: latest.value.body_fat == null ? '' : '%' },
] : [])
const chart = computed(() => {
  const d = history.value
  if (d.length < 2) return null
  const vals = d.map((x) => x.weight_kg)
  const min = Math.min(...vals) - 0.5, max = Math.max(...vals) + 0.5
  const pts = d.map((x, i) => [10 + (i * (W - 20)) / (d.length - 1), H - 10 - ((x.weight_kg - min) / (max - min)) * (H - 20)] as [number, number])
  const line = pts.map((p) => p.join(',')).join(' ')
  return { pts, line, area: `10,${H} ${line} ${W - 10},${H}`, labels: d.map((x) => 'T' + Number(x.measured_at.slice(5, 7))) }
})
const change = computed(() => {
  const d = history.value
  return d.length >= 2 ? Math.round((d[d.length - 1]!.weight_kg - d[0]!.weight_kg) * 10) / 10 : null
})
</script>
<template>
  <div>
    <header class="bar"><h1>Chỉ số cơ thể</h1></header>
    <div v-if="loading" class="skel" style="height: 200px"></div>
    <p v-else-if="!latest" class="alert"><AppIcon name="info" :size="18" />Chưa có lần đo nào. Huấn luyện viên hoặc lễ tân sẽ nhập chỉ số cho bạn khi đo tại phòng tập.</p>
    <template v-else>
      <p class="when">Lần đo gần nhất: {{ fmtDate(latest.measured_at) }}</p>
      <div class="grid"><div v-for="s in stats" :key="s.l" class="card st"><small>{{ s.l }}</small><b>{{ s.v }}<i>{{ s.u }}</i></b></div></div>
      <section v-if="chart" class="card">
        <h2>Cân nặng {{ history.length }} lần đo gần nhất</h2>
        <svg :viewBox="`0 0 ${W} ${H + 18}`" width="100%">
          <polygon :points="chart.area" fill="#0070e0" fill-opacity=".1" />
          <polyline :points="chart.line" fill="none" stroke="#0070e0" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
          <circle v-for="(p, i) in chart.pts" :key="i" :cx="p[0]" :cy="p[1]" r="4" fill="#fff" stroke="#0070e0" stroke-width="2.5" />
          <text v-for="(l, i) in chart.labels" :key="i" :x="chart.pts[i]![0]" :y="H + 14" text-anchor="middle" font-size="10" fill="#6b7a8c">{{ l }}</text>
        </svg>
        <p v-if="change !== null" class="delta">Thay đổi so với lần đo đầu: {{ change > 0 ? '+' : '' }}{{ change }} kg</p>
      </section>
    </template>
  </div>
</template>
<style scoped>
.when { margin: 0 4px 10px; font-size: 13px; color: var(--muted); }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 2px; }
.st { margin: 0; display: flex; flex-direction: column; gap: 6px; } .st small { color: var(--muted); font-size: 12px; }
.st b { font-size: 26px; font-weight: 700; } .st i { margin-left: 3px; font-size: 13px; font-style: normal; color: var(--muted); font-weight: 600; }
.delta { margin: 8px 0 0; font-size: 13px; color: var(--muted); }
</style>
