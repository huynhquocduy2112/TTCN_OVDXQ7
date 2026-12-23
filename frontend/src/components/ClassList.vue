<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '../api'
import { toast } from '../toast'

interface Sess { id: number; name: string; description: string | null; trainer: string | null; date: string; time: string; end_time: string; capacity: number; registered: number; full: boolean; mine: boolean; can_cancel: boolean }
const list = ref<Sess[]>([])
const loading = ref(true)
const busy = ref<number | null>(null)
const wd = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
const pad = (n: number) => String(n).padStart(2, '0')
const fmtDay = (d: string) => { const x = new Date(d + 'T00:00:00'); return `${wd[x.getDay()]}, ${pad(x.getDate())}/${pad(x.getMonth() + 1)}` }

async function load() { list.value = await api<Sess[]>('/classes/sessions') }
onMounted(async () => {
  try { await load() } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được lớp tập', 'bad') }
  loading.value = false
})
const groups = computed(() => {
  const m = new Map<string, Sess[]>()
  for (const s of list.value) { if (!m.has(s.date)) m.set(s.date, []); m.get(s.date)!.push(s) }
  return [...m.entries()].map(([date, items]) => ({ date, items }))
})
async function act(s: Sess, register: boolean) {
  busy.value = s.id
  try {
    await api(`/classes/sessions/${s.id}/${register ? 'register' : 'cancel'}`, { method: 'POST' })
    toast(register ? `Đã đăng ký ${s.name} lúc ${s.time}.` : 'Đã hủy đăng ký lớp.', register ? 'ok' : 'info')
    await load()
  } catch (e) { toast(e instanceof Error ? e.message : 'Có lỗi xảy ra', 'bad') } finally { busy.value = null }
}
</script>
<template>
  <section>
    <h3 class="sec">Lớp tập nhóm</h3>
    <div v-if="loading" class="skel" style="height: 120px"></div>
    <p v-else-if="!groups.length" class="empty">Chưa có lớp nào trong 14 ngày tới.</p>
    <template v-for="g in groups" :key="g.date">
      <p class="day">{{ fmtDay(g.date) }}</p>
      <section class="card list">
        <div v-for="s in g.items" :key="s.id" class="row cl">
          <div class="tx">{{ s.time }}-{{ s.end_time }} · {{ s.name }}<small>{{ s.trainer ? 'PT ' + s.trainer : 'Chưa phân công PT' }} · {{ s.registered }}/{{ s.capacity }} chỗ{{ s.full && !s.mine ? ' · Đã đủ' : '' }}</small></div>
          <button v-if="s.mine" class="btn sm outline" :disabled="!s.can_cancel || busy === s.id" :title="s.can_cancel ? '' : 'Chỉ hủy được trước giờ học 2 giờ'" @click="act(s, false)">Hủy</button>
          <button v-else class="btn sm primary" :disabled="s.full || busy === s.id" @click="act(s, true)">{{ s.full ? 'Đủ chỗ' : 'Đăng ký' }}</button>
        </div>
      </section>
    </template>
    <p class="note">Lớp nhóm không trừ buổi PT. Cần có gói còn hiệu lực; hủy đăng ký trước giờ học ít nhất 2 giờ.</p>
  </section>
</template>
<style scoped>
.day { margin: 14px 0 6px; font-size: 13px; font-weight: 700; color: var(--blue-700); }
.note { margin: 12px 0 0; font-size: 12px; line-height: 1.5; color: var(--muted); }
</style>
