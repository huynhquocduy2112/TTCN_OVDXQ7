<script setup lang="ts">
import { onMounted, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import BottomSheet from './BottomSheet.vue'
import FloatField from './FloatField.vue'
import { api } from '../api'
import { vnd } from '../format'
import { toast } from '../toast'

interface PlanRow { id: number; name: string; duration_days: number; price: number; pt_sessions: number; allow_freeze: boolean; max_freeze_days: number; description: string | null; is_active: boolean }
const list = ref<PlanRow[]>([])
const loading = ref(true)
const busy = ref(false)
const sheet = ref(false)
const editId = ref<number | null>(null)
const err = ref('')
const f = ref({ name: '', duration_days: '', price: '', pt_sessions: '0', allow_freeze: false, max_freeze_days: '0', description: '' })

async function load() { list.value = await api<PlanRow[]>('/plans?all=1') }
onMounted(async () => {
  try { await load() } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được danh sách gói', 'bad') }
  loading.value = false
})
function openAdd() {
  editId.value = null; err.value = ''
  f.value = { name: '', duration_days: '', price: '', pt_sessions: '0', allow_freeze: false, max_freeze_days: '0', description: '' }
  sheet.value = true
}
function openEdit(p: PlanRow) {
  editId.value = p.id; err.value = ''
  f.value = { name: p.name, duration_days: String(p.duration_days), price: String(p.price), pt_sessions: String(p.pt_sessions ?? 0), allow_freeze: !!p.allow_freeze, max_freeze_days: String(p.max_freeze_days ?? 0), description: p.description ?? '' }
  sheet.value = true
}
function body(extra: Record<string, unknown> = {}) {
  return {
    name: f.value.name.trim(), duration_days: Number(f.value.duration_days), price: Number(f.value.price),
    pt_sessions: Number(f.value.pt_sessions || 0), allow_freeze: f.value.allow_freeze,
    max_freeze_days: f.value.allow_freeze ? Number(f.value.max_freeze_days || 0) : 0,
    description: f.value.description.trim() || null, ...extra,
  }
}
async function save() {
  busy.value = true; err.value = ''
  try {
    if (editId.value) {
      const cur = list.value.find((x) => x.id === editId.value)
      await api(`/plans/${editId.value}`, { method: 'PUT', body: body({ is_active: cur?.is_active ?? true }) })
      toast('Đã cập nhật gói tập.')
    } else {
      await api('/plans', { method: 'POST', body: body({ is_active: true }) })
      toast('Đã thêm gói tập mới.')
    }
    sheet.value = false
    await load()
  } catch (e) { err.value = e instanceof Error ? e.message : 'Lưu thất bại' } finally { busy.value = false }
}
async function toggle(p: PlanRow) {
  try {
    await api(`/plans/${p.id}`, { method: 'PUT', body: { name: p.name, duration_days: p.duration_days, price: p.price, pt_sessions: p.pt_sessions ?? 0, allow_freeze: !!p.allow_freeze, max_freeze_days: p.max_freeze_days ?? 0, description: p.description, is_active: !p.is_active } })
    await load()
    toast(p.is_active ? 'Đã ngừng bán gói.' : 'Đã mở bán lại gói.', 'info')
  } catch (e) { toast(e instanceof Error ? e.message : 'Có lỗi xảy ra', 'bad') }
}
async function remove(p: PlanRow) {
  if (!window.confirm(`Xóa gói "${p.name}"? Các hội viên đã đăng ký gói này vẫn giữ lịch sử.`)) return
  try { await api(`/plans/${p.id}`, { method: 'DELETE' }); await load(); toast('Đã xóa gói tập.', 'info') } catch (e) { toast(e instanceof Error ? e.message : 'Xóa thất bại', 'bad') }
}
</script>
<template>
  <section>
    <button class="btn primary block" @click="openAdd"><AppIcon name="plus" :size="18" />Thêm gói tập</button>
    <div v-if="loading" class="skel" style="height: 120px; margin-top: 14px"></div>
    <div v-for="p in list" :key="p.id" class="card pl" :class="{ off: !p.is_active }">
      <div class="top"><strong>{{ p.name }}</strong><span class="chip" :class="p.is_active ? 'ok' : ''">{{ p.is_active ? 'Đang bán' : 'Ngừng bán' }}</span></div>
      <p class="meta">{{ p.duration_days }} ngày · {{ vnd(p.price) }} · {{ p.pt_sessions ?? 0 }} buổi PT · {{ p.allow_freeze ? `bảo lưu tối đa ${p.max_freeze_days} ngày` : 'không bảo lưu' }}</p>
      <div class="acts"><button class="btn sm outline" @click="openEdit(p)">Sửa</button><button class="btn sm outline" @click="toggle(p)">{{ p.is_active ? 'Ngừng bán' : 'Mở bán' }}</button><button class="btn sm outline bad" @click="remove(p)">Xóa</button></div>
    </div>
    <p v-if="!loading && !list.length" class="empty">Chưa có gói tập nào.</p>

    <BottomSheet :open="sheet" :title="editId ? 'Sửa gói tập' : 'Thêm gói tập'" @close="sheet = false">
      <form @submit.prevent="save">
        <FloatField v-model="f.name" label="Tên gói" />
        <FloatField v-model="f.duration_days" label="Thời hạn (ngày)" inputmode="numeric" />
        <FloatField v-model="f.price" label="Giá (đồng)" inputmode="numeric" />
        <FloatField v-model="f.pt_sessions" label="Số buổi PT kèm theo" inputmode="numeric" />
        <label class="chk"><input v-model="f.allow_freeze" type="checkbox" />Cho phép bảo lưu (chỉ áp dụng gói từ 90 ngày)</label>
        <FloatField v-if="f.allow_freeze" v-model="f.max_freeze_days" label="Số ngày bảo lưu tối đa" inputmode="numeric" />
        <FloatField v-model="f.description" label="Mô tả - không bắt buộc" />
        <p v-if="err" class="err">{{ err }}</p>
        <button class="btn primary block" :disabled="busy || !f.name || !f.duration_days || !f.price">Lưu gói tập</button>
      </form>
    </BottomSheet>
  </section>
</template>
<style scoped>
.pl { margin-top: 12px; } .pl.off { opacity: .65; }
.top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.meta { margin: 6px 0 12px; font-size: 12.5px; color: var(--muted); line-height: 1.5; }
.acts { display: flex; gap: 8px; } .acts .bad { color: var(--bad); border-color: var(--bad); }
.chk { display: flex; gap: 10px; align-items: center; margin: 0 0 14px; font-size: 13.5px; }
.err { margin: 0 0 12px; font-size: 13px; color: var(--bad); }
</style>
