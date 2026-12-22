<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import ProgressRing from '../components/ProgressRing.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { api } from '../api'
import { fmtDate, fmtDateTime, statusLabel } from '../format'
import { useAuth, type Membership } from '../stores/auth'

interface CheckIn { id: number; checked_at: string; result: string; reason: string | null }
const auth = useAuth()
const loading = ref(true)
const waiting = ref<Membership | null>(null)
const checkIns = ref<CheckIn[]>([])
interface Note { type: 'warn' | 'info'; title: string; text: string }
const notes = ref<Note[]>([])
const showNotes = ref(false)

const m = computed(() => auth.membership)
const total = computed(() => (m.value ? m.value.plan.duration_days + m.value.frozen_days_used : 1))
const pct = computed(() => Math.min(100, Math.round((auth.daysLeft / total.value) * 100)))

onMounted(async () => {
  await auth.load()
  try {
    const list = await api<Membership[]>('/my/memberships')
    waiting.value = list.find((x) => x.status === 'pending' || x.status === 'queued') ?? null
    checkIns.value = (await api<CheckIn[]>('/my/check-ins')).slice(0, 4)
    notes.value = await api<Note[]>('/my/notifications')
  } catch { /* hiển thị phần còn lại */ }
  loading.value = false
})
const quick = [
  { to: '/goi-tap', icon: 'dumbbell', label: 'Gói tập' },
  { to: '/the-qr', icon: 'qr', label: 'Thẻ QR' },
  { to: '/dat-lich', icon: 'calendar', label: 'Đặt lịch PT' },
  { to: '/chi-so', icon: 'chart', label: 'Chỉ số' },
]
const planName = (n: string) => n.replace(/^Gói\s+/i, '')
</script>
<template>
  <div>
    <header class="bar">
      <div><p class="hi">Xin chào,</p><h1>{{ auth.firstName }} 👋</h1></div>
      <span class="sp"></span>
      <button class="round bell" aria-label="Thông báo" @click="showNotes = true">
        <AppIcon name="alert" :size="20" /><i v-if="notes.length" class="dot">{{ notes.length }}</i>
      </button>
      <RouterLink to="/ho-so" class="round" aria-label="Hồ sơ"><AppIcon name="user" /></RouterLink>
    </header>

    <div v-if="loading" class="skel" style="height: 176px; margin-bottom: 14px"></div>
    <section v-else-if="m" class="hero">
      <div class="l">
        <span class="chip on-blue">{{ statusLabel(m.status) }}</span>
        <h2>Gói {{ planName(m.plan.name) }}</h2>
        <p>Hết hạn {{ fmtDate(m.end_date) }}</p>
        <p>PT còn lại: <b>{{ m.pt_sessions_left }}</b> buổi</p>
      </div>
      <ProgressRing :value="pct" :label="String(auth.daysLeft)" sub="ngày còn lại" />
    </section>
    <section v-else class="hero none">
      <h2>Bạn chưa có gói tập</h2>
      <p>Chọn một gói rồi đến quầy thanh toán để bắt đầu.</p>
      <RouterLink to="/goi-tap" class="btn sm" style="margin-top: 14px; color: var(--blue-700)">Chọn gói tập</RouterLink>
    </section>

    <p v-if="waiting" class="alert" :class="waiting.status === 'pending' ? 'warn' : ''">
      <AppIcon name="info" :size="18" />
      <span v-if="waiting.status === 'pending'">{{ waiting.plan.name }} đang chờ thanh toán tại quầy lễ tân.</span>
      <span v-else>{{ waiting.plan.name }} sẽ bắt đầu từ {{ fmtDate(waiting.start_date) }}.</span>
    </p>

    <div class="grid">
      <RouterLink v-for="q in quick" :key="q.to" :to="q.to" class="tile"><span><AppIcon :name="q.icon" :size="22" /></span>{{ q.label }}</RouterLink>
    </div>

    <BottomSheet :open="showNotes" title="Thông báo" @close="showNotes = false">
      <p v-if="!notes.length" class="empty">Không có thông báo nào.</p>
      <p v-for="(n, i) in notes" :key="i" class="alert" :class="n.type === 'warn' ? 'warn' : ''">
        <AppIcon :name="n.type === 'warn' ? 'alert' : 'info'" :size="18" /><span><b>{{ n.title }}</b><br />{{ n.text }}</span>
      </p>
    </BottomSheet>

    <h3 class="sec">Hoạt động gần đây</h3>
    <section class="card list">
      <p v-if="!checkIns.length" class="empty">Chưa có lượt check-in nào.</p>
      <div v-for="l in checkIns" :key="l.id" class="row">
        <span class="ic" :class="{ bad: l.result !== 'success' }"><AppIcon :name="l.result === 'success' ? 'check' : 'x'" :size="18" /></span>
        <div class="tx">{{ l.result === 'success' ? 'Check-in thành công' : 'Bị từ chối' }}<small>{{ fmtDateTime(l.checked_at) }}<template v-if="l.reason"> · {{ l.reason }}</template></small></div>
      </div>
    </section>
  </div>
</template>
<style scoped>
.hi { margin: 0; font-size: 14px; color: var(--muted); }
.bar h1 { font-size: 26px; }
.hero { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; padding: 20px; border-radius: 20px; color: #fff; background: var(--blue-700); }
.hero h2 { margin: 12px 0 6px; font-size: 22px; font-weight: 700; }
.hero p { margin: 2px 0; font-size: 14px; opacity: .9; }
.hero.none { display: block; } .hero.none h2 { margin-top: 0; }
.grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 6px; }
.tile { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 6px 0; font-size: 12.5px; font-weight: 600; text-align: center; }
.tile span { display: grid; place-items: center; width: 56px; height: 56px; border-radius: 50%; background: var(--blue-100); color: var(--blue-700); }
.bell { position: relative; }
.dot { position: absolute; top: -2px; right: -2px; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 9px; background: #d12b2b; color: #fff; font-size: 10.5px; font-style: normal; font-weight: 700; display: grid; place-items: center; }
</style>
