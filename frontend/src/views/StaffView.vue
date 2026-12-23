<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import StatsPanel from '../components/StatsPanel.vue'
import QrScanner from '../components/QrScanner.vue'
import StaffManager from '../components/StaffManager.vue'
import MetricsEntry from '../components/MetricsEntry.vue'
import PlanManager from '../components/PlanManager.vue'
import ClassManager from '../components/ClassManager.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { api } from '../api'
import { fmtDate, statusLabel, vnd } from '../format'
import { useAuth, type Membership } from '../stores/auth'
import { toast } from '../toast'

interface MemberRow { id: number; member_code: string; name: string; phone: string; membership: Membership | null; pending: Membership | null }
interface CheckResult { ok: boolean; duplicate?: boolean; message: string; member?: { name: string; member_code: string; plan?: string; end_date?: string; days_left?: number } }

const auth = useAuth()
const router = useRouter()
const tab = ref<'checkin' | 'pay' | 'metrics' | 'plans' | 'classes' | 'stats' | 'staff'>('checkin')
const isAdmin = auth.user?.role === 'admin'
const code = ref('')
const result = ref<CheckResult | null>(null)
const recent = ref<{ name: string; ok: boolean; at: string }[]>([])
const checking = ref(false)
const scanning = ref(false)

async function onScan(c: string) {
  code.value = c
  scanning.value = false
  await checkIn()
}

async function checkIn() {
  if (!code.value.trim()) return
  checking.value = true
  result.value = null
  try {
    const r = await api<CheckResult>('/check-ins', { method: 'POST', body: { code: code.value.trim() } })
    result.value = r
    recent.value.unshift({ name: r.member?.name ?? code.value, ok: r.ok, at: new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) })
    recent.value = recent.value.slice(0, 5)
    code.value = ''
  } catch (e) {
    result.value = { ok: false, message: e instanceof Error ? e.message : 'Check-in thất bại' }
  } finally { checking.value = false }
}

const q = ref('')
const rows = ref<MemberRow[]>([])
const method = ref('cash')
const methods = [{ v: 'cash', l: 'Tiền mặt' }, { v: 'transfer', l: 'Chuyển khoản' }, { v: 'card', l: 'Thẻ' }]
async function search() {
  try { rows.value = await api<MemberRow[]>('/members?q=' + encodeURIComponent(q.value.trim())) } catch (e) { toast(e instanceof Error ? e.message : 'Lỗi tìm hội viên', 'bad') }
}
async function pay(r: MemberRow) {
  if (!r.pending) return
  try {
    await api(`/memberships/${r.pending.id}/pay`, { method: 'POST', body: { method: method.value } })
    toast(`Đã thu phí và kích hoạt ${r.pending.plan.name} cho ${r.name}.`)
    await search()
  } catch (e) { toast(e instanceof Error ? e.message : 'Thu phí thất bại', 'bad') }
}
async function out() { await auth.logout(); await router.push('/dang-nhap') }
search()
</script>
<template>
  <div>
    <header class="bar">
      <div><p class="br">GymMNG · Quầy</p><h1>{{ auth.user?.name }}</h1></div>
      <span class="sp"></span>
      <button class="round" aria-label="Đăng xuất" @click="out"><AppIcon name="logout" :size="20" /></button>
    </header>
    <div class="seg scr"><button :class="{ on: tab === 'checkin' }" @click="tab = 'checkin'">Check-in</button><button :class="{ on: tab === 'pay' }" @click="tab = 'pay'">Thu phí</button><button :class="{ on: tab === 'metrics' }" @click="tab = 'metrics'">Chỉ số</button><button v-if="isAdmin" :class="{ on: tab === 'plans' }" @click="tab = 'plans'">Gói tập</button><button v-if="isAdmin" :class="{ on: tab === 'classes' }" @click="tab = 'classes'">Lớp tập</button><button v-if="isAdmin" :class="{ on: tab === 'stats' }" @click="tab = 'stats'">Thống kê</button><button v-if="isAdmin" :class="{ on: tab === 'staff' }" @click="tab = 'staff'">Nhân sự</button></div>

    <BottomSheet :open="scanning" title="Quét mã QR hội viên" @close="scanning = false">
      <QrScanner v-if="scanning" @scan="onScan" />
      <p class="hint" style="text-align: center">Đưa mã QR trên điện thoại hội viên vào giữa khung.</p>
    </BottomSheet>

    <section v-if="tab === 'checkin'">
      <form class="card" @submit.prevent="checkIn">
        <h2>Quét hoặc nhập mã</h2>
        <div class="input"><AppIcon name="scan" :size="20" /><input v-model="code" placeholder="Mã hội viên hoặc mã QR" autofocus /></div>
        <button class="btn primary block" style="margin-top: 12px" :disabled="checking">Check-in</button>
        <button type="button" class="btn soft block" style="margin-top: 10px" @click="scanning = true"><AppIcon name="scan" :size="20" />Quét mã bằng camera</button>
        <p class="hint">Máy quét mã vạch sẽ tự nhập mã và bấm Enter. Có thể gõ tay mã hội viên, ví dụ HV0001.</p>
      </form>
      <div v-if="result" class="res" :class="result.ok ? (result.duplicate ? 'dup' : 'good') : 'bad'" role="status">
        <span class="big"><AppIcon :name="result.ok ? 'ok' : 'alert'" :size="30" /></span>
        <div><strong>{{ result.message }}</strong>
          <template v-if="result.member"><p>{{ result.member.name }} · {{ result.member.member_code }}</p>
            <p v-if="result.member.plan">{{ result.member.plan }} · còn {{ result.member.days_left }} ngày (đến {{ fmtDate(result.member.end_date) }})</p></template></div>
      </div>
      <template v-if="recent.length">
        <h3 class="sec">Vừa check-in</h3>
        <section class="card list">
          <div v-for="(r, i) in recent" :key="i" class="row"><span class="ic" :class="{ bad: !r.ok }"><AppIcon :name="r.ok ? 'check' : 'x'" :size="18" /></span><div class="tx">{{ r.name }}<small>{{ r.at }}</small></div></div>
        </section>
      </template>
    </section>

    <MetricsEntry v-else-if="tab === 'metrics'" />
    <PlanManager v-else-if="tab === 'plans'" />
    <ClassManager v-else-if="tab === 'classes'" />
    <StatsPanel v-else-if="tab === 'stats'" />
    <StaffManager v-else-if="tab === 'staff'" />

    <section v-else>
      <form class="card" @submit.prevent="search">
        <div class="input"><AppIcon name="search" :size="20" /><input v-model="q" placeholder="Tên, số điện thoại hoặc mã" /></div>
        <div class="chips"><button v-for="m in methods" :key="m.v" type="button" class="chip" :class="{ ok: method === m.v }" @click="method = m.v">{{ m.l }}</button></div>
      </form>
      <div v-for="r in rows" :key="r.id" class="card mem">
        <div class="mh"><div class="avatar sm">{{ r.name.split(' ').pop()?.charAt(0) }}</div><div><strong>{{ r.name }}</strong><small>{{ r.member_code }} · {{ r.phone }}</small></div></div>
        <p class="st">{{ r.membership ? `${r.membership.plan.name} · ${statusLabel(r.membership.status)} · hết hạn ${fmtDate(r.membership.end_date)}` : 'Chưa có gói' }}</p>
        <div v-if="r.pending" class="due"><span>Chờ thu: <b>{{ r.pending.plan.name }}</b> · {{ vnd(r.pending.plan.price) }}</span><button class="btn primary sm" @click="pay(r)">Thu phí & kích hoạt</button></div>
      </div>
      <p v-if="!rows.length" class="empty">Không tìm thấy hội viên nào.</p>
    </section>
  </div>
</template>
<style scoped>
.br { margin: 0 0 2px; font-size: 11px; font-weight: 700; letter-spacing: 2px; color: var(--blue-700); } .bar h1 { font-size: 20px; }
.hint { margin: 12px 0 0; font-size: 12px; line-height: 1.5; color: var(--muted); }
.res { display: flex; gap: 14px; align-items: center; margin-bottom: 14px; padding: 16px; border-radius: 20px; font-size: 13px; }
.res strong { display: block; margin-bottom: 4px; font-size: 16px; } .res p { margin: 2px 0; }
.res.good { background: var(--ok-bg); color: var(--ok); } .res.bad { background: var(--bad-bg); color: var(--bad); } .res.dup { background: var(--warn-bg); color: var(--warn); }
.chips { display: flex; gap: 8px; margin-top: 12px; } .chips .chip { border: 0; background: #eef3f7; color: var(--muted); height: 32px; padding: 0 14px; font-size: 12.5px; } .chips .chip.ok { background: var(--blue-100); color: var(--blue-700); }
.mh { display: flex; gap: 12px; align-items: center; } .mh div:last-child { display: flex; flex-direction: column; } .mh small { color: var(--muted); font-size: 12px; }
.avatar.sm { width: 40px; height: 40px; font-size: 15px; }
.st { margin: 10px 0; font-size: 12px; color: var(--muted); }
.due { display: flex; flex-direction: column; gap: 10px; padding: 12px; border-radius: 14px; background: var(--warn-bg); font-size: 13px; }

.seg.scr { overflow-x: auto; scrollbar-width: none; }
.seg.scr::-webkit-scrollbar { display: none; }
.seg.scr button { flex: 0 0 auto; padding: 0 14px; }
</style>
