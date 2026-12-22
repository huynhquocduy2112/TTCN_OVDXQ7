<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import MetricsEntry from '../components/MetricsEntry.vue'
import TrainerAvailability from '../components/TrainerAvailability.vue'
import { api } from '../api'
import { useAuth } from '../stores/auth'
import { toast } from '../toast'

interface Item { id: number; status: string; date: string; time: string; member: { name: string | null; code: string | null } }
const auth = useAuth()
const router = useRouter()
const items = ref<Item[]>([])
const loading = ref(true)
const wd = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
const pad = (n: number) => String(n).padStart(2, '0')
const iso = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const today = iso(new Date())
const tomorrow = iso(new Date(Date.now() + 86400000))

const groups = computed(() => {
  const m = new Map<string, Item[]>()
  for (const i of items.value) m.set(i.date, [...(m.get(i.date) ?? []), i])
  return [...m.entries()].map(([date, list]) => {
    const d = new Date(date + 'T00:00:00')
    const label = date === today ? 'Hôm nay' : date === tomorrow ? 'Ngày mai' : `${wd[d.getDay()]}, ${pad(d.getDate())}/${pad(d.getMonth() + 1)}`
    return { date, label, list }
  })
})
const todayCount = computed(() => items.value.filter((i) => i.date === today).length)

async function load() {
  try { items.value = await api<Item[]>('/trainer/bookings') } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được lịch dạy', 'bad') }
}
onMounted(async () => { await load(); loading.value = false })
async function decide(i: Item, ok: boolean) {
  try {
    await api(`/bookings/${i.id}/${ok ? 'approve' : 'reject'}`, { method: 'POST' })
    toast(ok ? 'Đã duyệt lịch.' : 'Đã từ chối lịch, buổi PT được trả lại cho hội viên.', ok ? 'ok' : 'info')
    await load()
  } catch (e) { toast(e instanceof Error ? e.message : 'Có lỗi xảy ra', 'bad') }
}
const waiting = computed(() => items.value.filter((i) => i.status === 'pending'))
async function out() { await auth.logout(); await router.push('/dang-nhap') }
</script>

<template>
  <div>
    <header class="bar">
      <div><p class="br">GymMNG · Huấn luyện viên</p><h1>{{ auth.user?.name }}</h1></div>
      <span class="sp"></span>
      <button class="round" aria-label="Đăng xuất" @click="out"><AppIcon name="logout" :size="20" /></button>
    </header>

    <section class="hero">
      <small>Buổi dạy hôm nay</small>
      <b>{{ todayCount }}</b>
      <span class="chip on-blue">{{ items.length }} buổi sắp tới{{ waiting.length ? ` · ${waiting.length} chờ duyệt` : '' }}</span>
    </section>

    <div v-if="loading" class="skel" style="height: 160px"></div>
    <p v-else-if="!groups.length" class="empty">Chưa có hội viên nào đặt lịch với bạn.</p>
    <template v-for="g in groups" :key="g.date">
      <h3 class="sec">{{ g.label }}</h3>
      <section class="card list">
        <div v-for="i in g.list" :key="i.id" class="row">
          <span class="ic"><AppIcon name="calendar" :size="20" /></span>
          <div class="tx">{{ i.time }} · {{ i.member.name }}<small>Mã hội viên {{ i.member.code }}{{ i.status === 'pending' ? ' · chờ duyệt' : '' }}</small></div>
          <template v-if="i.status === 'pending'"><button class="btn sm outline" @click="decide(i, false)">Từ chối</button><button class="btn sm primary" @click="decide(i, true)">Duyệt</button></template>
        </div>
      </section>
    </template>
    <h3 class="sec">Lịch rảnh của tôi</h3>
    <TrainerAvailability />
    <h3 class="sec">Nhập chỉ số cơ thể</h3>
    <MetricsEntry />
  </div>
</template>

<style scoped>
.br { margin: 0 0 2px; font-size: 12px; font-weight: 600; color: var(--blue); } .bar h1 { font-size: 22px; }
.hero { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; margin-bottom: 6px; padding: 18px; border-radius: 20px; color: #fff; background: var(--blue-700); }
.hero small { font-size: 14px; opacity: .9; } .hero b { font-size: 44px; line-height: 1.1; font-weight: 700; }
</style>
