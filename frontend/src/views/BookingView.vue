<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import ClassList from '../components/ClassList.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { api } from '../api'
import { useAuth } from '../stores/auth'
import { toast } from '../toast'

interface Trainer { id: number; name: string; specialty: string | null }
interface Slot { time: string; available: boolean; reason: 'past' | 'full' | 'busy' | 'off' | null }
interface Booking { id: number; status: string; date: string; time: string; can_cancel: boolean; refundable: boolean; trainer: { id: number; name: string; specialty: string | null } }

const auth = useAuth()
const trainers = ref<Trainer[]>([])
const trainerId = ref<number | null>(null)
const slots = ref<Slot[]>([])
const slot = ref('')
const bookings = ref<Booking[]>([])
const loading = ref(true)
const loadingSlots = ref(false)
const busy = ref(false)
const cancelTarget = ref<Booking | null>(null)

const pad = (n: number) => String(n).padStart(2, '0')
const iso = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const wd = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
const days = Array.from({ length: 7 }, (_, i) => { const d = new Date(); d.setDate(d.getDate() + i); return { iso: iso(d), wd: wd[d.getDay()] ?? '', n: d.getDate() } })
const date = ref(days[0]!.iso)

const ptLeft = computed(() => auth.membership?.pt_sessions_left ?? 0)
const noPlan = computed(() => !auth.membership || auth.membership.status !== 'active')
const upcoming = computed(() => bookings.value.filter((b) => (b.status === 'booked' || b.status === 'pending') && new Date(`${b.date}T${b.time}:00`) > new Date()))
const trainer = computed(() => trainers.value.find((t) => t.id === trainerId.value) ?? null)
const fmtDay = (d: string) => { const x = new Date(d + 'T00:00:00'); return `${wd[x.getDay()]}, ${pad(x.getDate())}/${pad(x.getMonth() + 1)}` }

async function loadBookings() { bookings.value = await api<Booking[]>('/my/bookings') }
async function loadSlots() {
  if (!trainerId.value) return
  loadingSlots.value = true
  slot.value = ''
  try { slots.value = await api<Slot[]>(`/trainers/${trainerId.value}/slots?date=${date.value}`) }
  catch (e) { toast(e instanceof Error ? e.message : 'Không tải được khung giờ', 'bad') }
  finally { loadingSlots.value = false }
}
watch([trainerId, date], loadSlots)

onMounted(async () => {
  try {
    await auth.load()
    trainers.value = await api<Trainer[]>('/trainers')
    trainerId.value = trainers.value[0]?.id ?? null
    await loadBookings()
  } catch (e) { toast(e instanceof Error ? e.message : 'Lỗi tải dữ liệu', 'bad') }
  loading.value = false
})

async function book() {
  if (!trainerId.value || !slot.value) return
  busy.value = true
  try {
    await api('/bookings', { method: 'POST', body: { trainer_id: trainerId.value, date: date.value, time: slot.value } })
    toast(`Đã đặt lịch PT lúc ${slot.value} ngày ${fmtDay(date.value)}.`)
    await Promise.all([auth.load(), loadBookings(), loadSlots()])
  } catch (e) {
    toast(e instanceof Error ? e.message : 'Đặt lịch thất bại', 'bad')
    await loadSlots()
  } finally { busy.value = false }
}

async function cancel() {
  const b = cancelTarget.value
  if (!b) return
  busy.value = true
  try {
    await api(`/bookings/${b.id}/cancel`, { method: 'POST' })
    cancelTarget.value = null
    toast(b.refundable ? 'Đã hủy lịch, buổi PT được hoàn lại.' : 'Đã hủy lịch. Hủy sát giờ nên buổi PT không được hoàn lại.', 'info')
    await Promise.all([auth.load(), loadBookings(), loadSlots()])
  } catch (e) {
    cancelTarget.value = null
    toast(e instanceof Error ? e.message : 'Hủy lịch thất bại', 'bad')
  } finally { busy.value = false }
}
const reasonText = (s: Slot) => (s.reason === 'full' ? 'Đã kín' : s.reason === 'busy' ? 'Bạn có lịch' : s.reason === 'past' ? 'Đã qua' : s.reason === 'off' ? 'PT nghỉ' : '')
</script>

<template>
  <div>
    <header class="bar"><h1>Đặt lịch PT</h1><span class="sp"></span><span class="chip" :class="ptLeft > 0 ? 'ok' : 'warn'">Còn {{ ptLeft }} buổi PT</span></header>

    <div v-if="loading" class="skel" style="height: 200px"></div>
    <template v-else>
      <p v-if="noPlan" class="alert warn"><AppIcon name="alert" :size="18" />Bạn cần có gói tập đang hoạt động để đặt lịch PT.</p>
      <p v-else-if="ptLeft < 1" class="alert warn"><AppIcon name="alert" :size="18" />Gói hiện tại đã hết buổi PT.</p>

      <template v-if="upcoming.length">
        <h3 class="sec" style="margin-top: 4px">Lịch sắp tới</h3>
        <section class="card list">
          <div v-for="b in upcoming" :key="b.id" class="row">
            <span class="ic"><AppIcon name="calendar" :size="20" /></span>
            <div class="tx">{{ b.time }} · {{ fmtDay(b.date) }}<small>PT {{ b.trainer.name }} · {{ b.status === 'pending' ? 'Chờ PT duyệt' : 'Đã duyệt' }}</small></div>
            <button class="btn danger sm" :disabled="!b.can_cancel" :title="b.can_cancel ? '' : 'Đã đến giờ tập'" @click="cancelTarget = b">Hủy</button>
          </div>
        </section>
      </template>

      <h3 class="sec" :style="{ marginTop: upcoming.length ? '' : '4px' }">Chọn huấn luyện viên</h3>
      <section class="card list">
        <p v-if="!trainers.length" class="empty">Chưa có huấn luyện viên nào.</p>
        <button v-for="t in trainers" :key="t.id" class="row ptr" @click="trainerId = t.id">
          <span class="avatar sm">{{ t.name.split(' ').pop()?.charAt(0) }}</span>
          <div class="tx">{{ t.name }}<small>{{ t.specialty ?? 'Huấn luyện viên' }}</small></div>
          <span class="radio" :class="{ on: trainerId === t.id }"></span>
        </button>
      </section>

      <h3 class="sec">Ngày</h3>
      <div class="days"><button v-for="d in days" :key="d.iso" :class="{ on: date === d.iso }" @click="date = d.iso"><small>{{ d.wd }}</small><b>{{ d.n }}</b></button></div>

      <h3 class="sec">Giờ tập</h3>
      <div v-if="loadingSlots" class="skel" style="height: 100px"></div>
      <div v-else class="slots">
        <button v-for="s in slots" :key="s.time" :class="{ on: slot === s.time }" :disabled="!s.available" @click="slot = s.time">
          {{ s.time }}<small v-if="!s.available">{{ reasonText(s) }}</small>
        </button>
      </div>

      <button class="btn primary block" style="margin-top: 22px" :disabled="busy || !slot || noPlan || ptLeft < 1" @click="book">
        {{ slot && trainer ? `Đặt ${slot} · ${trainer.name}` : 'Chọn giờ để đặt lịch' }}
      </button>
      <p class="rule">Mỗi buổi 60 phút, trừ 1 buổi PT trong gói. Hủy trước giờ tập ít nhất 12 giờ sẽ được hoàn lại buổi; hủy muộn hơn thì mất buổi.</p>
      <ClassList />
    </template>

    <BottomSheet :open="!!cancelTarget" title="Hủy lịch PT?" @close="cancelTarget = null">
      <p v-if="cancelTarget" class="q">{{ cancelTarget.time }} · {{ fmtDay(cancelTarget.date) }} với PT {{ cancelTarget.trainer.name }}. <template v-if="cancelTarget.refundable">Buổi PT sẽ được hoàn lại vào gói của bạn.</template><template v-else>Còn dưới 12 giờ so với giờ tập nên buổi PT sẽ không được hoàn lại.</template></p>
      <div class="two"><button class="btn outline" @click="cancelTarget = null">Giữ lịch</button><button class="btn danger" :disabled="busy" @click="cancel">Hủy lịch</button></div>
    </BottomSheet>
  </div>
</template>

<style scoped>
.ptr { width: 100%; border: 0; background: none; text-align: left; } .avatar.sm { width: 40px; height: 40px; font-size: 15px; }
.radio { width: 22px; height: 22px; border: 2px solid #c9d4de; border-radius: 50%; } .radio.on { border: 7px solid var(--blue); }
.days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; } .slots { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.days button { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 9px 0; border: 0; border-radius: 14px; background: #fff; border: 1px solid var(--line); color: var(--muted); }
.days b { font-size: 16px; color: var(--ink); } .days .on { background: var(--blue); color: #fff; } .days .on b { color: #fff; }
.slots button { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1px; min-height: 46px; border: 1.5px solid var(--line); border-radius: 12px; background: #fff; font-weight: 700; font-size: 13.5px; }
.slots button small { font-size: 10px; font-weight: 500; color: var(--muted); } .slots .on { border-color: var(--blue); background: var(--blue-100); color: var(--blue-700); }
.slots button:disabled { background: #f0f4f7; color: #a5b1bd; cursor: not-allowed; }
.rule { margin: 12px 4px 0; font-size: 12px; line-height: 1.5; color: var(--muted); text-align: center; }
.q { margin: 0 0 18px; font-size: 14px; line-height: 1.5; color: var(--muted); } .two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
</style>
