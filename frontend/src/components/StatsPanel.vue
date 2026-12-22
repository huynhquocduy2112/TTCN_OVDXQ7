<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { api } from '../api'
import { vnd } from '../format'

interface Stats {
  revenue_this_month: number; revenue_last_month: number; new_members_this_month: number; total_members: number
  active_memberships: number; expiring_soon: number; checkins_today: number
  revenue: { label: string; value: number }[]; hours: { hour: number; count: number }[]; plans: { name: string; count: number }[]
}
const s = ref<Stats | null>(null)
const err = ref('')
onMounted(async () => {
  try { s.value = await api<Stats>('/stats') } catch (e) { err.value = e instanceof Error ? e.message : 'Không tải được thống kê' }
})

const short = (n: number) => (n >= 1e6 ? (n / 1e6).toFixed(1).replace('.0', '') + ' tr' : Math.round(n / 1e3) + 'k')
const growth = computed(() => {
  if (!s.value || !s.value.revenue_last_month) return null
  return Math.round(((s.value.revenue_this_month - s.value.revenue_last_month) / s.value.revenue_last_month) * 100)
})
const maxRev = computed(() => Math.max(1, ...(s.value?.revenue.map((r) => r.value) ?? [1])))
const maxHour = computed(() => Math.max(1, ...(s.value?.hours.map((h) => h.count) ?? [1])))
const maxPlan = computed(() => Math.max(1, ...(s.value?.plans.map((p) => p.count) ?? [1])))
const peak = computed(() => {
  const h = s.value?.hours ?? []
  const top = h.reduce((a, b) => (b.count > a.count ? b : a), { hour: 0, count: 0 })
  return top.count ? `${top.hour}h–${top.hour + 1}h` : '—'
})
</script>

<template>
  <div>
    <p v-if="err" class="alert bad"><AppIcon name="alert" :size="18" />{{ err }}</p>
    <div v-else-if="!s" class="skel" style="height: 220px"></div>
    <template v-else>
      <section class="hero">
        <small>Doanh thu tháng này</small>
        <b>{{ vnd(s.revenue_this_month) }}</b>
        <span v-if="growth !== null" class="chip on-blue">{{ growth >= 0 ? '▲' : '▼' }} {{ Math.abs(growth) }}% so với tháng trước</span>
      </section>

      <div class="kpi">
        <div class="card"><small>Hội viên mới</small><b>{{ s.new_members_this_month }}</b><i>tháng này</i></div>
        <div class="card"><small>Gói đang dùng</small><b>{{ s.active_memberships }}</b><i>/ {{ s.total_members }} hội viên</i></div>
        <div class="card"><small>Sắp hết hạn</small><b :class="{ warn: s.expiring_soon > 0 }">{{ s.expiring_soon }}</b><i>trong 7 ngày</i></div>
        <div class="card"><small>Check-in hôm nay</small><b>{{ s.checkins_today }}</b><i>lượt</i></div>
      </div>

      <section class="card">
        <h2>Doanh thu 6 tháng</h2>
        <div class="bars">
          <div v-for="r in s.revenue" :key="r.label" class="col">
            <span class="v">{{ short(r.value) }}</span>
            <i :style="{ height: Math.max(4, (r.value / maxRev) * 100) + 'px' }"></i>
            <span class="l">{{ r.label }}</span>
          </div>
        </div>
      </section>

      <section class="card">
        <h2>Giờ cao điểm <small>(30 ngày) · đông nhất {{ peak }}</small></h2>
        <div class="heat">
          <div v-for="h in s.hours" :key="h.hour" class="hc">
            <i :style="{ height: Math.max(3, (h.count / maxHour) * 70) + 'px', opacity: 0.35 + 0.65 * (h.count / maxHour) }"></i>
            <span>{{ h.hour }}</span>
          </div>
        </div>
      </section>

      <section class="card">
        <h2>Gói bán chạy</h2>
        <p v-if="!s.plans.length" class="empty">Chưa có dữ liệu.</p>
        <div v-for="p in s.plans" :key="p.name" class="pl">
          <div class="pt"><span>{{ p.name }}</span><b>{{ p.count }}</b></div>
          <div class="track"><i :style="{ width: (p.count / maxPlan) * 100 + '%' }"></i></div>
        </div>
      </section>
    </template>
  </div>
</template>

<style scoped>
.hero { display: flex; flex-direction: column; gap: 6px; align-items: flex-start; margin-bottom: 12px; padding: 18px; border-radius: 20px; color: #fff; background: var(--blue-700); }
.hero small { font-size: 12.5px; opacity: .9; } .hero b { font-size: 30px; font-weight: 700; letter-spacing: -.5px; }
.kpi { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
.kpi .card { margin: 0; padding: 14px; display: flex; flex-direction: column; gap: 2px; }
.kpi small { font-size: 12px; color: var(--muted); } .kpi b { font-size: 26px; font-weight: 700; } .kpi b.warn { color: var(--warn); } .kpi i { font-size: 11.5px; font-style: normal; color: var(--muted); }
h2 small { font-weight: 500; font-size: 11.5px; color: var(--muted); }
.bars { display: flex; align-items: flex-end; gap: 10px; height: 150px; }
.col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px; }
.col i { width: 100%; border-radius: 8px 8px 3px 3px; background: var(--blue); }
.v { font-size: 10px; font-weight: 700; color: var(--ink); } .l { font-size: 11px; color: var(--muted); }
.heat { display: flex; align-items: flex-end; gap: 3px; height: 92px; }
.hc { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px; }
.hc i { width: 100%; border-radius: 4px; background: var(--blue); } .hc span { font-size: 9.5px; color: var(--muted); }
.pl { margin-bottom: 12px; } .pl:last-child { margin: 0; }
.pt { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 13px; font-weight: 600; }
.track { height: 8px; border-radius: 8px; background: #e8f0f5; overflow: hidden; } .track i { display: block; height: 100%; border-radius: 8px; background: var(--blue); }
</style>
