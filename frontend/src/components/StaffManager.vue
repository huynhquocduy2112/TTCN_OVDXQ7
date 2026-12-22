<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import BottomSheet from './BottomSheet.vue'
import FloatField from './FloatField.vue'
import { api } from '../api'
import { useAuth } from '../stores/auth'
import { toast } from '../toast'

interface Staff { id: number; name: string; phone: string; role: 'admin' | 'receptionist' | 'trainer'; specialty: string | null; status: 'active' | 'locked' }
const auth = useAuth()
const list = ref<Staff[]>([])
const loading = ref(true)
const busy = ref(false)
const roleText: Record<string, string> = { admin: 'Quản trị viên', receptionist: 'Lễ tân', trainer: 'Huấn luyện viên' }

const sheet = ref<'add' | 'pass' | null>(null)
const target = ref<Staff | null>(null)
const f = ref({ name: '', phone: '', role: 'receptionist' as 'receptionist' | 'trainer', specialty: '', password: '' })
const err = ref('')
const groups = computed(() => (['admin', 'receptionist', 'trainer'] as const).map((r) => ({ role: r, items: list.value.filter((u) => u.role === r) })).filter((g) => g.items.length))

async function load() { list.value = await api<Staff[]>('/staff') }
onMounted(async () => {
  try { await load() } catch (e) { toast(e instanceof Error ? e.message : 'Không tải được danh sách', 'bad') }
  loading.value = false
})

function openAdd() { f.value = { name: '', phone: '', role: 'receptionist', specialty: '', password: '' }; err.value = ''; sheet.value = 'add' }
function openPass(u: Staff) { target.value = u; f.value.password = ''; err.value = ''; sheet.value = 'pass' }

async function run(fn: () => Promise<void>) {
  busy.value = true; err.value = ''
  try { await fn(); await load() } catch (e) { err.value = e instanceof Error ? e.message : 'Có lỗi xảy ra' } finally { busy.value = false }
}
const add = () => run(async () => {
  await api('/staff', { method: 'POST', body: { ...f.value, specialty: f.value.role === 'trainer' ? f.value.specialty : null } })
  sheet.value = null
  toast(`Đã tạo tài khoản ${roleText[f.value.role]} cho ${f.value.name}.`)
})
const resetPass = () => run(async () => {
  if (!target.value) return
  await api(`/staff/${target.value.id}/password`, { method: 'PUT', body: { password: f.value.password } })
  sheet.value = null
  toast(`Đã đặt lại mật khẩu cho ${target.value.name}.`)
})
async function toggle(u: Staff) {
  const status = u.status === 'active' ? 'locked' : 'active'
  await run(async () => {
    await api(`/staff/${u.id}/status`, { method: 'PUT', body: { status } })
    toast(status === 'locked' ? `Đã khóa tài khoản ${u.name}.` : `Đã mở khóa ${u.name}.`, 'info')
  })
  if (err.value) { toast(err.value, 'bad'); err.value = '' }
}
</script>

<template>
  <div>
    <button class="btn primary block" style="margin-bottom: 6px" @click="openAdd"><AppIcon name="plus" :size="20" />Thêm nhân viên</button>
    <div v-if="loading" class="skel" style="height: 160px; margin-top: 14px"></div>
    <template v-for="g in groups" :key="g.role">
      <h3 class="sec">{{ roleText[g.role] }}</h3>
      <section class="card list">
        <div v-for="u in g.items" :key="u.id" class="row">
          <span class="avatar sm">{{ u.name.split(' ').pop()?.charAt(0).toUpperCase() }}</span>
          <div class="tx">{{ u.name }}<small>{{ u.phone }}<template v-if="u.specialty"> · {{ u.specialty }}</template></small></div>
          <span v-if="u.status === 'locked'" class="chip bad">Đã khóa</span>
          <template v-if="u.role !== 'admin' && u.id !== auth.user?.id">
            <button class="btn outline sm" :disabled="busy" @click="openPass(u)">Mật khẩu</button>
            <button class="btn sm" :class="u.status === 'active' ? 'danger' : 'soft'" :disabled="busy" @click="toggle(u)">{{ u.status === 'active' ? 'Khóa' : 'Mở' }}</button>
          </template>
        </div>
      </section>
    </template>

    <BottomSheet :open="sheet === 'add'" title="Thêm nhân viên" @close="sheet = null">
      <div class="seg"><button :class="{ on: f.role === 'receptionist' }" @click="f.role = 'receptionist'">Lễ tân</button><button :class="{ on: f.role === 'trainer' }" @click="f.role = 'trainer'">Huấn luyện viên</button></div>
      <FloatField v-model="f.name" label="Họ và tên" />
      <FloatField v-model="f.phone" label="Số điện thoại" type="tel" inputmode="tel" />
      <FloatField v-if="f.role === 'trainer'" v-model="f.specialty" label="Chuyên môn (ví dụ Yoga, Tăng cơ)" />
      <FloatField v-model="f.password" label="Mật khẩu (tối thiểu 6 ký tự)" type="password" />
      <p v-if="err" class="alert bad"><AppIcon name="alert" :size="18" />{{ err }}</p>
      <button class="btn primary block" :disabled="busy" @click="add">Tạo tài khoản</button>
    </BottomSheet>

    <BottomSheet :open="sheet === 'pass'" :title="'Đặt lại mật khẩu: ' + (target?.name ?? '')" @close="sheet = null">
      <FloatField v-model="f.password" label="Mật khẩu mới (tối thiểu 6 ký tự)" type="password" />
      <p v-if="err" class="alert bad"><AppIcon name="alert" :size="18" />{{ err }}</p>
      <button class="btn primary block" :disabled="busy" @click="resetPass">Lưu mật khẩu mới</button>
    </BottomSheet>
  </div>
</template>

<style scoped>
.avatar.sm { width: 44px; height: 44px; font-size: 16px; }
.row .btn.sm { height: 34px; padding: 0 12px; font-size: 13px; }
.row { flex-wrap: wrap; } .row .tx { min-width: 120px; }
</style>
