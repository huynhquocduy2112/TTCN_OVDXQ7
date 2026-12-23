<script setup lang="ts">
import { onMounted, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import BottomSheet from './BottomSheet.vue'
import FloatField from './FloatField.vue'
import { api } from '../api'
import { toast } from '../toast'

interface S { id: number; date: string; time: string; status: string; registered: number }
interface C { id: number; name: string; description: string | null; capacity: number; is_active: boolean; trainer_id: number | null; trainer: string | null; sessions: S[] }
interface T { id: number; name: string }
const list = ref<C[]>([])
const trainers = ref<T[]>([])
const loading = ref(true)
const busy = ref(false)
const sheet = ref(false)
const sessSheet = ref<C | null>(null)
const err = ref('')
const editId = ref<number | null>(null)
const f = ref({ name: '', description: '', capacity: '', trainer_id: '' })
const sf = ref({ date: '', time: '07:00', minutes: '60' })
const pad = (n: number) => String(n).padStart(2, '0')
const fmt = (d: string) => `${d.slice(8, 10)}/${d.slice(5, 7)}`

async function load() { list.value = await api<C[]>('/classes') }
onMounted(async () => {
  try { await load(); trainers.value = await api<T[]>('/trainers') } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được danh sách lớp', 'bad') }
  loading.value = false
})
function openAdd() { editId.value = null; err.value = ''; f.value = { name: '', description: '', capacity: '', trainer_id: '' }; sheet.value = true }
function openEdit(c: C) { editId.value = c.id; err.value = ''; f.value = { name: c.name, description: c.description ?? '', capacity: String(c.capacity), trainer_id: c.trainer_id ? String(c.trainer_id) : '' }; sheet.value = true }
async function save() {
  busy.value = true; err.value = ''
  const body = { name: f.value.name.trim(), description: f.value.description.trim() || null, capacity: Number(f.value.capacity), trainer_id: f.value.trainer_id ? Number(f.value.trainer_id) : null, is_active: true }
  try {
    if (editId.value) await api(`/classes/${editId.value}`, { method: 'PUT', body: { ...body, is_active: list.value.find((x) => x.id === editId.value)?.is_active ?? true } })
    else await api('/classes', { method: 'POST', body })
    toast(editId.value ? 'Đã cập nhật lớp.' : 'Đã thêm lớp mới.')
    sheet.value = false; await load()
  } catch (e) { err.value = e instanceof Error ? e.message : 'Lưu thất bại' } finally { busy.value = false }
}
async function toggle(c: C) {
  try {
    await api(`/classes/${c.id}`, { method: 'PUT', body: { name: c.name, description: c.description, capacity: c.capacity, trainer_id: c.trainer_id, is_active: !c.is_active } })
    await load(); toast(c.is_active ? 'Đã tạm ngừng lớp.' : 'Đã mở lại lớp.', 'info')
  } catch (e) { toast(e instanceof Error ? e.message : 'Có lỗi xảy ra', 'bad') }
}
function openSession(c: C) {
  const d = new Date(Date.now() + 86400000)
  sf.value = { date: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`, time: '07:00', minutes: '60' }
  err.value = ''; sessSheet.value = c
}
async function addSession() {
  if (!sessSheet.value) return
  busy.value = true; err.value = ''
  try {
    await api(`/classes/${sessSheet.value.id}/sessions`, { method: 'POST', body: { date: sf.value.date, time: sf.value.time, minutes: Number(sf.value.minutes) } })
    toast('Đã thêm buổi học.'); sessSheet.value = null; await load()
  } catch (e) { err.value = e instanceof Error ? e.message : 'Thêm buổi thất bại' } finally { busy.value = false }
}
async function cancelSession(s: S) {
  if (!window.confirm(`Hủy buổi ${s.time} ngày ${fmt(s.date)}? ${s.registered} hội viên đã đăng ký sẽ bị hủy đăng ký.`)) return
  try { await api(`/classes/sessions/${s.id}`, { method: 'DELETE' }); toast('Đã hủy buổi học.', 'info'); await load() } catch (e) { toast(e instanceof Error ? e.message : 'Hủy thất bại', 'bad') }
}
</script>
<template>
  <section>
    <button class="btn primary block" @click="openAdd"><AppIcon name="plus" :size="18" />Thêm lớp tập</button>
    <div v-if="loading" class="skel" style="height: 120px; margin-top: 14px"></div>
    <p v-if="!loading && !list.length" class="empty">Chưa có lớp nào.</p>
    <div v-for="c in list" :key="c.id" class="card cl" :class="{ off: !c.is_active }">
      <div class="top"><strong>{{ c.name }}</strong><span class="chip" :class="c.is_active ? 'ok' : ''">{{ c.is_active ? 'Đang mở' : 'Tạm ngừng' }}</span></div>
      <p class="meta">Sĩ số tối đa {{ c.capacity }} · {{ c.trainer ? 'PT ' + c.trainer : 'Chưa phân công PT' }}</p>
      <ul v-if="c.sessions.length" class="ss">
        <li v-for="s in c.sessions.slice(0, 6)" :key="s.id" :class="{ x: s.status === 'cancelled' }">
          <span>{{ fmt(s.date) }} · {{ s.time }}</span><em>{{ s.status === 'cancelled' ? 'Đã hủy' : `${s.registered}/${c.capacity}` }}</em>
          <button v-if="s.status === 'scheduled'" class="lnk" @click="cancelSession(s)">Hủy buổi</button>
        </li>
      </ul>
      <div class="acts"><button class="btn sm outline" @click="openSession(c)">Thêm buổi</button><button class="btn sm outline" @click="openEdit(c)">Sửa</button><button class="btn sm outline" @click="toggle(c)">{{ c.is_active ? 'Tạm ngừng' : 'Mở lại' }}</button></div>
    </div>

    <BottomSheet :open="sheet" :title="editId ? 'Sửa lớp tập' : 'Thêm lớp tập'" @close="sheet = false">
      <form @submit.prevent="save">
        <FloatField v-model="f.name" label="Tên lớp" />
        <FloatField v-model="f.capacity" label="Sĩ số tối đa mỗi buổi" inputmode="numeric" />
        <label class="sel"><span>Huấn luyện viên</span><select v-model="f.trainer_id"><option value="">Chưa phân công</option><option v-for="t in trainers" :key="t.id" :value="String(t.id)">{{ t.name }}</option></select></label>
        <FloatField v-model="f.description" label="Mô tả - không bắt buộc" />
        <p v-if="err" class="err">{{ err }}</p>
        <button class="btn primary block" :disabled="busy || !f.name || !f.capacity">Lưu lớp</button>
      </form>
    </BottomSheet>
    <BottomSheet :open="!!sessSheet" :title="sessSheet ? 'Thêm buổi · ' + sessSheet.name : ''" @close="sessSheet = null">
      <form @submit.prevent="addSession">
        <label class="sel"><span>Ngày</span><input v-model="sf.date" type="date" /></label>
        <label class="sel"><span>Giờ bắt đầu</span><input v-model="sf.time" type="time" /></label>
        <FloatField v-model="sf.minutes" label="Thời lượng (phút)" inputmode="numeric" />
        <p v-if="err" class="err">{{ err }}</p>
        <button class="btn primary block" :disabled="busy || !sf.date || !sf.time">Thêm buổi học</button>
      </form>
    </BottomSheet>
  </section>
</template>
<style scoped>
.cl { margin-top: 12px; } .cl.off { opacity: .65; }
.top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.meta { margin: 6px 0 10px; font-size: 12.5px; color: var(--muted); }
.ss { list-style: none; margin: 0 0 12px; padding: 0; font-size: 13px; }
.ss li { display: flex; align-items: center; gap: 10px; padding: 6px 0; border-top: 1px solid var(--line); }
.ss li span { flex: 1; } .ss li em { font-style: normal; color: var(--muted); } .ss li.x { opacity: .5; }
.lnk { border: 0; background: none; color: var(--bad); font-size: 12.5px; font-weight: 600; cursor: pointer; }
.acts { display: flex; gap: 8px; flex-wrap: wrap; }
.sel { display: block; margin: 0 0 14px; }
.sel span { display: block; margin: 0 0 4px; font-size: 12px; color: var(--muted); }
.sel select, .sel input { width: 100%; height: 48px; padding: 0 12px; border: 1px solid #c9d3df; border-radius: 12px; background: #fff; font-size: 16px; }
.err { margin: 0 0 12px; font-size: 13px; color: var(--bad); }
</style>
