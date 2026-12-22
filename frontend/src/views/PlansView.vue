<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { api } from '../api'
import { fmtDate, statusLabel, vnd } from '../format'
import { useAuth, type Membership, type Plan } from '../stores/auth'
import { toast } from '../toast'

const auth = useAuth()
const plans = ref<Plan[]>([])
const mine = ref<Membership[]>([])
const busy = ref(false)
const loading = ref(true)
const days = ref(7)
const sheet = ref(false)

const pending = computed(() => mine.value.find((x) => x.status === 'pending') ?? null)
const current = computed(() => auth.membership)
const canFreeze = computed(() => { const c = current.value; return !!c && c.status === 'active' && c.plan.allow_freeze && c.plan.duration_days >= 90 })
const freezeLeft = computed(() => (current.value ? current.value.plan.max_freeze_days - current.value.frozen_days_used : 0))

async function reload() {
  await auth.load()
  plans.value = await api<Plan[]>('/plans')
  mine.value = await api<Membership[]>('/my/memberships')
}
onMounted(async () => {
  try { await reload() } catch (e) { toast(e instanceof Error ? e.message : 'Lỗi tải dữ liệu', 'bad') }
  loading.value = false
})
async function run(fn: () => Promise<void>) {
  busy.value = true
  try { await fn(); await reload() } catch (e) { toast(e instanceof Error ? e.message : 'Có lỗi xảy ra', 'bad') } finally { busy.value = false }
}
const dangKy = (p: Plan) => run(async () => { await api('/memberships', { method: 'POST', body: { plan_id: p.id } }); toast(`Đã đăng ký ${p.name}. Đến quầy thanh toán để kích hoạt.`) })
const huy = (m: Membership) => run(async () => { await api(`/memberships/${m.id}/cancel`, { method: 'POST' }); toast('Đã hủy đăng ký.', 'info') })
const baoLuu = () => run(async () => {
  const c = current.value; if (!c) return
  await api(`/memberships/${c.id}/freeze`, { method: 'POST', body: { days: days.value } })
  sheet.value = false
  toast(`Đã bảo lưu ${days.value} ngày, ngày hết hạn được dời tương ứng.`)
})
const ketThucBaoLuu = () => run(async () => {
  const c = current.value; if (!c) return
  await api(`/memberships/${c.id}/unfreeze`, { method: 'POST' })
  toast('Đã kết thúc bảo lưu, gói hoạt động trở lại. Những ngày chưa dùng được trả lại cho gói.')
})
const step = (d: number) => { days.value = Math.min(Math.max(7, freezeLeft.value), Math.max(7, days.value + d)) }
const perDay = (p: Plan) => vnd(Math.round(p.price / p.duration_days / 1000) * 1000)
</script>
<template>
  <div>
    <header class="bar"><h1>Gói tập</h1></header>
    <div v-if="loading" class="skel" style="height: 150px; margin-bottom: 14px"></div>

    <section v-if="current" class="cur">
      <div class="h"><span class="chip on-blue">{{ statusLabel(current.status) }}</span><AppIcon name="shield" :size="22" /></div>
      <h2>{{ current.plan.name }}</h2>
      <p>Hết hạn {{ fmtDate(current.end_date) }} · còn {{ auth.daysLeft }} ngày</p>
      <button v-if="current.status === 'frozen'" class="btn sm" style="color: var(--blue-700)" :disabled="busy" @click="ketThucBaoLuu"><AppIcon name="check" :size="18" />Kết thúc bảo lưu</button>
      <button v-if="canFreeze" class="btn sm" style="color: var(--blue-700)" @click="days = 7; sheet = true"><AppIcon name="snow" :size="18" />Bảo lưu gói</button>
    </section>

    <section v-if="pending" class="card wait">
      <div class="r"><AppIcon name="receipt" :size="22" /><div><b>{{ pending.plan.name }}</b><small>Chờ thanh toán · {{ vnd(pending.plan.price) }}</small></div></div>
      <p>Đến quầy lễ tân để thanh toán và kích hoạt gói.</p>
      <button class="btn danger sm" :disabled="busy" @click="huy(pending)">Hủy đăng ký</button>
    </section>

    <h3 class="sec">{{ current ? 'Gia hạn hoặc đổi gói' : 'Chọn gói tập' }}</h3>
    <section v-for="p in plans" :key="p.id" class="card plan" :class="{ best: p.duration_days >= 180 && p.duration_days < 360 }">
      <span v-if="p.duration_days >= 180 && p.duration_days < 360" class="tag">Phổ biến</span>
      <div class="ph"><strong>{{ p.name }}</strong><span class="price">{{ vnd(p.price) }}</span></div>
      <p class="per">≈ {{ perDay(p) }}/ngày</p>
      <ul>
        <li><AppIcon name="check" :size="15" />{{ p.duration_days }} ngày sử dụng</li>
        <li v-if="p.pt_sessions"><AppIcon name="check" :size="15" />{{ p.pt_sessions }} buổi PT</li>
        <li v-if="p.allow_freeze"><AppIcon name="check" :size="15" />Bảo lưu tối đa {{ p.max_freeze_days }} ngày</li>
      </ul>
      <button class="btn primary block" :disabled="busy || !!pending" @click="dangKy(p)">{{ pending ? 'Đang có gói chờ thanh toán' : 'Đăng ký' }}</button>
    </section>

    <BottomSheet :open="sheet" title="Bảo lưu gói tập" @close="sheet = false">
      <p class="hint">Tối thiểu 7 ngày, còn {{ freezeLeft }} ngày bảo lưu cho gói này. Ngày hết hạn sẽ được dời tương ứng.</p>
      <div class="stepper">
        <button class="round" :disabled="days <= 7" @click="step(-1)" aria-label="Giảm"><AppIcon name="minus" /></button>
        <div><b>{{ days }}</b><small>ngày</small></div>
        <button class="round" :disabled="days >= freezeLeft" @click="step(1)" aria-label="Tăng"><AppIcon name="plus" /></button>
      </div>
      <button class="btn primary block" :disabled="busy || freezeLeft < 7" @click="baoLuu">Xác nhận bảo lưu</button>
    </BottomSheet>
  </div>
</template>
<style scoped>
.cur { margin-bottom: 14px; padding: 18px; border-radius: 20px; color: #fff; background: var(--blue-700); }
.cur .h { display: flex; justify-content: space-between; align-items: center; }
.cur h2 { margin: 12px 0 4px; font-size: 22px; } .cur p { margin: 0 0 14px; font-size: 13px; opacity: .92; }
.wait { border: 1.5px solid #f4d98a; background: #fffaf0; }
.wait .r { display: flex; gap: 12px; align-items: center; color: var(--warn); } .wait .r div { display: flex; flex-direction: column; color: var(--ink); } .wait small { color: var(--muted); }
.wait p { margin: 10px 0 12px; font-size: 12.5px; color: var(--muted); }
.plan { position: relative; } .plan.best { border: 2px solid var(--blue); }
.tag { position: absolute; top: -11px; right: 16px; padding: 3px 12px; border-radius: 99px; background: var(--blue-700); color: #fff; font-size: 12px; font-weight: 600; }
.ph { display: flex; justify-content: space-between; align-items: baseline; } .ph strong { font-size: 17px; }
.price { font-size: 19px; font-weight: 700; color: var(--blue-700); }
.per { margin: 2px 0 12px; font-size: 12px; color: var(--muted); }
ul { margin: 0 0 14px; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 7px; font-size: 13px; }
li { display: flex; align-items: center; gap: 8px; } li svg { color: var(--ok); }
.hint { margin: 0 0 16px; font-size: 13px; line-height: 1.5; color: var(--muted); }
.stepper { display: flex; justify-content: center; align-items: center; gap: 28px; margin-bottom: 20px; }
.stepper .round { background: var(--blue-100); color: var(--blue-700); width: 52px; height: 52px; } .stepper .round:disabled { opacity: .4; }
.stepper div { display: flex; flex-direction: column; align-items: center; } .stepper b { font-size: 44px; line-height: 1; font-weight: 700; } .stepper small { color: var(--muted); }
</style>
