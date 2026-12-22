<script setup lang="ts">
import { onMounted, ref } from 'vue'
import QRCode from 'qrcode'
import AppIcon from '../components/AppIcon.vue'
import { api } from '../api'
import { fmtDate, fmtDateTime, statusLabel } from '../format'
import { useAuth } from '../stores/auth'

interface CheckIn { id: number; checked_at: string; result: string; reason: string | null }
const auth = useAuth()
const qr = ref('')
const history = ref<CheckIn[]>([])

onMounted(async () => {
  await auth.load()
  if (auth.member) qr.value = await QRCode.toDataURL(auth.member.qr_code, { margin: 1, width: 340, color: { dark: '#0f1c2e', light: '#ffffff' } })
  try { history.value = (await api<CheckIn[]>('/my/check-ins')).slice(0, 5) } catch { /* bỏ qua */ }
})
</script>
<template>
  <div>
    <header class="bar"><h1>Thẻ hội viên</h1></header>
    <section class="ticket">
      <div class="top">
        <strong>GymMNG</strong>
        <span class="chip on-blue" v-if="auth.membership">{{ statusLabel(auth.membership.status) }}</span>
      </div>
      <div class="qrbox">
        <i class="c a"></i><i class="c b"></i><i class="c c2"></i><i class="c d"></i>
        <img v-if="qr" :src="qr" alt="Mã QR của hội viên" />
        <div v-else class="skel" style="width: 190px; height: 190px"></div>
      </div>
      <p class="note">Đưa mã này cho lễ tân hoặc máy quét để check-in</p>
      <div class="cut"><i></i><u></u><i></i></div>
      <div class="foot">
        <div><small>Hội viên</small><b>{{ auth.user?.name }}</b></div>
        <div><small>Mã</small><b>{{ auth.member?.member_code }}</b></div>
        <div v-if="auth.membership"><small>Gói</small><b>{{ auth.membership.plan.name }}</b></div>
        <div v-if="auth.membership"><small>Hết hạn</small><b>{{ fmtDate(auth.membership.end_date) }}</b></div>
        <p v-else class="none">Chưa có gói tập đang hoạt động</p>
      </div>
    </section>

    <h3 class="sec">Lịch sử check-in</h3>
    <section class="card list">
      <p v-if="!history.length" class="empty">Chưa có lượt check-in nào.</p>
      <div v-for="l in history" :key="l.id" class="row">
        <span class="ic" :class="{ bad: l.result !== 'success' }"><AppIcon :name="l.result === 'success' ? 'check' : 'x'" :size="18" /></span>
        <div class="tx">{{ l.result === 'success' ? 'Check-in thành công' : 'Bị từ chối' }}<small>{{ fmtDateTime(l.checked_at) }}<template v-if="l.reason"> · {{ l.reason }}</template></small></div>
      </div>
    </section>
  </div>
</template>
<style scoped>
.ticket { margin-bottom: 6px; border: 1px solid var(--line); border-radius: 20px; background: #fff; overflow: hidden; }
.top { display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; color: #fff; background: var(--blue-700); }
.top strong { letter-spacing: 1.5px; font-size: 14px; }
.qrbox { position: relative; display: grid; place-items: center; width: 232px; height: 232px; margin: 22px auto 10px; }
.qrbox img { width: 200px; height: 200px; }
.c { position: absolute; width: 26px; height: 26px; border: 4px solid var(--blue); }
.a { top: 0; left: 0; border-right: 0; border-bottom: 0; border-radius: 10px 0 0 0; }
.b { top: 0; right: 0; border-left: 0; border-bottom: 0; border-radius: 0 10px 0 0; }
.c2 { bottom: 0; left: 0; border-right: 0; border-top: 0; border-radius: 0 0 0 10px; }
.d { bottom: 0; right: 0; border-left: 0; border-top: 0; border-radius: 0 0 10px 0; }
.note { margin: 0 24px 16px; text-align: center; font-size: 13px; color: var(--muted); }
.cut { display: flex; align-items: center; }
.cut i { width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 1px solid var(--line); }
.cut i:first-child { margin-left: -10px; } .cut i:last-child { margin-right: -10px; }
.cut u { flex: 1; border-top: 2px dashed var(--line); }
.foot { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; padding: 16px 20px 20px; }
.foot small { display: block; margin-bottom: 2px; font-size: 12px; color: var(--muted); }
.foot b { font-size: 15px; }
.none { grid-column: 1 / -1; margin: 0; font-size: 14px; color: var(--muted); }
</style>
